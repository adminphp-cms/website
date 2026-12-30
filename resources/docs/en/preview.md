# Preview

- [Introduction](#introduction)
- [Enabling the Preview](#enabling-the-preview)
- [The Preview View](#the-preview-view)
    - [Variables Passed to the View](#variables-passed-to-the-view)
    - [Passing Other Variables](#passing-other-variables)
    - [Rendering Something Other Than a View](#rendering-something-other-than-a-view)
- [The Previewed Content](#the-previewed-content)
    - [Content That Was Never Saved](#content-that-was-never-saved)
    - [Unsaved Blocks and Links](#unsaved-blocks-and-links)
    - [The Preview Language](#the-preview-language)
- [In the Admin](#in-the-admin)
- [When the Preview Fails](#when-the-preview-fails)

## Introduction

The preview shows an item as it will appear on the site, with the changes currently in the form, without saving anything. It is rendered by a Blade view of your site, the same one as the real page: the editor sees their layout, their fonts, and their blocks, not an imitation.

Nothing is written to the database: not the content, not its blocks, not its links. A published item stays as it is on the site while the editor previews their changes.

## Enabling the Preview

Set the module's `$previewView` property to the name of the view that displays an item on the site:

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected ?string $previewView = 'projects.show';
}
```

The form then gains a "Preview" button. Without `$previewView` (`null` by default), the module has no preview.

## The Preview View

### Variables Passed to the View

The view receives the item twice: in `$item`, and under the name of the module in camelCase. `ProjectModule` gives `$project`, `MenuLinkModule` gives `$menuLink`, and `HomePageModule` gives `$homePage`. A view written for your site's controller, which expects `$project`, can therefore be used as it is:

```php
// routes/web.php
Route::get('/projects/{slug}', function (string $slug) {
    $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

    return view('projects.show', ['project' => $project]);
});
```

```blade
{{-- resources/views/projects/show.blade.php --}}
<x-layouts.site :title="$project->title">
    <h1>{{ $project->title }}</h1>

    {{ $project->renderBlocks() }}
</x-layouts.site>
```

### Passing Other Variables

When the view expects other variables, override `previewData()`. It receives the previewed item and returns the variables of the view:

```php
use Illuminate\Database\Eloquent\Model;

protected function previewData(Model $item): array
{
    return [
        'project' => $item,
        'otherProjects' => Project::query()->published()->whereKeyNot($item->getKey())->limit(3)->get(),
    ];
}
```

Keep the item under the name the view expects: the returned variables replace the default ones.

### Rendering Something Other Than a View

For a rendering that does not go through `view()`, override `preview()`. It receives the item and returns a view (`Renderable`) or the HTML directly:

```php
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;

public function preview(Model $item): Renderable|string
{
    return view('projects.show', [
        'project' => $item,
        'isPreview' => true,
    ]);
}
```

Keep `$previewView` set: it is what makes the "Preview" button appear.

## The Previewed Content

The item passed to the view is an in-memory copy of the saved item, with the values of the form applied on top: pending draft and unsaved changes included. It is never saved. The values are not validated: an incomplete form can be previewed too.

Fields are computed as they are on save: an address (`Slug`) left empty is generated from the title, just as it would be on save. The Eloquent relations that you load in the view read from the database, so they return the saved values, except two that follow the form: a `belongsTo` on the column of a field, such as the [media of an `Image` field](/docs/displaying-content#images), and those declared with [`relatedTo()`](/docs/relations#as-an-eloquent-relationship).

### Content That Was Never Saved

The preview also works before the first save. The item is then a new model: `$item->exists` is `false`. A model with ULID or UUID keys receives a temporary key, which matches nothing in the database; otherwise its key is `null`.

> [!WARNING]
> A view that builds a URL from the item's key, `route('projects.edit', $project)` for example, fails or leads nowhere on an item that was never saved. Test `$project->exists` first, or build the URL from the slug.

### Unsaved Blocks and Links

With `HasBlocks`, `$item->blocks` and `$item->renderBlocks()` return the blocks of the form, in their order, even those that were just added. With `HasRelated`, `$item->related('...')` returns the items chosen in the form, not the saved ones (see [Related Content](/docs/relations)):

```blade
{{ $project->renderBlocks() }}

@foreach ($project->related('related_projects') as $related)
    <a href="/projects/{{ $related->slug }}">{{ $related->title }}</a>
@endforeach
```

`related()` keeps its behavior: without `onlyPublished: false`, it only returns published items, in the preview as on the site.

### The Preview Language

The preview is rendered in the input language chosen in the form: AdminPHP sets the application language to it for the duration of the rendering. `$project->title`, `__()`, and `$block->translated()` therefore return the text in that language. See [Translations](/docs/translations).

## In the Admin

The "Preview" button in the form header opens the preview beside the text, or in full screen on a narrow window:

- it follows the form: each change updates it after a short delay, with "Updating…" displayed during the rendering;
- the header reminds you that "Unsaved changes included" and shows the previewed language;
- "Full screen" and "Show beside the text" switch from one to the other;
- three buttons show the page at the width of a "Desktop", a "Tablet", or a "Mobile";
- "Refresh" renders it again, and "Close preview" or the Esc key closes it.

The links of the previewed page open in a new tab, provided that the view renders a full page, with its `<head>` tag.

## When the Preview Fails

An error thrown during rendering does not break the admin. The preview displays "The preview could not be shown." followed by the message of the original error, without the path of the view file, and the error is reported like the other exceptions of the application, in your logs.

The most frequent errors come from an empty value that the view did not expect, on an item still being written. Plan for these cases with the `?->` or `??` operators:

```blade
<p>Completed in {{ $project->completed_on?->format('Y') ?? '…' }}</p>

@if ($cover = \AdminPhp\Models\Media::query()->find($project->cover))
    <x-adminphp::image :media="$cover" sizes="100vw" />
@endif
```

A module without `$previewView` has no "Preview" button, and its preview route responds with a 404.
