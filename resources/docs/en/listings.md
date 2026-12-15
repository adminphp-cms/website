# Listings

- [Introduction](#introduction)
- [Columns](#columns)
    - [Default Columns](#default-columns)
    - [Declaring Columns](#declaring-columns)
    - [Column Labels](#column-labels)
    - [The Title Column](#the-title-column)
    - [The Status Column](#the-status-column)
    - [Format by Field](#format-by-field)
    - [Columns Outside the Form](#columns-outside-the-form)
    - [Images](#images)
- [Sorting](#sorting)
    - [Sortable Columns](#sortable-columns)
    - [Default Sort](#default-sort)
- [Filters](#filters)
    - [Filtering on a List of Choices](#filtering-on-a-list-of-choices)
    - [Filtering on a Toggle](#filtering-on-a-toggle)
- [Search](#search)
    - [Searching Other Columns](#searching-other-columns)
- [Publication Views](#publication-views)
- [Trash](#trash)
    - [Restoring or Permanently Deleting](#restoring-or-permanently-deleting)
- [Bulk Actions](#bulk-actions)
- [Duplication](#duplication)
- [Pagination](#pagination)
- [Manually Ordered Listings](#manually-ordered-listings)

## Introduction

Every module has its own listing in the admin: it is the page that opens from the menu. It shows the module's content in a table, with columns, sorting, filters, a search box and, depending on the traits of the model, publication views, a trash and actions on several items at once.

Everything is declared on the module class, in the `columns()` and `filters()` methods and the `$defaultSort` property. A column or a filter carries the name of a form field: it takes over the field's label and format, so nothing is repeated.

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Date;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Text;
use AdminPhp\Fields\Toggle;
use AdminPhp\Modules\Column;
use AdminPhp\Modules\Filter;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $defaultSort = '-completed_on';

    public function form(): array
    {
        return [
            Text::make('title')->label('Title')->required(),
            Image::make('cover')->label('Cover')->inSidebar(),
            Select::make('category')->label('Category')->options([
                'housing' => 'Housing',
                'school' => 'School',
                'renovation' => 'Renovation',
            ])->inSidebar(),
            Toggle::make('is_featured')->label('Featured')->inSidebar(),
            Date::make('completed_on')->label('Completed'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('cover'),
            Column::make('title')->sortable(),
            Column::status(),
            Column::make('category')->sortable(),
            Column::make('is_featured')->label('Top'),
            Column::make('completed_on')->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('category'),
            Filter::make('is_featured'),
        ];
    }
}
```

## Columns

### Default Columns

A module that does not declare `columns()` shows three columns: the title (sortable), the publication status if the model uses `HasPublication`, and the date of the last change, "Updated" (sortable).

### Declaring Columns

Override `columns()` and return a list of `Column` objects, in display order. `Column::make()` takes the name of a form field or of a model attribute:

```php
use AdminPhp\Modules\Column;

public function columns(): array
{
    return [
        Column::make('title')->sortable(),
        Column::make('category'),
        Column::make('updated_at')->label('Updated')->sortable(),
    ];
}
```

Declaring `columns()` replaces all the default columns: add the title, the status and the date yourself if you want them.

### Column Labels

A column takes the label (`label()`) of the field with the same name. With no field, it takes the formatted attribute name: `updated_at` becomes "Updated At". Use `label()` to give it another label:

```php
Column::make('is_featured')->label('Top'),
Column::make('created_at')->label('Created'),
```

### The Title Column

The column that carries the name of the module's title field (`$titleField`, `title` by default) is a link to the item's form. It shows the title in the default language, or in another filled language if the title is not translated. A padlock and the name of a person appear in it when someone else is editing the item (see [Edit Locks](/docs/locks)).

```php
class ArchitectModule extends Module
{
    protected string $titleField = 'name';

    public function columns(): array
    {
        return [
            Column::make('name')->sortable(), // The link to the form
            Column::make('city'),
        ];
    }
}
```

> [!WARNING]
> Without the title column, the rows of the listing no longer lead to the form. Keep it in `columns()`.

### The Status Column

`Column::status()` shows where the publication of each item stands: "Live", "Scheduled", "Expired" or "Offline", and the "To publish" badge when changes are waiting in a draft (see [Publishing](/docs/publishing) and [Drafts and Revisions](/docs/drafts-and-revisions)). In the trash, it shows "In trash".

```php
Column::status(),
```

The column is labeled "Status" and is not sortable: `sortable()` has no effect on it. On a module without `HasPublication`, it stays empty.

### Format by Field

A column shows the value in the format of its field:

| Field | What the column shows |
| --- | --- |
| `Text`, `Slug` | The text, in the default language for a translated field |
| `Select` | The label of the option, or comma-separated options for a multiple choice |
| `Toggle` | A check mark, or a dash |
| `Date` | The date, or the date and time with `withTime()` |
| `Image` | A thumbnail of the image |

The `RichText`, `Blocks`, `Repeater` and `Browser` fields have no listing format: a column named after one of them throws a `LogicException` ("cannot be shown as a listing column"). An empty cell shows a dash.

### Columns Outside the Form

A column that matches no field shows the model attribute. Its format comes from the model's casts: `created_at` and `updated_at`, or a `datetime` cast, give a date and time; a `date` cast gives a date; a `boolean` cast gives a check mark; anything else is shown as text. A backed enum shows its value.

```php
// In the Project model: 'visited_at' => 'datetime', 'is_archived' => 'boolean'

Column::make('visited_at')->label('Visit')->sortable(),
Column::make('is_archived')->label('Archived'),
Column::make('reference')->label('Reference'),
```

### Images

A column on an `Image` field shows a small thumbnail of the chosen image, and nothing when no image is chosen. Its label is not displayed at the top of the column, to keep the column narrow. The images of one page of the listing are loaded in a single query.

```php
Column::make('cover'),
```

## Sorting

### Sortable Columns

A column with `sortable()` is sorted by clicking its header: the first click sorts in ascending order, the next in descending order. The chosen sort stays in the page address.

```php
Column::make('title')->sortable(),
Column::make('category')->sortable(),
```

A column on a translated field is sorted by its value in the default language. When values are equal, items are ordered by their primary key.

### Default Sort

`$defaultSort` gives the order of the listing until someone clicks a column: the name of a column or an attribute, preceded by "-" for descending order. It defaults to `-updated_at`, with the most recently changed items first:

```php
protected string $defaultSort = 'title';           // From A to Z
protected string $defaultSort = '-completed_on';   // Most recent completions first
```

The default sort does not need a declared or sortable column. A sort requested on a column that is not sortable is ignored in favor of the default sort.

## Filters

Filters appear as drop-down lists above the listing, next to the search box. A filter is made from a `Select` or `Toggle` form field with the same name:

```php
use AdminPhp\Modules\Filter;

public function filters(): array
{
    return [
        Filter::make('category'),
        Filter::make('is_featured')->label('Highlighted'),
    ];
}
```

The filter takes the label of the field, or the one given to `label()`. Each list starts with "Category: all", which removes the filter. The chosen filters stay in the page address, and a value that is not an option is ignored.

> [!WARNING]
> A filter on another type of field, or on a name that is not a field, throws a `LogicException` ("needs a Select or Toggle field of the same name").

### Filtering on a List of Choices

The filter's options are those of the `Select`: an array, a backed enum or a closure. On a multiple choice (`multiple()`), the filter keeps the items whose list contains the chosen option:

```php
Select::make('tags')->label('Tags')->options([1 => 'Wood', 2 => 'Stone', 3 => 'Concrete'])->multiple(),

// ...

Filter::make('tags'),
```

### Filtering on a Toggle

A filter on a `Toggle` offers "Yes" and "No".

```php
Toggle::make('is_featured')->label('Featured'),

// ...

Filter::make('is_featured'),
```

## Search

The "Search" field of the listing looks for the typed text in the items' title (the `$titleField` field), ignoring case, and in every language for a translated title. The listing updates as you type. The search stays in the page address, and combines with filters and views.

### Searching Other Columns

Override `search()` to search elsewhere. It receives the Eloquent query for the module's items and the typed text, and constrains the query:

```php
use Illuminate\Database\Eloquent\Builder;

public function search(Builder $query, string $term): void
{
    $pattern = '%'.addcslashes($term, '%_\\').'%';

    $query->where(function (Builder $query) use ($pattern): void {
        $query->whereLike('title', $pattern)
            ->orWhereLike('reference', $pattern)
            ->orWhereLike('city', $pattern);
    });
}
```

> [!WARNING]
> Group your conditions in a `where(function ...)` as above. A lone `orWhere()` would be added to the filters and views, and bring back items that they exclude.

## Publication Views

Above the listing of a publishable module, tabs separate the items by publication state, with the number of items in each, search and filters included:

| Tab | Items | Present when the model uses |
| --- | --- | --- |
| All | All items, except those in the trash | `HasPublication` or `SoftDeletes` |
| Published | Published items, including scheduled and expired ones | `HasPublication` |
| Offline | Items that were never published or were unpublished | `HasPublication` |
| To publish | Published items with changes waiting | `HasRevisions` |
| Trash | Items moved to the trash | `SoftDeletes` |

See [Publishing](/docs/publishing) and [Drafts and Revisions](/docs/drafts-and-revisions).

## Trash

With Laravel's `SoftDeletes` trait on the model, a deleted item first goes to a trash. Add the column with `$table->softDeletes()` in the migration:

```php
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;
}
```

In the form, the "More actions" menu offers "Move to trash", after confirmation. The item then leaves the listing and the site: Eloquent queries exclude it.

> [!NOTE]
> Without `SoftDeletes`, the admin offers no deletion: an item can only be unpublished. A [singleton page](/docs/singletons) never has a trash.

### Restoring or Permanently Deleting

In the "Trash" tab, select items to "Restore" or "Delete permanently". A restored item comes back as it was, with its address: an item in the trash keeps its slug, which no other item can take.

Permanent deletion, requested after confirmation, erases the item along with everything AdminPHP keeps for it: its blocks, its versions, its links to other items, the links of other items to it, and the usage of its images in the media library. It cannot be undone.

## Bulk Actions

On a publishable module or one with a trash, a checkbox precedes each row, and "Select all" checks the whole page. Once items are selected, the actions replace the filters:

| Action | Available with | Effect |
| --- | --- | --- |
| Publish | `HasPublication` | Publishes each item, with its draft |
| Unpublish | `HasPublication` | Takes each item off the site, after confirmation |
| Move to trash | `SoftDeletes` | Moves each item to the trash |
| Restore | `SoftDeletes`, in the trash | Brings each item back |
| Delete permanently | `SoftDeletes`, in the trash | Erases each item, after confirmation |

An action applies to 100 items at most. An item that cannot receive it is left aside and stays selected: an item that another person is editing, or an item to publish with a field that is no longer valid. The message tells how many items were processed and how many remain "to complete before publishing".

> [!WARNING]
> "Publish" from the listing puts each item online right away, with no start or end date: the scheduling of an item published this way is removed. Schedule from the form (see [Publishing](/docs/publishing)).

## Duplication

In the form of a saved item, the "More actions" menu offers "Duplicate". The copy is created offline and opened right away:

- it takes the content as it is edited, including a pending draft;
- its title ends with "(copy)" in each of its languages ("(copie)" in French);
- its address is rebuilt from this new title (`charpente-copie`);
- its blocks are copied, and so are its links to other items.

Unsaved changes are not copied: the admin reminds you before duplicating. A singleton page cannot be duplicated.

## Pagination

The listing shows 30 items per page. Below the listing, "Previous" and "Next" change the page, with "Page 2 of 5". The page stays in the address; changing the search, a filter, a view or the sort returns to the first page.

## Manually Ordered Listings

A module whose model uses `HasPosition` shows its items in their order, which you change by drag and drop, and under their parent with `HasNesting`. This listing has no columns, no checkboxes and no pages: it shows everything. As soon as a search, a filter, a tab other than "All" or a sort restricts it, the listing becomes a table again, sorted by `$defaultSort`. See [Ordering and Trees](/docs/trees).
