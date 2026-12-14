# Testing Your Site

- [Introduction](#introduction)
- [Signing In as an Editor](#signing-in-as-an-editor)
- [Testing a Module](#testing-a-module)
    - [Creating Content](#creating-content)
    - [Updating and Publishing](#updating-and-publishing)
    - [Validation](#validation)
    - [Preview](#preview)
- [Testing the Site](#testing-the-site)
    - [Factories](#factories)
    - [Public Pages](#public-pages)
    - [Blocks](#blocks)
- [Tips](#tips)

## Introduction

Your modules, blocks, and views are your application's code: test them like the rest, with Pest or PHPUnit. Two kinds of tests complement each other:

- Admin tests go through its API, as the interface does, and check that your forms save what they should.
- Site tests create content with factories and check your pages.

## Signing In as an Editor

Admin accounts are `AdminPhp\Models\User` models, signed in through their own guard. The package provides a factory:

```php
use AdminPhp\AdminPhp;
use AdminPhp\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(), app(AdminPhp::class)->guardName());
});
```

The factory creates an administrator. Its `editor()`, `invited()`, and `deactivated()` states cover the other cases.

```php
$this->actingAs(User::factory()->editor()->create(), app(AdminPhp::class)->guardName());
```

## Testing a Module

The admin API lives under `/admin/api`. A module's content is at `/admin/api/modules/{module}/items`, where `{module}` is the module's name in kebab-case (`ProjectModule` → `project`).

### Creating Content

Send the form values in the shape the form edits: an array per language for a translated field, a list of references for a `Browser`.

```php
it('creates a project', function () {
    $id = $this->postJson('/admin/api/modules/project/items', [
        'title' => ['en' => 'Lake House'],
        'category' => 'housing',
        'related_projects' => [],
    ])->assertCreated()->json('data.id');

    expect(Project::query()->findOrFail($id))
        ->title->toBe('Lake House')
        ->slug->toBe('lake-house');
});
```

### Updating and Publishing

```php
it('publishes a project', function () {
    $project = Project::factory()->create();

    $this->putJson("/admin/api/modules/project/items/{$project->id}", ['title' => ['en' => 'New Title']])
        ->assertOk();

    $this->postJson("/admin/api/modules/project/items/{$project->id}/publish")
        ->assertOk();

    expect($project->fresh()->isPublished())->toBeTrue();
});
```

Publishing also accepts `publishStartAt` and `publishEndAt` for scheduled publication, and `values` to publish changes at the same time.

| Request | Effect |
| --- | --- |
| `GET  /admin/api/modules/{module}/items` | List |
| `POST /admin/api/modules/{module}/items` | Create |
| `GET  /admin/api/modules/{module}/items/{id}` | Read |
| `PUT  /admin/api/modules/{module}/items/{id}` | Save (as a draft for published content with `HasRevisions`) |
| `DELETE /admin/api/modules/{module}/items/{id}` | Move to trash |
| `POST /admin/api/modules/{module}/items/{id}/publish` | Publish |
| `POST /admin/api/modules/{module}/items/{id}/unpublish` | Unpublish |
| `POST /admin/api/modules/{module}/items/{id}/duplicate` | Duplicate |
| `POST /admin/api/modules/{module}/preview` | Preview new content |
| `POST /admin/api/modules/{module}/items/{id}/preview` | Preview existing content |

### Validation

```php
it('asks for the address of an external link', function () {
    $this->postJson('/admin/api/modules/menu-link/items', [
        'title' => ['en' => 'Instagram'],
        'kind' => 'external',
        'url' => null,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['url']);
});
```

### Preview

The preview receives the values under `values`, and the language under `locale`:

```php
it('previews a project before it is saved', function () {
    $this->postJson('/admin/api/modules/project/preview', [
        'values' => ['title' => ['en' => 'Lake House']],
        'locale' => 'en',
    ])
        ->assertOk()
        ->assertSee('Lake House');
});
```

## Testing the Site

### Factories

Give your models factories with a published state:

```php
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => ['en' => fake()->sentence(3)],
            'slug' => fake()->unique()->slug(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => PublicationStatus::Published,
            'published_at' => now(),
        ]);
    }
}
```

### Public Pages

```php
it('shows only the projects online', function () {
    Project::factory()->published()->create(['title' => ['en' => 'Live']]);
    Project::factory()->create(['title' => ['en' => 'Draft']]);

    $this->get('/projects')
        ->assertOk()
        ->assertSee('Live')
        ->assertDontSee('Draft');
});
```

If your views load their files with `@vite`, call `$this->withoutVite()` in the tests that do not compile the assets.

### Blocks

The safest approach is to create the blocks through the API, as the admin does, and then check the page:

```php
it('renders the quote blocks of a project', function () {
    $id = $this->postJson('/admin/api/modules/project/items', [
        'title' => ['en' => 'Lake House'],
        'content' => [
            ['type' => 'quote', 'content' => ['quote' => ['en' => 'Light comes first.'], 'author' => 'Camille']],
        ],
    ])->json('data.id');

    $this->postJson("/admin/api/modules/project/items/{$id}/publish")->assertOk();

    $this->get('/projects/lake-house')->assertSee('Light comes first.');
});
```

## Tips

- Use `RefreshDatabase`: admin tests write to the database.
- A test that goes through the API checks your form, the validation, and the saving all at once. Prefer it to `Model::create()` when testing a module.
- Test each public page at least once with live content and with offline content.
