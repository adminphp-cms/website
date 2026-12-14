# Conditional Fields

- [Introduction](#introduction)
- [Based on a Value](#based-on-a-value)
    - [Several Values](#several-values)
    - [Multiple Choice](#multiple-choice)
- [Based on a Toggle](#based-on-a-toggle)
- [Based on Whether a Field Is Filled or Empty](#based-on-whether-a-field-is-filled-or-empty)
- [In Blocks, Repeaters and Settings](#in-blocks-repeaters-and-settings)
- [Validation and Kept Values](#validation-and-kept-values)
- [On the Site](#on-the-site)

## Introduction

A field can be displayed only depending on the value of another field. The form stays short, the editor sees only what matters, and a required field is required only when it makes sense.

Three methods, available on all fields:

| Method | The field is displayed when the other field... |
| --- | --- |
| `visibleWhen(string $field, mixed $values)` | equals one of the given values |
| `visibleWhenFilled(string $field)` | is filled |
| `visibleWhenEmpty(string $field)` | is empty |

The field it depends on is looked up in the same form, the same block or the same repeater row. The condition is checked in the admin, on every keystroke, and on the server.

## Based on a Value

A menu link leads either to a page of the site or to an address: only the useful field is displayed.

```php
use AdminPhp\Fields\Browser;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Text;

Select::make('kind')->label('The link leads to')->options([
    'internal' => 'A page of the site',
    'external' => 'An address',
])->default('internal')->required(),

Browser::make('page')->modules([PageModule::class])->max(1)->required()
    ->visibleWhen('kind', 'internal'),

Text::make('url')->url()->required()
    ->visibleWhen('kind', 'external'),
```

Values are compared as text: `'2'` matches `2`, and `true` matches `'1'`.

### Several Values

Give a list to display the field for either value:

```php
Date::make('event_on')->visibleWhen('category', ['event', 'workshop']),
```

### Multiple Choice

When the field it depends on is a multiple-choice `Select`, it is enough that one of the chosen values matches:

```php
Select::make('services')->options([...])->multiple(),
Text::make('catering_notes')->visibleWhen('services', 'catering'),
```

## Based on a Toggle

```php
use AdminPhp\Fields\Date;
use AdminPhp\Fields\Toggle;

Toggle::make('is_event')->label('Event'),
Date::make('event_on')->label('Date')->required()->visibleWhen('is_event', true),
Text::make('summary')->visibleWhen('is_event', false),
```

A toggle that was never touched counts as off: `visibleWhen('is_event', false)` displays the field from creation.

## Based on Whether a Field Is Filled or Empty

```php
Text::make('website')->url(),
Text::make('website_label')->label('Link Text')->required()->visibleWhenFilled('website'),
Text::make('website_missing_reason')->visibleWhenEmpty('website'),
```

A value counts as filled as soon as it contains something other than spaces or `false`: a text, an item in a list, or the text of a single language for a translated field.

## In Blocks, Repeaters and Settings

Conditions work wherever there are fields. In a block, they apply to the fields of the same block; in a repeater, to the fields of the same row:

```php
Repeater::make('hours')->fields([
    Text::make('day')->required(),
    Toggle::make('is_closed')->label('Closed'),
    Text::make('opening')->label('Hours')->required()->visibleWhen('is_closed', false),
]),
```

Here, each closed day does not need hours, and the others require them.

## Validation and Kept Values

A hidden field is not validated: its `required()` and its `rules()` apply only while it is displayed.

Its saved value is kept as it is, neither erased nor replaced: if the editor goes back to the previous choice, the field reappears with its value.

During a partial save that does not send the field the condition depends on, its value is read from the saved item (or from the saved settings).

## On the Site

Since the value of a hidden field is kept, always read the field it depends on before using it:

```php
public function href(): ?string
{
    return $this->kind === 'external'
        ? $this->url
        : $this->related('page')->first()?->url();
}
```
