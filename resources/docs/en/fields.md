# Fields

- [Introduction](#introduction)
- [Common Options](#common-options)
    - [Label, Note, and Placeholder](#label-note-and-placeholder)
    - [Default Value](#default-value)
    - [Required Fields](#required-fields)
    - [Translatable Fields](#translatable-fields)
    - [Sidebar Column](#sidebar-column)
- [Text](#text)
    - [Multiline Text](#multiline-text)
    - [Email, URL, and Phone](#email-url-and-phone)
    - [Numbers](#numbers)
- [Rich Text](#rich-text)
- [Slug](#slug)
- [Select](#select)
    - [Options from an Enum](#options-from-an-enum)
    - [Computed Options](#computed-options)
    - [Multiple Choice](#multiple-choice)
- [Toggle](#toggle)
- [Date](#date)
- [Image](#image)
- [Files](#files)
- [Links to Other Content](#links-to-other-content)
- [Repeater](#repeater)
- [Blocks](#blocks)
- [Summary](#summary)

## Introduction

A form is a list of fields. Each field is created with `make()` and the name of the column it fills, then configured with chained methods:

```php
use AdminPhp\Fields\Text;

Text::make('title')->label('Title')->translatable()->required(),
```

The same fields are used everywhere: in the form of a [module](/docs/modules), in a [block](/docs/blocks), in a [repeater](#repeater) row, and in the [settings](/docs/settings). Each field validates its value, normalizes it before saving, and knows how to display it in a [listing](/docs/listings) when possible.

## Common Options

All fields extend `AdminPhp\Fields\Field` and share these options.

| Method | Effect |
| --- | --- |
| `label(string $label)` | The displayed name; by default, derived from the field name |
| `note(string $note)` | A help text displayed under the field |
| `placeholder(string $placeholder)` | A text displayed while the field is empty |
| `default(mixed $value)` | The value of a new item, block, row, or setting |
| `required(bool $isRequired = true)` | Makes the field required |
| `translatable(bool $isTranslatable = true)` | One value per content language |
| `inSidebar(bool $isInSidebar = true)` | Displayed in the sidebar column |
| `rules(array\|Closure $rules)` | Additional Laravel validation rules, see [Validation](/docs/validation) |
| `messages(array $messages)` | The messages of these rules |
| `visibleWhen()`, `visibleWhenFilled()`, `visibleWhenEmpty()` | Displayed depending on another field, see [Conditional Fields](/docs/conditional-fields) |

### Label, Note, and Placeholder

```php
Text::make('email')
    ->label('Contact email')
    ->note('Displayed in the footer.')
    ->placeholder('contact@example.com'),
```

### Default Value

`default()` gives the value of a created item, an inserted block, a row added to a repeater, or a setting that was never saved, in the form that the form edits:

```php
Toggle::make('is_featured')->default(true),
Select::make('category')->options([...])->default('news'),
Text::make('rooms')->number(min: 1)->default(1),
```

### Required Fields

`required()` rejects an empty value. For a translatable field, only the default language of the content is required: the other languages may wait for their translation.

### Translatable Fields

`translatable()` gives the field one value per language in `adminphp.locales`. The model must use the `HasTranslations` trait from spatie/laravel-translatable and list the attribute in `$translatable`, and its column is a `json` column:

```php
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'lead', 'slug'];
}
```

Only `Text`, `RichText`, and `Slug` can be translated. The other fields (choices, dates, images...) have the same value in all languages; a `Blocks` field is not translated itself: translate the fields of its blocks instead. See [Translations](/docs/translations).

### Sidebar Column

The form has two columns: the content, and a sidebar column with publishing. `inSidebar()` places a field there that configures the item rather than composing it: a category, a date, a cover. See [Forms](/docs/forms).

```php
Image::make('cover')->label('Cover')->inSidebar(),
```

## Text

`Text` is a single line of text, at most 255 characters by default.

```php
use AdminPhp\Fields\Text;

Text::make('title')->required(),
Text::make('reference')->maxLength(20),
```

An empty text, or one made only of spaces, is saved as `null`; leading and trailing spaces are removed.

### Multiline Text

```php
Text::make('lead')->label('Lead')->multiline(),
```

### Email, URL, and Phone

A text of a given type displays the right keyboard on mobile, and is validated according to that type:

```php
Text::make('email')->email(),                 // Email rule
Text::make('website')->url(),                 // http or https address
Text::make('phone')->tel(),
```

> [!NOTE]
> These types apply to a single line: `multiline()` cannot be combined with `email()`, `url()`, `tel()`, or `number()`.

### Numbers

`number()` expects a number, between an optional minimum and maximum. With an integer step, the value must be an integer. The value is saved as a number, not as a text:

```php
Text::make('rooms')->number(min: 1, max: 20, step: 1),
Text::make('surface')->number(min: 0, step: 0.5),
```

### Appearance in a Block

In a [block](/docs/blocks), `appearance()` draws a text close to what the site makes of it while it is written: a `Heading`, a `Subheading`, a `Quote`, or a `Caption`. The value stays a plain text:

```php
use AdminPhp\Enums\TextAppearance;

Text::make('quote')->multiline()->appearance(TextAppearance::Quote),
Text::make('author')->appearance(TextAppearance::Caption),
```

## Rich Text

`RichText` is a formatted text editor: headings, bold, italic, lists, quotes, links. It saves the editor's JSON document; the column is a `json` column, cast to `array` (or translated):

```php
use AdminPhp\Fields\RichText;

RichText::make('body')->translatable(),
```

`toolbar()` reduces the toolbar to what the field needs:

```php
RichText::make('intro')->toolbar(['bold', 'italic', 'link']),
```

| Tool | Effect |
| --- | --- |
| `history` | Undo, redo |
| `heading` | Headings |
| `bold`, `italic`, `underline`, `strike` | Formatting |
| `code` | Inline code |
| `bulletList`, `orderedList` | Lists |
| `blockquote` | Quote |
| `link` | Link |
| `horizontalRule` | Separator |

An unknown tool throws an exception. To display the text on the site, see [Rich Text](/docs/rich-text).

## Slug

`Slug` is the address of an item, made from another field, the title by default:

```php
use AdminPhp\Fields\Slug;

Slug::make('slug')->from('title')->prefix('/projects/'),
```

- When left empty, it is generated on save from that field; when typed by hand, it is normalized (lowercase, no accents, hyphens).
- It does not follow later changes to the title: a published address stays stable.
- It is unique by default, trashed items included: an address that is taken gets a "-2", "-3"... suffix. `unique(false)` lifts this constraint.
- `prefix()` is only displayed, in front of the field: it shows the editor the complete address.
- It is displayed in the sidebar column, except with `inSidebar(false)`.

A translated slug has one value per language, each unique within its language:

```php
Slug::make('slug')->from('title')->translatable(),
```

## Select

`Select` chooses a value among given options as `value => label`:

```php
use AdminPhp\Fields\Select;

Select::make('category')->options([
    'news' => 'News',
    'event' => 'Event',
]),
```

Only the option values are accepted. A `Select` can be used as a listing [filter](/docs/listings).

### Options from an Enum

Pass a backed enum: the labels come from its `label()` method if it has one, otherwise from the name of each case:

```php
enum ProjectStatus: string
{
    case Study = 'study';
    case Building = 'building';

    public function label(): string
    {
        return match ($this) {
            self::Study => 'Under Study',
            self::Building => 'Under Construction',
        };
    }
}

Select::make('status')->options(ProjectStatus::class),
```

### Computed Options

A function is only called when the options are needed: useful for choosing among records.

```php
Select::make('architect_id')->options(
    fn (): array => Architect::query()->orderBy('name')->pluck('name', 'id')->all(),
),
```

### Multiple Choice

`multiple()` allows several values, saved as a list: cast the column to `array` on the model.

```php
Select::make('tags')->options([...])->multiple(),
```

```php
protected function casts(): array
{
    return ['tags' => 'array'];
}
```

## Toggle

`Toggle` is a switch, saved as a boolean, never `null`:

```php
use AdminPhp\Fields\Toggle;

Toggle::make('is_featured')->label('Featured'),
```

`accepted()` requires it to be turned on, for example for a consent checkbox. A toggle can be used as a listing [filter](/docs/listings).

## Date

`Date` is a calendar date (`Y-m-d`), or a precise moment with `withTime()`, saved in the application's time zone:

```php
use AdminPhp\Fields\Date;

Date::make('event_on')->label('Event date'),
Date::make('starts_at')->label('Start')->withTime(),
```

Cast the column to `date` or `datetime` on the model.

## Image

`Image` chooses an image from the [media library](/docs/media-library), or uploads one. It saves the identifier (a ULID) of its media: the column is a nullable `ulid` column.

```php
use AdminPhp\Fields\Image;

Image::make('cover')->label('Cover')->inSidebar(),
```

```php
$table->ulid('cover')->nullable();
```

Provide the alternative text and the caption with neighboring fields, so that they can be translated:

```php
Image::make('image')->required(),
Text::make('alt')->label('Alternative text')->translatable(),
Text::make('caption')->label('Caption')->translatable(),
```

To display it, see [Responsive Images](/docs/images).

## Files

`Files` attaches documents from the media library for download (PDF, Word, Excel...), in the chosen order:

```php
use AdminPhp\Fields\Files;

Files::make('documents')->label('Documents')->max(3),
```

It saves a list of media identifiers: the column is a `json` column, cast to `array`. See [Documents](/docs/documents).

## Links to Other Content

`Browser` chooses items from other modules, in the desired order: related projects, a featured page...

```php
use AdminPhp\Fields\Browser;

Browser::make('related_projects')
    ->label('Related projects')
    ->modules([ProjectModule::class])
    ->max(3),
```

On a module, the links are not in the model's table but in the `adminphp_related` table: the model uses the `HasRelated` trait and reads them with `related()`. In a block, a repeater, or the settings, they are saved along with the rest of the content. See [Related Content](/docs/relations).

## Repeater

`Repeater` is a list of rows made of the same fields: FAQ questions, speakers, steps...

```php
use AdminPhp\Fields\Repeater;

Repeater::make('faq')
    ->label('Frequently asked questions')
    ->fields([
        Text::make('question')->translatable()->required(),
        RichText::make('answer')->translatable(),
    ])
    ->itemLabel('question')
    ->addLabel('Add a question')
    ->min(1)
    ->max(10),
```

| Method | Effect |
| --- | --- |
| `fields(array $fields)` | The fields of each row |
| `min(int $min)`, `max(int $max)` | The number of rows allowed |
| `itemLabel(string $fieldName)` | The field that names a collapsed row, the first text by default |
| `addLabel(string $label)` | The text of the add button |

The rows are saved as JSON, each with its identifier: `[['id' => '01J…', 'question' => ['en' => '…'], …], …]`. On a module, the column is a `json` column, cast to `array`. Translate the fields of the rows rather than the repeater itself.

```blade
@foreach ($project->faq ?? [] as $item)
    <h3>{{ app(AdminPhp\AdminPhp::class)->translate($item['question']) }}</h3>
@endforeach
```

## Blocks

`Blocks` composes an item from blocks. It offers a text, an image, and a quote by default, or the blocks listed by `allow()`:

```php
use AdminPhp\Fields\Blocks;

Blocks::make('content'),
Blocks::make('content')->allow([...Blocks::DEFAULTS, GalleryBlock::class]),
```

The model uses the `HasBlocks` trait; the blocks are saved in their own table, not in a column of the model. See [Blocks](/docs/blocks).

## Summary

| Field | Saves | Column | Translatable | Listing |
| --- | --- | --- | --- | --- |
| `Text` | A text, or a number | `string`, `text`, or numeric (`json` if translated) | Yes | Yes |
| `RichText` | A JSON document | `json` | Yes | No |
| `Slug` | An address | `string` (`json` if translated) | Yes | Yes |
| `Select` | A value, or a list | `string` (`json` if multiple) | No | Yes |
| `Toggle` | A boolean | `boolean` | No | Yes |
| `Date` | A date or a moment | `date` or `datetime` | No | Yes |
| `Image` | The identifier of a media | `ulid` | No | Yes |
| `Files` | A list of identifiers | `json` | No | No |
| `Browser` | Links | `adminphp_related` table | No | No |
| `Repeater` | A list of rows | `json` | No | No |
| `Blocks` | Blocks | Blocks table | No | No |
