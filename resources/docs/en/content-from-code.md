# Creating Content from Code

- [Introduction](#introduction)
- [Starting Content](#starting-content)
    - [Creating and Publishing](#creating-and-publishing)
    - [Writing the Values](#writing-the-values)
    - [Running a Seeder Again](#running-a-seeder-again)
    - [Singletons](#singletons)
    - [When the Content Is Refused](#when-the-content-is-refused)
- [Factories](#factories)
    - [Generating a Factory](#generating-a-factory)
    - [The States](#the-states)
- [Which One to Use](#which-one-to-use)

## Introduction

A new site often starts with a few pages and a menu, and tests need content too. Writing the blocks, the links between items, and the publication columns by hand is long, and depends on how AdminPHP stores them. Two tools do it for you:

- `AdminPhp\Content` creates real content, validated as in the admin, from a seeder or a command;
- the `BuildsContent` trait gives your factories what tests need.

Both work with the modules declared in `routes/adminphp.php`.

## Starting Content

### Creating and Publishing

Name the module, then create the item with the values of its form:

```php
use AdminPhp\Content;
use App\AdminPhp\Modules\MenuLinkModule;
use App\AdminPhp\Modules\PageModule;

$about = Content::in(PageModule::class)->publish([
    'title' => 'About',
    'slug' => 'about',
    'content' => [
        ['type' => 'text', 'content' => ['body' => "## Who we are\n\nA **small** studio."]],
    ],
]);

Content::in(MenuLinkModule::class)->publish(['title' => 'About', 'target' => $about]);
```

Both methods return the Eloquent model:

| Method | Effect |
| --- | --- |
| `create($values)` | Saves the item. In a publishable module, it stays offline |
| `publish($values, $startAt, $endAt)` | Saves the item and puts it online, within the given [period](/docs/publishing) if any |

```php
Content::in(PageModule::class)->publish($values, startAt: now()->addWeek());
```

In a module [ordered by hand](/docs/trees), new items go last, also in a seeder that uses `WithoutModelEvents`.

### Writing the Values

The values are those of the form, with three shortcuts:

| Field | What you can write |
| --- | --- |
| `RichText` | Markdown, which becomes the editor's document |
| `Browser` | A model, or several |
| A translatable field | One value per language, or a single one for the default language |

They also work inside [blocks](/docs/blocks) and repeaters:

```php
Content::in(ProjectModule::class)->create([
    'title' => ['en' => 'Lake House', 'fr' => 'Maison du lac'],
    'related_projects' => [$barn, $library],
    'content' => [
        ['type' => 'quote', 'content' => ['quote' => 'Light comes first.', 'author' => 'Camille']],
    ],
]);
```

### Running a Seeder Again

`once()` names the field that recognizes an item. When an item already has this value, it is returned as it is, and nothing is written:

```php
Content::in(PageModule::class)->once('slug')->publish([
    'title' => 'About',
    'slug' => 'about',
]);
```

The seeder can therefore run again on a live site without undoing the work of the editors. Items in the trash count too: a page an editor deleted does not come back.

### Singletons

A [singleton](/docs/singletons) holds a single item, so `once()` needs no field:

```php
Content::in(HomePageModule::class)->once()->publish(['title' => 'Welcome']);
```

Without `once()`, creating an item that already exists throws a `LogicException`.

### When the Content Is Refused

The values go through the [validation](/docs/validation) of the module, as in the admin. An invalid value throws a `ValidationException`, and `publish()` saves nothing when the item cannot be published.

## Factories

### Generating a Factory

The `--factory` option of the module generator also creates the factory of the model:

```bash
php artisan adminphp:make:module Project --factory
```

For an existing factory, add the trait:

```php
namespace Database\Factories;

use AdminPhp\Factories\BuildsContent;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    use BuildsContent;

    public function definition(): array
    {
        return [
            'title' => ['en' => fake()->sentence(3)],
            'slug' => fake()->unique()->slug(),
        ];
    }
}
```

### The States

```php
Project::factory()
    ->published()
    ->withRelated('related_projects', $projects)
    ->withBlocks([
        ['type' => 'text', 'content' => ['body' => "## The place\n\nA **great** view."]],
    ])
    ->create();
```

| State | Effect |
| --- | --- |
| `published()` | Online, since now unless `published_at` is given |
| `unpublished()` | Offline, never published |
| `scheduled($startAt)` | Published, but shown on the site from this date only, in a week by default |
| `withRelated($field, $contents)` | Chooses items in a `Browser` field: a model, several, or a factory that creates them |
| `withBlocks($blocks, $field)` | Fills a `Blocks` field, the first one of the module by default |

An unknown field or block type throws an `InvalidArgumentException`.

## Which One to Use

| | `Content` | `BuildsContent` |
| --- | --- | --- |
| For | Seeders, commands, imports | Tests, demo data |
| Validates the form | Yes | No: a test can create an incomplete item |
| Fills missing values | No | Yes, with the factory's `definition()` |

See [Testing Your Site](/docs/testing) for tests.
