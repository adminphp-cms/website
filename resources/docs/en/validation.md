# Validation

- [Introduction](#introduction)
- [What Each Field Checks](#what-each-field-checks)
- [Required Fields](#required-fields)
- [Adding Rules](#adding-rules)
    - [Rules Based on the Edited Item](#rules-based-on-the-edited-item)
    - [Custom Messages](#custom-messages)
- [Validating Several Fields Together](#validating-several-fields-together)
- [Drafts and Partial Saves](#drafts-and-partial-saves)
- [Hidden Fields](#hidden-fields)
- [Displaying Errors](#displaying-errors)

## Introduction

Every save goes through Laravel's validator. The rules come from the fields themselves: you only write a rule for what a field cannot already check. If a value is rejected, nothing is saved, and the error is displayed under the field concerned.

The same validation applies to modules, blocks, repeater rows, and settings.

## What Each Field Checks

| Field | Rules applied |
| --- | --- |
| `Text` | A text of at most `maxLength()` characters (255 by default) |
| `Text::email()` | An email address |
| `Text::url()` | An `http` or `https` address |
| `Text::number()` | A number, an integer if the step is an integer, between `min` and `max` |
| `Select` | One of the option values (each of them for a multiple choice) |
| `Toggle` | A boolean; turned on with `accepted()` |
| `Date` | A `Y-m-d` date, or a date and time with `withTime()` |
| `Image` | An existing image of the media library |
| `Files` | Existing files of the media library, without duplicates, at most `max()` |
| `Browser` | Existing items of the allowed modules, at most `max()` |
| `Repeater` | Between `min()` and `max()` rows, each row according to its fields |
| `Blocks` | Blocks allowed by `allow()`, each according to its fields |

## Required Fields

`required()` rejects an empty value:

```php
Text::make('title')->required(),
Image::make('cover')->required(),
Browser::make('page')->modules([PageModule::class])->required(),
```

A translatable field is only required in the default language of the content, the first one in `adminphp.locales`. The other languages may stay empty until they are translated; the admin flags the ones that are missing.

## Adding Rules

`rules()` adds Laravel rules to those of the field. They apply to the value, and for a translatable field, to the value of each language:

```php
Text::make('reference')->rules(['alpha_dash', 'min:3']),
Text::make('vat_number')->rules(['regex:/^CHE-\d{3}\.\d{3}\.\d{3}$/']),
```

Every Laravel rule is allowed, rule objects included.

### Rules Based on the Edited Item

When a rule depends on the item being edited, pass a closure: it receives the model, or `null` on creation. This is the case for a unique value, which must ignore the item itself:

```php
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

Text::make('reference')
    ->required()
    ->rules(fn (?Model $item): array => [
        Rule::unique('projects', 'reference')->ignore($item),
    ]),
```

### Custom Messages

`messages()` gives one message per rule name. It applies to the field's value, to each language of a translatable field, and to each element of a list:

```php
Text::make('reference')
    ->rules(fn (?Model $item) => [Rule::unique('projects', 'reference')->ignore($item)])
    ->messages(['unique' => 'Another project already uses this reference.']),
```

Without a custom message, the error is Laravel's own, in the application's language, with the field's label. For a translatable field, the label includes the language: "Title (EN)".

## Validating Several Fields Together

A check that involves several fields belongs in the module's `validateTogether()` method. It receives the submitted values and the item being edited (`null` on creation), and returns errors keyed by field name: each one is displayed under its field.

```php
use Illuminate\Database\Eloquent\Model;

class EventModule extends Module
{
    public function validateTogether(array $values, ?Model $item): array
    {
        if (isset($values['starts_on'], $values['ends_on']) && $values['ends_on'] < $values['starts_on']) {
            return ['ends_on' => 'The end must come after the start.'];
        }

        return [];
    }
}
```

It only runs once every field is valid on its own: you do not need to check the format of the values again.

## Drafts and Partial Saves

The admin saves as editing goes on, and a save may send only the fields that changed. Only those fields are then validated, and `validateTogether()` receives only those.

> [!WARNING]
> In `validateTogether()`, check that a value is present before comparing it: `isset($values['ends_on'])`. For a complete comparison, read the missing value from `$item`.

Publishing, on the other hand, validates the entire item.

## Hidden Fields

A field hidden by a [condition](/docs/conditional-fields) is not validated: its `required()` only applies while it is displayed, and its saved value is kept as it is.

## Displaying Errors

The admin API responds with `422` and the errors keyed by value path (`title.fr`, `faq.2.question`, `content.0.content.quote`...). The admin displays each error under its field, inside the block or row concerned.
