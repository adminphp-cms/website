# Singletons

- [Introduction](#introduction)
- [Declaring a Singleton](#declaring-a-singleton)
- [In the Admin](#in-the-admin)
    - [Creation on First Save](#creation-on-first-save)
    - [Rejected Actions](#rejected-actions)
    - [Dashboard](#dashboard)
- [On the Site](#on-the-site)
- [Singletons or Settings?](#singletons-or-settings)

## Introduction

The home page, the "About" page, and the legal notices are content that exists only once. A singleton is a module without a list: the admin menu opens its form directly.

It keeps everything that content has: blocks, drafts, versions, preview, translations, and scheduled publication.

## Declaring a Singleton

A singleton is a module with `$isSingleton`:

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Blocks;
use AdminPhp\Fields\Browser;
use AdminPhp\Fields\Text;
use AdminPhp\Modules\Module;
use App\Models\HomePage;

class HomePageModule extends Module
{
    protected string $model = HomePage::class;

    protected string $title = 'Home Page';

    protected string $description = 'The home page title and the featured article.';

    protected string $icon = 'house';

    protected ?string $previewView = 'home';

    protected bool $isSingleton = true;

    public function form(): array
    {
        return [
            Text::make('title')->label('Title')->translatable()->required(),
            Text::make('lead')->label('Lead')->multiline()->translatable(),
            Browser::make('featured')->label('Featured Article')->modules([ArticleModule::class])->max(1),
            Blocks::make('content')->allow([TextBlock::class, ImageBlock::class]),
        ];
    }
}
```

The model and the migration are those of an ordinary module, without a URL or a position:

```php
class HomePage extends Model
{
    use HasBlocks, HasPublication, HasRelated, HasRevisions, HasTranslations, HasUlids;

    public array $translatable = ['title', 'lead'];
}
```

Register the module in `routes/adminphp.php`, like any other.

## In the Admin

The menu link and the dashboard card open the form. A URL to the module's list (`/admin/home-page`) leads there as well. The breadcrumb shows only the module's title, and the actions menu (duplicate, move to trash) is not offered.

### Creation on First Save

Until the page has been saved for the first time, the form is a creation form. The first save creates the content; after that, the menu opens that content.

### Rejected Actions

The API rejects whatever makes no sense for a single content:

| Action | Response |
| --- | --- |
| Create a second content | `409`, "This content already exists: reload the page to edit it." |
| Duplicate | `404` |
| Move to trash, delete | `404` (a singleton has no trash) |
| Bulk actions | `404` |

### Dashboard

The card of a singleton shows no count, but its state: "Live", "Offline", "Changes to publish", or "Not created yet".

## On the Site

Read the page with `first()`. Since it may not exist yet, or may not be published, plan for default values:

```php
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $homePage = HomePage::query()->published()->first();

        return view('home', [
            'homePage' => $homePage,
            'featured' => $homePage?->related('featured')->first(),
        ]);
    }
}
```

```blade
<h1>{{ $homePage?->title ?? 'Welcome' }}</h1>

{{ $homePage?->renderBlocks() }}
```

From a module, `singletonItem()` returns the content, published or not, or `null`:

```php
$homePage = (new HomePageModule)->singletonItem();
```

## Singletons or Settings?

[Settings](/docs/settings) are global values (site name, logo, social networks). They are saved immediately, with no draft, history, or preview, and are reserved for administrators.

A singleton is editorial content: editors write it, preview it, and publish it like an article. Choose it whenever the content reads like a page.
