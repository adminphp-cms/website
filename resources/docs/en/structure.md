# Project Structure

- [Introduction](#introduction)
- [Overview](#overview)
- [The Admin Code](#the-admin-code)
    - [Modules](#modules)
    - [Models](#models)
    - [Blocks](#blocks)
    - [Settings](#settings)
    - [The Modules File](#the-modules-file)
- [The Site Views](#the-site-views)
    - [Block Views](#block-views)
    - [Preview Views](#preview-views)
- [Published Files](#published-files)
    - [Configuration](#configuration)
    - [Migrations](#migrations)
    - [Translations](#translations)
    - [Admin Assets](#admin-assets)
- [Media Library Files](#media-library-files)
- [What the Generators Create](#what-the-generators-create)
    - [adminphp:make:module](#adminphpmakemodule)
    - [adminphp:make:block](#adminphpmakeblock)

## Introduction

AdminPHP does not impose a particular structure on you: your models stay in `app/Models`, and your controllers and views stay wherever you usually put them. It adds a few folders to your application, created by the installer and the generators. This page explains where everything lives and what each command creates.

## Overview

An application with a `Project` module, a `Quote` block, and settings:

```
app/
├── AdminPhp/
│   ├── Blocks/
│   │   └── QuoteBlock.php
│   ├── Modules/
│   │   └── ProjectModule.php
│   └── Settings/
│       └── SiteSettings.php
├── Http/Controllers/
│   └── ProjectController.php
└── Models/
    └── Project.php
config/
└── adminphp.php
database/migrations/
├── 2026_12_14_090000_create_adminphp_blocks_table.php
├── …
└── 2026_12_14_091500_create_projects_table.php
lang/vendor/adminphp/           (if you publish the translations)
public/vendor/adminphp/
resources/views/
├── blocks/
│   └── quote.blade.php
└── projects/
    └── show.blade.php
routes/
├── adminphp.php
└── web.php
storage/app/public/adminphp/    (the media library files)
```

## The Admin Code

### Modules

A module describes a type of content in the admin: its model, its form, its listing. Modules live in `app/AdminPhp/Modules`, under the `App\AdminPhp\Modules` namespace, and their class name ends with `Module`:

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    // …
}
```

The class name gives the module identifier, which is used in the admin URLs: `ProjectModule` becomes `project`, and `MenuLinkModule` becomes `menu-link`. See [Modules](/docs/modules).

### Models

Content models are ordinary Eloquent models, in `app/Models`. AdminPHP adds behavior to them through traits (`HasPublication`, `HasBlocks`, `HasRevisions`…), with no base class to extend.

### Blocks

The blocks of `Blocks` fields live in `app/AdminPhp/Blocks`, under the `App\AdminPhp\Blocks` namespace, and their class name ends with `Block`. The class name gives the block type, which is stored in the database and used to find its view: `QuoteBlock` has the type `quote`, and `ImageGalleryBlock` has the type `image-gallery`. See [Blocks](/docs/blocks).

### Settings

The class for the site settings goes in `app/AdminPhp/Settings`, next to the modules and the blocks, and is registered at boot with `registerSettings()`:

```php
use AdminPhp\AdminPhp;
use App\AdminPhp\Settings\SiteSettings;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->registerSettings(SiteSettings::class);
}
```

No generator creates this class. See [Settings](/docs/settings).

### The Modules File

`routes/adminphp.php` declares the modules of the admin. It is created by `php artisan adminphp:install`, and `adminphp:make:module` adds each module it generates to it:

```php
<?php

use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\PageModule;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(PageModule::class);

AdminPhpRoutes::module(ProjectModule::class);
```

Modules appear in the admin menu in the order of this file. It is read each time the application boots, including when the routes are cached. You may change its path with the `routes` key of the [configuration](/docs/configuration).

> [!NOTE]
> This file does not contain the routes of your site. The pages that display your content stay in `routes/web.php`, with your controllers.

## The Site Views

AdminPHP does not display anything on your site: your controllers and your Blade views do that. Two kinds of views do have an expected location, however.

### Block Views

`$item->renderBlocks()` renders each block with the view named after its type, in `resources/views/blocks`: `resources/views/blocks/quote.blade.php` for a `quote` block. You may change the folder with the `blocks.views` key of the [configuration](/docs/configuration).

```blade
{{-- resources/views/blocks/quote.blade.php --}}
<blockquote>{{ $block->translated('text') }}</blockquote>
```

### Preview Views

The preview of a module is rendered by the Blade view named in its `$previewView` property, usually the view of your site that displays a piece of content:

```php
protected ?string $previewView = 'projects.show';
```

Here, that is `resources/views/projects/show.blade.php`. See [Preview](/docs/preview).

## Published Files

### Configuration

`config/adminphp.php` is published by `adminphp:install` and is not replaced afterward, unless you pass `--force`. All its keys are covered in [Configuration](/docs/configuration).

### Migrations

The AdminPHP migrations are copied to `database/migrations` by `adminphp:install`, with the current date in front of their name. They create the package tables, all prefixed with `adminphp_` (`table_prefix` key):

| Table | Contents |
| --- | --- |
| `adminphp_users` | The admin accounts, separate from the site users |
| `adminphp_password_reset_tokens` | The password reset and invitation links |
| `adminphp_medias` | The media library files, their dimensions, their copies, and their focal point |
| `adminphp_media_usages` | Which content uses which file |
| `adminphp_blocks` | The blocks of `Blocks` fields |
| `adminphp_related` | The links between contents of `Browser` fields |
| `adminphp_revisions` | The drafts and the published versions |
| `adminphp_locks` | The editing locks |
| `adminphp_settings` | The settings values |

The migrations of your modules, created by `adminphp:make:module`, sit next to them and create the tables of your content (`projects`), without a prefix. Version both kinds with your code.

### Translations

If you publish the translations to change a sentence of the admin, they are copied to `lang/vendor/adminphp`, with one folder per language:

```bash
php artisan vendor:publish --tag=adminphp-lang
```

```
lang/vendor/adminphp/
├── en/
│   ├── common.php
│   ├── form.php
│   └── …
└── fr/
    └── …
```

Keep only the files and lines you change: the others come from the package. See [Admin Language](/docs/admin-language).

### Admin Assets

The compiled Vue application of the admin is published to `public/vendor/adminphp`: an `assets` folder and the `.vite/manifest.json` manifest, from which the admin reads the files to load. Do not modify them: they are replaced on every `adminphp:install` and every publication of the `adminphp-assets` tag.

## Media Library Files

With the default configuration, files uploaded to the media library are on the `public` disk, in `storage/app/public/adminphp`, under a random name. Their responsive copies are in `storage/app/public/adminphp/variants/{id}`. They are served through the `public/storage` link created by `php artisan storage:link`.

You may change the disk and the folder with `media.disk` and `media.directory` (see [Configuration](/docs/configuration)).

## What the Generators Create

### adminphp:make:module

```bash
php artisan adminphp:make:module Project
```

| File | Contents |
| --- | --- |
| `app/Models/Project.php` | The model, with `HasUlids` and the traits of the chosen features |
| `database/migrations/{date}_create_projects_table.php` | The table: ULID identifier, `title`, and the columns of the features |
| `app/AdminPhp/Modules/ProjectModule.php` | The module, with a `title` field and the fields of the features |
| `routes/adminphp.php` | The line `AdminPhpRoutes::module(ProjectModule::class);` and its `use` statements |

The table name is the plural of the model in snake case: `MenuLink` gives `menu_links`. If a migration already creates this table, it is not written again. With the base module (publication and address), the generated model is:

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublication, HasUlids;
}
```

And the module:

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $description = '';

    protected string $icon = 'file-text';

    public function form(): array
    {
        return [
            Text::make('title')->label('Title')->required(),
            Slug::make('slug')->label('Address')->from('title')->prefix('/projects/'),
        ];
    }
}
```

The labels are written in the admin language (`Title` and `Address` in English, `Titre` and `Adresse` in French). The command options are detailed in [Artisan Commands](/docs/artisan-commands).

### adminphp:make:block

```bash
php artisan adminphp:make:block Quote
```

The command creates the class `app/AdminPhp/Blocks/QuoteBlock.php`, with a `text` field, and its view, `resources/views/blocks/quote.blade.php`, which displays it:

```php
namespace App\AdminPhp\Blocks;

use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Text;

class QuoteBlock extends Block
{
    protected string $title = 'Quote';

    protected string $description = '';

    protected string $icon = 'square';

    public function form(): array
    {
        return [
            Text::make('text')->label('Text')->translatable()->required(),
        ];
    }
}
```

The field is `translatable()` when the site has several content languages. What is left for you to do is allow the block in a `Blocks` field: `->allow([...Blocks::DEFAULTS, QuoteBlock::class])`.
