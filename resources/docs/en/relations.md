# Relations

- [Introduction](#introduction)
- [The Browser Field](#the-browser-field)
- [Preparing the Model](#preparing-the-model)
- [Reading Related Content](#reading-related-content)
    - [As an Eloquent Relationship](#as-an-eloquent-relationship)
    - [Several Modules in One Field](#several-modules-in-one-field)
    - [Offline Content](#offline-content)
    - [All Link Rows](#all-link-rows)
- [In Blocks, Repeaters, and Settings](#in-blocks-repeaters-and-settings)
- [Preview](#preview)
- [Deleting Linked Content](#deleting-linked-content)

## Introduction

An item often mentions others: the related projects of a project, the review featured on the home page, the page a menu link points to. The `Browser` field lets editors choose them, in the order they want, from the items of one or more modules.

## The Browser Field

```php
use AdminPhp\Fields\Browser;

Browser::make('related_projects')
    ->label('Related Projects')
    ->modules([ProjectModule::class])
    ->max(3),

Browser::make('target')
    ->label('Page or Article')
    ->modules([PageModule::class, ArticleModule::class])
    ->max(1)
    ->required(),
```

| Method | Effect |
| --- | --- |
| `modules(array $moduleClasses)` | The modules to choose from |
| `max(int $max)` | The number of items allowed |

In the admin, the editor searches items by title, adds them, reorders them, and removes them. Only existing items from the allowed modules are accepted, each one once.

## Preparing the Model

On a module, links are not a column of the model: they are stored in the `adminphp_related` table, along with their order. The model uses the `HasRelated` trait:

```php
use AdminPhp\Concerns\HasRelated;

class Project extends Model
{
    use HasRelated;
}
```

No migration is needed.

## Reading Related Content

`related()` returns the items chosen in a field, in the chosen order, with one query per type of item:

```php
$relatedProjects = $project->related('related_projects');
```

```blade
@foreach ($project->related('related_projects') as $relatedProject)
    <a href="{{ route('projects.show', $relatedProject->slug) }}">{{ $relatedProject->title }}</a>
@endforeach
```

A single item:

```php
$target = $menuLink->related('target')->first();
```

Items from several modules arrive mixed together, in the chosen order: tell them apart by their class.

### As an Eloquent Relationship

`related()` queries on every call. To eager load the items of a list, or to filter on them, declare the field as a relationship with `relatedTo()`, giving the model and the name of the field:

```php
use AdminPhp\Concerns\HasRelated;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Project extends Model
{
    use HasRelated;

    public function relatedProjects(): MorphToMany
    {
        return $this->relatedTo(Project::class, 'related_projects');
    }
}
```

```php
Project::query()->published()->with('relatedProjects')->get();
Project::query()->whereHas('relatedProjects', fn ($query) => $query->whereKey($project))->get();
```

It keeps the chosen order and leaves out what is not online, in `whereHas()` too, unless you declare it with `onlyPublished: false`. It is read only: `attach()`, `sync()`, and the like throw a `LogicException`, since the admin writes the choices.

### Several Modules in One Field

A relationship gives one model. When a field offers several modules, such as the target of a menu link, eager load `relatedItems.related`: `related()` then makes no query.

```php
$links = MenuLink::query()->published()->with('relatedItems.related')->get();

$links->first()->related('target')->first(); // A page, an article…
```

> [!NOTE]
> Once `relatedItems` is loaded, `related()` reads it. If your code changes the links afterward, reload it with `$menuLink->load('relatedItems.related')`.

### Offline Content

By default, `related()` returns only the items the site can show: those of a publishable model must be online. Deleted items are ignored. To get them all:

```php
$project->related('related_projects', onlyPublished: false);
```

### All Link Rows

`relatedItems()` is the Eloquent relation to the rows of all the model's `Browser` fields, sorted. It is useful for knowing whether an item has links without loading them:

```php
$menuLink->relatedItems()->where('browser_name', 'target')->exists();
```

## In Blocks, Repeaters, and Settings

In a block, a repeater, or the settings, links are saved with the rest of the content, as a list of references `[['type' => 'project', 'id' => '01J…'], …]`, where the type is the module's name.

In a block, read them with `related()`:

```php
class FeaturedProjectsBlock extends Block
{
    public function form(): array
    {
        return [
            Browser::make('projects')->modules([ProjectModule::class])->max(4),
        ];
    }
}
```

```blade
{{-- resources/views/blocks/featured-projects.blade.php --}}
@foreach ($block->related('projects') as $project)
    <x-project-card :project="$project" />
@endforeach
```

Elsewhere, resolve the references with `Related::resolve()`, which follows the same rules:

```php
use AdminPhp\AdminPhp;
use AdminPhp\Models\Related;

$featured = Related::resolve(app(AdminPhp::class)->setting('featured_projects') ?? []);
```

## Preview

In the [preview](/docs/preview), `related()` and the relationships declared with `relatedTo()` return the items chosen in the form, even if unsaved: the view has nothing special to do.

## Deleting Linked Content

An item moved to the trash disappears from the links on the site, since it is no longer found, and reappears if it is restored. Once permanently deleted, its links are erased, in both directions.
