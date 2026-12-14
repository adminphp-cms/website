# Displaying Content

- [Introduction](#introduction)
- [Routes and Controllers](#routes-and-controllers)
    - [A List of Content](#a-list-of-content)
    - [A Content Item by Its Address](#a-content-item-by-its-address)
- [Showing Only What Is Live](#showing-only-what-is-live)
- [Translated Fields](#translated-fields)
- [Images](#images)
- [Blocks](#blocks)
- [Rich Text](#rich-text)
- [Related Content](#related-content)
- [Menus](#menus)
- [Settings](#settings)
- [Page Title and Description](#page-title-and-description)

## Introduction

AdminPHP does not generate your site: it fills your tables. The site remains an ordinary Laravel application, with your routes, your controllers, and your Blade views, which read the content through its Eloquent models. This page gathers the ways to read it.

## Routes and Controllers

### A List of Content

```php
// routes/web.php
Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');
```

```php
class ProjectController extends Controller
{
    public function index(): View
    {
        return view('projects.index', [
            'projects' => Project::query()->published()->latest('published_at')->paginate(12),
        ]);
    }
}
```

### A Content Item by Its Address

```php
public function show(string $slug): View
{
    $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

    return view('projects.show', ['project' => $project]);
}
```

With a translated address, search in the current language:

```php
$project = Project::query()->published()
    ->where('slug->'.app()->getLocale(), $slug)
    ->firstOrFail();
```

> [!NOTE]
> Give the module's `$previewView` the view used by `show`: the [preview](/docs/preview) will then show the content exactly as the site does.

## Showing Only What Is Live

For a publishable model, `published()` keeps only the content that is live at this moment: published, and within its publication window. Never forget this scope on the site side. See [Publishing](/docs/publishing).

```php
Project::query()->published()->get();
$project->isPublished();
```

## Translated Fields

A translated attribute is read in the application's language:

```blade
<h1>{{ $project->title }}</h1>
<p>{{ $project->getTranslation('lead', 'en') }}</p>
```

See [Translations](/docs/translations).

## Images

An `Image` field stores the ID of its media. Add a method to the model to load it:

```php
use AdminPhp\Models\Media;

public function coverMedia(): ?Media
{
    return $this->cover !== null ? Media::query()->find($this->cover) : null;
}
```

```blade
@if ($cover = $project->coverMedia())
    <x-adminphp::image :media="$cover" :alt="$project->title" sizes="(min-width: 1024px) 50vw, 100vw" class="aspect-[4/3] w-full object-cover" />
@endif
```

See [Responsive Images](/docs/images) and [Focal Point](/docs/focal-point).

## Blocks

```blade
{{ $project->renderBlocks() }}
```

Each block is rendered by its view, in `resources/views/blocks`. See [Blocks](/docs/blocks).

## Rich Text

```blade
<x-adminphp::rich-text :content="$project->body" class="prose" />
```

See [Rich Text](/docs/rich-text).

## Related Content

```blade
@foreach ($project->related('related_projects') as $relatedProject)
    <a href="{{ route('projects.show', $relatedProject->slug) }}">{{ $relatedProject->title }}</a>
@endforeach
```

See [Related Content](/docs/relations).

## Menus

A menu is a sorted, nested module:

```php
$links = MenuLink::query()->roots()->ordered()->with('children')->get();
```

See [Ordering and Trees](/docs/trees).

## Settings

```blade
<footer>{{ app(AdminPhp\AdminPhp::class)->setting('site_name') }}</footer>
```

See [Settings](/docs/settings).

## Page Title and Description

The fields of the content naturally provide the title and description of the page:

```blade
<x-layouts.site :title="$project->title" :description="$project->lead">
    {{-- … --}}
</x-layouts.site>
```

For values specific to SEO, add fields in the side column:

```php
Text::make('meta_title')->label('Title for search engines')->translatable()->maxLength(60)->inSidebar(),
Text::make('meta_description')->label('Description for search engines')->multiline()->translatable()->inSidebar(),
```
