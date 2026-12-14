# Your First Module

- [Introduction](#introduction)
- [Generating the Module](#generating-the-module)
- [Adding the Columns](#adding-the-columns)
- [Completing the Model](#completing-the-model)
- [Describing the Form](#describing-the-form)
    - [The Module Title and Description](#the-module-title-and-description)
- [Configuring the Listing](#configuring-the-listing)
    - [Columns](#columns)
    - [Filters](#filters)
- [Running the Migrations](#running-the-migrations)
- [Writing in the Admin](#writing-in-the-admin)
- [Displaying Projects on the Site](#displaying-projects-on-the-site)
    - [Routes](#routes)
    - [The Controller](#the-controller)
    - [Views](#views)
- [Previewing Before Publishing](#previewing-before-publishing)
- [What's Next](#whats-next)

## Introduction

This tutorial builds a piece of content from start to finish: the projects of an architecture firm. Each project has a title, an address, a summary, a location, a year, a category, and a cover image. The architects write and publish them in the admin. The site lists them at `/projects` and shows each one on its own page.

A module is made of three files: an Eloquent model, a migration, and the module class. The generator creates them for you. Before you begin, AdminPHP must be [installed](/docs/installation).

## Generating the Module

```bash
php artisan adminphp:make:module Project
```

The command first offers a base module, with publication and an address. Accept it: it is what you need for content that has its own page on the site. If you decline, you may choose the features one by one (revisions, translations, trash, manual ordering, blocks), which are also available as options. See [Artisan Commands](/docs/artisan-commands).

The command creates four things:

- the model `app/Models/Project.php`;
- the migration `database/migrations/{date}_create_projects_table.php`;
- the module `app/AdminPhp/Modules/ProjectModule.php`;
- the module declaration in `routes/adminphp.php`:

```php
use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(ProjectModule::class);
```

## Adding the Columns

The generated migration already contains the ID, the title, the address (`slug`), and the publication columns. Add the columns for your fields:

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('category', 50)->nullable();
            $table->ulid('cover')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->date('completed_on')->nullable();
            $table->publication();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
```

Two points to note:

- `$table->publication()` adds the publication columns: `status`, `published_at`, `publish_start_at`, and `publish_end_at`, along with their index.
- An `Image` field stores the ID of the image in the media library, which is a ULID. The `cover` column is therefore a `ulid()`.

## Completing the Model

The generated model uses two traits: `HasPublication` for publication and `HasUlids` for the ID. Add the casts for the columns that are not text:

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublication, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'completed_on' => 'date',
        ];
    }
}
```

## Describing the Form

The admin form is the `form()` method of the module: a list of fields, in the order they are displayed. Each field is named after its column.

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Date;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use AdminPhp\Fields\Toggle;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $title = 'Projects';

    protected string $description = 'The firm\'s completed work.';

    protected string $icon = 'briefcase';

    public function form(): array
    {
        return [
            Text::make('title')->label('Title')->required(),
            Slug::make('slug')->label('Address')->from('title')->prefix('/projects/'),
            Text::make('summary')->label('Summary')->multiline()->maxLength(400)
                ->note('Shown in the project list.'),
            Text::make('location')->label('Location')->placeholder('Lausanne'),
            Text::make('year')->label('Year')->number(min: 1950, max: 2100),
            Date::make('completed_on')->label('Completion'),
            Select::make('category')->label('Category')->options([
                'housing' => 'Housing',
                'public' => 'Public Facility',
                'renovation' => 'Renovation',
            ])->inSidebar(),
            Image::make('cover')->label('Cover')->inSidebar(),
            Toggle::make('is_featured')->label('Featured')->inSidebar(),
        ];
    }
}
```

Here are a few of the methods used above:

| Method | Effect |
| --- | --- |
| `required()` | The field must be filled in to save |
| `from('title')` | The address is filled in from the title, as long as it has not been changed |
| `prefix('/projects/')` | The beginning of the address, displayed in front of the field |
| `multiline()` | A multi-line text area |
| `number(min: …, max: …)` | A number, validated and stored as such |
| `note()` | A hint displayed below the field |
| `placeholder()` | An example displayed while the field is empty |
| `inSidebar()` | The field goes in the side column, with the publication and the address |

The address (`Slug`) goes in the side column on its own. All fields and their options are covered in [Fields](/docs/fields).

### The Module Title and Description

Three properties control how the module looks in the admin:

- `$title` is its name in the menu. Without it, the name is the plural of the class name in English ("Projects").
- `$description` is a sentence displayed below this title.
- `$icon` is the name of a [Lucide](https://lucide.dev/icons) icon, in kebab case: `briefcase`, `newspaper`, `calendar`…

## Configuring the Listing

### Columns

By default, the project listing shows the title, the publication status, and the date of the last modification. The `columns()` method of the module changes this:

```php
use AdminPhp\Modules\Column;

public function columns(): array
{
    return [
        Column::make('cover'),
        Column::make('title')->sortable(),
        Column::status(),
        Column::make('category')->sortable(),
        Column::make('year')->label('Year')->sortable(),
        Column::make('updated_at')->label('Modified')->sortable(),
    ];
}
```

A column takes the label and the format of its field: a thumbnail for `cover`, the option label for `category`. `Column::status()` shows the publication status (live, scheduled, offline). `sortable()` lets you sort the listing by clicking the header.

### Filters

`Select` and `Toggle` fields can be used as filters above the listing:

```php
use AdminPhp\Modules\Filter;

public function filters(): array
{
    return [
        Filter::make('category'),
        Filter::make('is_featured'),
    ];
}
```

See [Listings](/docs/listings) for search, the default sort, and views.

## Running the Migrations

```bash
php artisan migrate
```

Reload the admin: "Projects" appears in the "Content" section of the menu.

## Writing in the Admin

1. Open "Projects", then click "Create".
2. Enter the title, for example "Lake House". The address fills in on its own: `/projects/lake-house`.
3. Fill in the other fields. In the side column, choose a category and a cover from the media library, or upload a new image.
4. Click "Save" (or ⌘/Ctrl+S). The project is saved, but not yet visible on the site: it is "Offline".
5. Click "Publish". The project is "Live".

In the publication panel, "Schedule publication" lets you choose a go-live date and an end date. A scheduled project appears on the site only between these two dates.

> [!NOTE]
> This module has no revisions: once a project is live, every save changes the site immediately. To keep the changes to published content waiting in a draft, generate the module with `--revisions` (see [Drafts and Revisions](/docs/drafts-and-revisions)).

## Displaying Projects on the Site

AdminPHP does not display anything on your site: your projects are Eloquent models, read by your controllers and rendered by your views.

### Routes

In `routes/web.php`:

```php
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projects/{slug}', [ProjectController::class, 'show'])->name('projects.show');
```

### The Controller

```bash
php artisan make:controller ProjectController
```

The `published()` scope of `HasPublication` keeps only the projects that are live and within their publication period:

```php
namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Contracts\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->published()
            ->orderByDesc('year')
            ->get();

        return view('projects.index', ['projects' => $projects]);
    }

    public function show(string $slug): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('projects.show', ['project' => $project]);
    }
}
```

A project that is offline, not yet live, or expired therefore returns a 404 error.

### Views

The listing, in `resources/views/projects/index.blade.php`:

```blade
<h1>Projects</h1>

@foreach ($projects as $project)
    <article>
        <h2><a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a></h2>
        <p>{{ $project->location }}, {{ $project->year }}</p>
        <p>{{ $project->summary }}</p>
    </article>
@endforeach
```

The project page, in `resources/views/projects/show.blade.php`. The `cover` field contains the ID of the image: the `Media` model retrieves it, and the `<x-adminphp::image>` component displays it with its responsive copies:

```blade
@php($cover = \AdminPhp\Models\Media::query()->find($project->cover))

<article>
    <h1>{{ $project->title }}</h1>

    <x-adminphp::image :media="$cover" :alt="$project->title" sizes="100vw" />

    <p>{{ $project->location }} · {{ $project->completed_on?->translatedFormat('F Y') }}</p>

    <p>{!! nl2br(e($project->summary)) !!}</p>
</article>
```

The component displays nothing when the project has no cover. See [Responsive Images](/docs/images) and [Displaying Content](/docs/displaying-content).

## Previewing Before Publishing

The preview shows a project as it will appear on the site, including changes that are not saved yet. It reuses your own view: give its name to the module.

```php
class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected ?string $previewView = 'projects.show';

    // …
}
```

The "Preview" button appears in the form. The view receives the project under two names: `$item`, and the module name in camel case, here `$project`. This is why the `projects.show` view above computes the cover itself: it works for the site and for the preview alike, without expecting anything from the controller.

> [!WARNING]
> The previewed project is never saved, and its values are not validated: a required field may be empty. Write the view so that it tolerates an empty field, like `completed_on?->` above.

See [Preview](/docs/preview).

## What's Next

- Translate the projects: [Translations](/docs/translations).
- Build a project page with blocks: [Blocks](/docs/blocks).
- Keep changes in a draft and restore older versions: [Drafts and Revisions](/docs/drafts-and-revisions).
- Order the projects by hand: [Ordering and Trees](/docs/trees).
- All the options of a module: [Modules](/docs/modules).
