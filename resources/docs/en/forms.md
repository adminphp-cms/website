# Forms

- [Introduction](#introduction)
- [Declaring the Form](#declaring-the-form)
    - [Name and Label](#name-and-label)
    - [Field Order](#field-order)
- [Layout](#layout)
    - [Content Column](#content-column)
    - [Title and Lead](#title-and-lead)
    - [Other Details](#other-details)
    - [Sidebar](#sidebar)
    - [Block Settings](#block-settings)
- [Helping the Editor](#helping-the-editor)
    - [Note](#note)
    - [Placeholder](#placeholder)
    - [Default Value](#default-value)
    - [Input Languages](#input-languages)
- [Saving](#saving)
    - [When Changes Are Saved](#when-changes-are-saved)
    - [How Values Are Written](#how-values-are-written)
    - [Published Content and Drafts](#published-content-and-drafts)
- [Read-Only Mode](#read-only-mode)

## Introduction

A module's form is the page where editors write an item. You describe it in the module's `form()` method, as a list of fields: AdminPHP builds the admin page, the validation and the saving into your model from it.

The same fields are used for [blocks](/docs/blocks), the rows of a [repeater](/docs/fields) and [settings](/docs/settings). This page describes a module's form: its layout, the help given to editors, and what happens on save. Each field type is described in [Fields](/docs/fields).

## Declaring the Form

`form()` returns an array of fields, each created with `make()` and the name of the model attribute it fills:

```php
use AdminPhp\Fields\Blocks;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use App\AdminPhp\Blocks\ImageBlock;
use App\AdminPhp\Blocks\TextBlock;

public function form(): array
{
    return [
        Text::make('title')->label('Title')->translatable()->required(),
        Text::make('lead')->label('Lead')->translatable()->multiline(),
        Blocks::make('content')->label('Content')->allow([TextBlock::class, ImageBlock::class]),
        Slug::make('slug')->label('Address')->from('title')->prefix('/projects/'),
        Select::make('category')->label('Category')->options([
            'housing' => 'Housing',
            'public' => 'Public Facility',
        ])->inSidebar(),
        Image::make('cover')->label('Cover')->inSidebar(),
    ];
}
```

### Name and Label

The name given to `make()` is that of the model attribute, and so of the table column (except for `Blocks` and `Browser`, which are stored separately). It also identifies the field in validation errors and in display conditions.

`label()` gives the name shown to editors. Without a label, AdminPHP derives it from the field name (`event_on` becomes "Event On"): give one for an admin in another language.

```php
Text::make('event_on')->label('Event Date'),
```

### Field Order

Fields are displayed in the order of the array. Those marked `inSidebar()` go in the [sidebar](#sidebar), also in their own order. Two fields cannot have the same name: the second would replace the first.

## Layout

The form has two columns: the content, in the center, presented like the page it will become, and a sidebar for the publication and settings of the item. On a narrow screen, the sidebar moves below the content.

### Content Column

By default, a field is displayed in the content column, with its label above, its [note](#note) below, and the validation error in red. An asterisk follows the label of a required field, and the current language follows that of a translated field.

### Title and Lead

The first two fields of the content column take the shape of the page they make up, when they are `Text` fields:

- the first is displayed as a title, in large type, on as many lines as needed;
- the second is displayed as a lead, below the title.

These two fields have no label above them: their label, or their [placeholder](#placeholder), is displayed inside the field while it is empty.

```php
return [
    Text::make('title')->label('Project Title')->required(),       // Displayed as a title
    Text::make('lead')->label('In a Few Words')->multiline(),      // Displayed as a lead
    Blocks::make('content')->label('Content')->allow([TextBlock::class]),
];
```

A field of another type in first or second position (a `Select`, an `Image`...) keeps its usual display.

### Other Details

The fields declared after the last `Blocks` field are not part of the page being written: a date, documents, a list of questions. They go in a card of their own, "Other details", below the page. Short fields sit two by two.

### Sidebar

`inSidebar()` places a field in the sidebar, below the publication panel. It suits settings rather than content: a category, a cover image, a highlight.

```php
Select::make('category')->label('Category')->options(ProjectCategory::class)->inSidebar(),
Toggle::make('is_featured')->label('Featured')->inSidebar(),
Image::make('cover')->label('Cover')->inSidebar(),
```

A `Slug` field goes there on its own. To keep it in the content column, pass `false`:

```php
Slug::make('slug')->from('title')->inSidebar(false),
```

The sidebar is displayed when it has something to show: the publication of an already saved publishable item, fields placed there, or a block's settings. The site settings page has only one column: `inSidebar()` has no effect there.

### Block Settings

In a block, a field marked `inSidebar()` is displayed in the sidebar while the block is selected. An image's alternative text fits there, without cluttering the content:

```php
use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Text;

class ImageBlock extends Block
{
    public function form(): array
    {
        return [
            Image::make('image')->label('Image')->required(),
            Text::make('alt')->label('Alternative Text')->translatable()->inSidebar(),
            Text::make('caption')->label('Caption')->translatable(),
        ];
    }
}
```

## Helping the Editor

### Note

`note()` displays help below the field: what the value is for, or the expected format.

```php
Text::make('reference')->label('Reference')->note('The file number, for example "2026-014".'),
```

### Placeholder

`placeholder()` displays an example in the field while it is empty. Without an example, a text field displays its label.

```php
Text::make('website')->label('Company Website')->url()->placeholder('https://...'),
```

### Default Value

`default()` gives a field's value in a new item. It applies to a new item of a module, a new block, a new repeater row, and a setting that was never saved:

```php
Text::make('rooms')->label('Rooms')->number(min: 1, step: 1)->default(1),
Toggle::make('show_map')->label('Show Map')->default(true),
Select::make('category')->options(ProjectCategory::class)->default('housing'),
```

For a translated field, a string is the value of the default language. An array gives one value per language:

```php
Text::make('cta')->translatable()->default('Contact us'),
Text::make('cta')->translatable()->default(['en' => 'Contact us', 'fr' => 'Nous contacter']),
```

> [!NOTE]
> In a module, the default value fills the form of a new item; it is not a fallback value: an existing item whose field is empty stays empty. For a default value in the database, also give it to the column in the migration.

### Input Languages

When the site has several languages (`locales` in `config/adminphp.php`), the form header lets you choose the "Input language". Translated fields then show the value for that language; the others do not change.

A dot marks a language whose translation is incomplete, and a field that is translated in the default language but not in the chosen one displays "Not translated yet". See [Translations](/docs/translations).

## Saving

### When Changes Are Saved

Once an item has been saved for the first time, its changes save themselves shortly after the editor stops typing, as long as the site does not change: the item is offline, or its model uses `HasRevisions`. The "Save" button then disappears from the header. It stays for:

- a new item, until its first save;
- a published item without `HasRevisions`, whose changes go straight to the site;
- a module without publication, and a singleton.

⌘S (Mac) or Ctrl+S saves at any time. When a field is refused, saving stops until it is corrected, and the button comes back. The header shows where the item stands:

| Indicator | Meaning |
| --- | --- |
| "Not saved yet" | A new item, never saved |
| "Unsaved changes" | The form has changed since the last save |
| "Saving…" | The changes are being saved |
| "Not saved: a field needs correcting" | A field was refused |
| "Saved, not published" | Saved changes are waiting in the draft of a published item |
| "Saved" | Everything is saved |

Leaving the page with unsaved changes, by following an admin link or closing the tab, asks for confirmation.

### How Values Are Written

On save, AdminPHP validates the received values (see [Validation](/docs/validation)), then writes them to the model, in a transaction:

| Step | Field Method | What Happens |
| --- | --- | --- |
| 1 | `dehydrate()` | The value is formatted: text is trimmed, empty text becomes `null`, a number becomes an `int` or a `float`, a toggle a boolean |
| 2 | `fillModel()` | The value is written to the model attribute; a translated field replaces all its translations |
| 3 | `beforeModelSave()` | Each field completes the model, even if it was not sent: an empty `Slug` is derived from its source field |
| 4 | | The model is saved |
| 5 | `afterModelSaved()` | What lives outside the model's columns is saved: the blocks of a `Blocks` field, the links of a `Browser` field |

Only the form's fields are written: a value sent for an attribute that is not a field is ignored. For an existing item, fields absent from the request are not touched. A [hidden field](/docs/conditional-fields) keeps the value it had.

Empty translations are not kept: `['en' => 'Delorme House', 'fr' => '']` saves only the English value.

### Published Content and Drafts

For an offline item, or a module without publication, "Save" writes the values to the model: nobody sees the item yet.

For a published item of a module whose model uses `HasRevisions`, "Save" does not change the site. The changes are kept in the item's draft, which each save adds to, until "Publish changes". Publishing then validates the entire form, live version and draft together. Without `HasRevisions`, saving a published item changes the site right away.

See [Drafts and Revisions](/docs/drafts-and-revisions).

## Read-Only Mode

Only one editor modifies an item at a time. While another person is editing it, the form opens read-only: the fields are grayed out and inactive, the "Save", "Publish" and "Move to trash" buttons are disabled, and a banner shows who is editing the item and since when.

The "Take over" button gives the item to the editor who asks for it. The other person then becomes read-only: their unsaved changes can no longer be saved, and "Reload" shows them the latest version.

The server applies the same rule: saving, publishing, unpublishing, discarding the draft, restoring a version or moving to the trash an item that another person is editing is refused. See [Edit Locks](/docs/locks).
