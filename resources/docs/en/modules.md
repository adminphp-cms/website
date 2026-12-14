# Modules

- [Introduction](#introduction)
- [Creating a Module](#creating-a-module)
    - [Module Name](#module-name)
- [Module Properties](#module-properties)
    - [Model](#model)
    - [Title and Description](#title-and-description)
    - [Icon](#icon)
    - [Title Field](#title-field)
    - [Default Sort](#default-sort)
    - [Preview View](#preview-view)
    - [Nesting Depth](#nesting-depth)
    - [Single Content](#single-content)
- [Methods to Override](#methods-to-override)
    - [The Form](#the-form)
    - [Item Names](#item-names)
    - [Search](#search)
    - [Columns and Filters](#columns-and-filters)
    - [Validating Several Fields](#validating-several-fields)
    - [Preview Variables](#preview-variables)
- [Model Traits](#model-traits)
    - [Publication](#publication)
    - [Drafts and Revisions](#drafts-and-revisions)
    - [Translations](#translations)
    - [Trash](#trash)
    - [Manual Order](#manual-order)
    - [Nesting](#nesting)
    - [Blocks](#blocks)
    - [Links to Other Content](#links-to-other-content)
- [Registering Modules](#registering-modules)
    - [The Modules File](#the-modules-file)
    - [From Code](#from-code)

## Introduction

A module is a PHP class that describes a type of content on your site: the projects of an architecture firm, the articles of a journal, pages, menu links. It tells AdminPHP which Eloquent model it edits, which fields editors fill in, and how the admin list looks.

A module does not replace your model: it describes the model for the admin. On the site, you keep reading your content with Eloquent and Blade. What a module can do (publication, translations, trash, manual order, and so on) comes from the [traits of its model](#model-traits).

## Creating a Module

The `adminphp:make:module` command creates the module, its model, and its migration, and registers it in `routes/adminphp.php` (see [Artisan Commands](/docs/artisan-commands)):

```bash
php artisan adminphp:make:module Project
```

A module extends `AdminPhp\Modules\Module`. At a minimum, it declares its model and its form:

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Image;
use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $title = 'Projects';

    protected string $description = 'The firm\'s work.';

    protected string $icon = 'briefcase';

    public function form(): array
    {
        return [
            Text::make('title')->label('Title')->required(),
            Text::make('lead')->label('Lead')->multiline(),
            Slug::make('slug')->label('Address')->from('title')->prefix('/projects/'),
            Image::make('cover')->label('Cover')->inSidebar(),
        ];
    }
}
```

### Module Name

Every module has a name, taken from its class name without the `Module` suffix, in kebab case: `ProjectModule` becomes `project`, and `MenuLinkModule` becomes `menu-link`. The `name()` method returns it:

```php
(new MenuLinkModule)->name(); // "menu-link"
```

This name is used in the URLs of the admin and of its API (`modules/project/items`). It also serves as the model's alias in Laravel's morph map: AdminPHP's polymorphic tables (blocks, links between content, revisions, locks) store `project` rather than `App\Models\Project`.

> [!WARNING]
> Renaming a module's class changes its name, and therefore the alias stored in these tables: blocks, revisions, and links that were already saved would no longer find their content.

## Module Properties

A module's protected properties control its behavior. All of them have a default value, except `$model`:

| Property | Type | Default | Purpose |
| --- | --- | --- | --- |
| `$model` | `string` | none | The class of the Eloquent model being edited |
| `$title` | `string` | the plural of the name | The module's name in the navigation |
| `$description` | `string` | `''` | A sentence under the module's title |
| `$icon` | `string` | `'file-text'` | The module's Lucide icon |
| `$titleField` | `string` | `'title'` | The field that names an item |
| `$defaultSort` | `string` | `'-updated_at'` | The initial sort of the list |
| `$previewView` | `?string` | `null` | The Blade view used for the preview |
| `$nestingDepth` | `int` | `0` | The number of nesting levels |
| `$isSingleton` | `bool` | `false` | A single item, with no list |

### Model

`$model` is the class of the model the module edits. The form's fields read and write its attributes:

```php
use App\Models\Project;

protected string $model = Project::class;
```

Give the model ULID identifiers (`HasUlids`, with `$table->ulid('id')->primary()` in the migration), as the generator does: a `Browser` field can only select items identified by a ULID.

### Title and Description

`$title` is the module's name in the navigation and at the top of its list. Without a value, AdminPHP derives it from the module's name, in the English plural (`ProjectModule` gives "Projects"): set it yourself for an admin in another language. `$description` is a sentence displayed under this title:

```php
protected string $title = 'Projects';

protected string $description = 'The firm\'s work, from first sketch to delivery.';
```

The `title()` and `description()` methods return these values. Override them to compute the values, for example to translate them:

```php
public function title(): string
{
    return __('Projects');
}
```

### Icon

`$icon` is the name, in kebab case, of a [Lucide](https://lucide.dev) icon from those bundled with the admin. An unknown name displays `file-text`:

```php
protected string $icon = 'briefcase';
```

The icons intended for modules:

| Name | For example for |
| --- | --- |
| `book-open` | Guides, publications |
| `briefcase` | Projects, references |
| `calendar` | Events, agenda |
| `file-text` | Pages (default) |
| `folder` | Categories, folders |
| `house` | Home page |
| `image` | Galleries, photos |
| `layout-grid` | Sections, collections |
| `mail` | Contact, newsletters |
| `map-pin` | Addresses, restaurants, branches |
| `megaphone` | Announcements, press releases |
| `menu` | Navigation menu |
| `newspaper` | Articles, news |
| `shopping-bag` | Products, shop |
| `star` | Highlights, reviews |
| `tag` | Tags |
| `users` | Team, speakers |

The other bundled icons (`columns`, `images`, `pilcrow`, `square`, `type`, `video`, `quote`, `link`, `list`, and so on) are used by [blocks](/docs/blocks) and the interface.

### Title Field

`$titleField` is the name of the field that names an item: in the first column of the list, in the form's breadcrumb, in the picker of a `Browser` field, in search, and for the "(copy)" suffix of a duplicated item. By default, it is `title`:

```php
protected string $titleField = 'name';

public function form(): array
{
    return [
        Text::make('name')->label('Name')->required(),
    ];
}
```

The title field must be a field of the form. An item whose title is empty is named by its identifier.

### Default Sort

`$defaultSort` is the initial order of the list: a column name, prefixed with `-` for descending order. By default, the most recently modified items come first:

```php
protected string $defaultSort = 'title';
```

This sort also applies when the list receives a column that cannot be sorted. A manually ordered module (`HasPosition`) displays its list in that order as long as nothing filters, searches, or sorts it.

### Preview View

`$previewView` is the Blade view of your site that displays an item. It enables the form's "Preview" button, which shows the item as the form describes it, without saving anything:

```php
protected ?string $previewView = 'projects.show';
```

The view receives the item in `$item`, and under the module's name in camel case: `$project` for `ProjectModule`, `$menuLink` for `MenuLinkModule`. Without a view (`null`), the module has no preview. See [Preview](/docs/preview).

### Nesting Depth

`$nestingDepth` is the number of levels under which an item can be filed: `0` for a flat list, `1` for items and their sub-items, `2` for three levels:

```php
use App\Models\MenuLink;

class MenuLinkModule extends Module
{
    protected string $model = MenuLink::class;

    protected string $title = 'Menu';

    protected string $icon = 'menu';

    protected int $nestingDepth = 1;
}
```

The model must use `HasPosition` and `HasNesting`, otherwise the module throws a `LogicException`. See [Ordering and Trees](/docs/trees).

### Single Content

With `$isSingleton`, the module edits a single item, such as the home page: the navigation opens its form directly. The item is created on the first save, and can be neither duplicated nor deleted:

```php
class HomePageModule extends Module
{
    protected string $model = HomePage::class;

    protected string $title = 'Home';

    protected string $icon = 'house';

    protected bool $isSingleton = true;
}
```

`singletonItem()` returns this item, or `null` until it has been saved. See [Singletons](/docs/singletons).

## Methods to Override

### The Form

`form()` is the only required method: it returns the list of the form's fields, in their display order. See [Forms](/docs/forms) and [Fields](/docs/fields).

```php
public function form(): array
{
    return [
        Text::make('title')->label('Title')->required(),
    ];
}
```

### Item Names

`itemTitle()` returns the name of an item in the requested language. By default, it reads the [title field](#title-field), falls back to another filled language, then to the identifier. Override it to compose a name:

```php
use Illuminate\Database\Eloquent\Model;

public function itemTitle(Model $model, string $locale): string
{
    $title = parent::itemTitle($model, $locale);

    return $model->year !== null ? "{$title} ({$model->year})" : $title;
}
```

### Search

`search()` restricts the list query to the items that match the searched term. By default, it searches the title field, ignoring case, in every language if the field is translated. It also serves the picker of `Browser` fields, which goes through the list. Override it to search elsewhere:

```php
use Illuminate\Database\Eloquent\Builder;

public function search(Builder $query, string $term): void
{
    $query->where(function (Builder $query) use ($term): void {
        $query->whereLike('title', "%{$term}%")
            ->orWhereLike('reference', "%{$term}%");
    });
}
```

### Columns and Filters

`columns()` returns the list's columns, and `filters()` its filters. By default, the list shows the title, the publication status for a publishable module, and the date of the last modification, with no filter:

```php
use AdminPhp\Modules\Column;
use AdminPhp\Modules\Filter;

public function columns(): array
{
    return [
        Column::make('cover'),
        Column::make('title')->sortable(),
        Column::status(),
        Column::make('category')->sortable(),
        Column::make('updated_at')->label('Modified')->sortable(),
    ];
}

public function filters(): array
{
    return [
        Filter::make('category'),
        Filter::make('is_featured')->label('Featured'),
    ];
}
```

A column that bears the name of a field takes its label and format. A filter is built from a `Select` or `Toggle` field. See [Listings](/docs/listings).

### Validating Several Fields

`validateTogether()` checks fields against one another, once each of them is valid. It returns the errors by field name:

```php
use Illuminate\Database\Eloquent\Model;

public function validateTogether(array $values, ?Model $item): array
{
    if (isset($values['starts_on'], $values['ends_on']) && $values['ends_on'] < $values['starts_on']) {
        return ['ends_on' => 'The construction must end after it starts.'];
    }

    return [];
}
```

See [Validation](/docs/validation).

### Preview Variables

`previewData()` returns the variables passed to the [preview view](#preview-view). Override it to add some, keeping the default ones:

```php
use Illuminate\Database\Eloquent\Model;

protected function previewData(Model $item): array
{
    return [
        ...parent::previewData($item),
        'otherProjects' => Project::query()->published()->whereKeyNot($item->getKey())->limit(3)->get(),
    ];
}
```

To render something other than a view, override `preview(Model $item)`, which returns a `Renderable` or an HTML string.

## Model Traits

A module's features come from the traits of its model. The generator adds them according to its options:

| Trait | Generator option | Migration | What it enables |
| --- | --- | --- | --- |
| `AdminPhp\Concerns\HasPublication` | `--publishable` | `$table->publication()` | Online, offline, scheduled publication |
| `AdminPhp\Concerns\HasRevisions` | `--revisions` | no column | Drafts of published items, restorable revisions |
| `Spatie\Translatable\HasTranslations` | `--translatable` | `json` columns | Fields translated into each language |
| `Illuminate\Database\Eloquent\SoftDeletes` | `--trashable` | `$table->softDeletes()` | Trash |
| `AdminPhp\Concerns\HasPosition` | `--sortable` | `$table->position()` | Manual order by drag and drop |
| `AdminPhp\Concerns\HasNesting` | `--nested` | `$table->nesting()` | Items filed under other items |
| `AdminPhp\Concerns\HasBlocks` | `--blocks` | no column | Reading and rendering blocks |
| `AdminPhp\Concerns\HasRelated` | none | no column | Reading the items chosen in a `Browser` |

A complete model looks like this:

```php
namespace App\Models;

use AdminPhp\Concerns\HasBlocks;
use AdminPhp\Concerns\HasPublication;
use AdminPhp\Concerns\HasRelated;
use AdminPhp\Concerns\HasRevisions;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasBlocks, HasPublication, HasRelated, HasRevisions, HasTranslations, HasUlids, SoftDeletes;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['title', 'lead'];
}
```

### Publication

`HasPublication` gives an item a status (online or offline) and a publication window. The migration adds its columns with `$table->publication()`. The `published()` scope keeps only the items the site can show at that moment:

```php
$project = Project::query()->published()->where('slug', $slug)->firstOrFail();
```

`isPublished()` tells whether the item is published, and `visibility()` returns its visibility (`AdminPhp\Enums\Visibility`: `Draft`, `Scheduled`, `Live`, or `Expired`). See [Publishing](/docs/publishing).

### Drafts and Revisions

`HasRevisions`, together with `HasPublication`, keeps the changes to a published item in a draft until they are published, along with the history of its published revisions. Without `HasPublication`, the module throws a `LogicException`. Without `HasRevisions`, saving a published item changes the site immediately. See [Drafts and Revisions](/docs/drafts-and-revisions).

### Translations

`HasTranslations`, from the `spatie/laravel-translatable` package, enables `->translatable()` fields. Each translated attribute is listed in `$translatable`, and its column is `json`:

```php
public array $translatable = ['title', 'lead', 'slug'];
```

A translated field whose attribute is missing from `$translatable` throws a `LogicException` on save. See [Translations](/docs/translations).

### Trash

With Laravel's `SoftDeletes`, a deleted item first goes to the trash, from which it can be restored. A [single content](#single-content) module has no trash.

### Manual Order

`HasPosition` lets editors order items by hand, by dragging and dropping in the list. A new item is placed last. The migration adds the column with `$table->position()`, and the `ordered()` scope reads the items in that order:

```php
$projects = Project::query()->published()->ordered()->get();
```

### Nesting

`HasNesting`, together with `HasPosition`, files an item under another item of the same module, down to the module's [depth](#nesting-depth). The migration adds the `parent_id` column with `$table->nesting()`. The trait provides the `parent()` and `children()` relations, and the `roots()` scope:

```php
$menu = MenuLink::query()->roots()->ordered()->with('children')->get();
```

With `SoftDeletes`, an item goes to the trash along with its descendants, and comes back with them.

### Blocks

`HasBlocks` provides the `blocks()` relation and the `renderBlocks()` method, which displays on the site the blocks of a `Blocks` field. See [Blocks](/docs/blocks).

```blade
{{ $project->renderBlocks() }}
```

### Links to Other Content

`HasRelated` reads, with `related()`, the items chosen in one of the module's `Browser` fields, in their order. Only the items the site can show are returned, unless you pass `onlyPublished: false`:

```php
$relatedProjects = $project->related('related_projects');
```

See [Related Content](/docs/relations).

## Registering Modules

### The Modules File

Modules are declared in `routes/adminphp.php`, with the `AdminPhpRoutes` facade. They appear in the navigation in the order of this file:

```php
use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\ArticleModule;
use App\AdminPhp\Modules\HomePageModule;
use App\AdminPhp\Modules\MenuLinkModule;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(HomePageModule::class);
AdminPhpRoutes::module(ProjectModule::class);
AdminPhpRoutes::module(ArticleModule::class);
AdminPhpRoutes::module(MenuLinkModule::class);
```

The file is read each time the application boots, even when routes are cached. Its path is the `routes` key of `config/adminphp.php`. The `adminphp:make:module` generator adds the modules it creates to this file.

### From Code

A module can also be registered from code, for example in the `boot()` method of a service provider, with `registerModules()`:

```php
use AdminPhp\AdminPhp;
use App\AdminPhp\Modules\ProjectModule;

public function boot(): void
{
    app(AdminPhp::class)->registerModules([ProjectModule::class]);
}
```

`registerModule()` registers a single module and returns it. The admin routes of a module registered after AdminPHP has booted are added immediately.
