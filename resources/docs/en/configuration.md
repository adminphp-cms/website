# Configuration

- [Introduction](#introduction)
- [Summary](#summary)
- [Admin Address](#admin-address)
    - [Path](#path)
    - [Domain](#domain)
    - [Link to the Site](#link-to-the-site)
    - [Middleware](#middleware)
- [Languages](#languages)
    - [Interface Language](#interface-language)
    - [Content Languages](#content-languages)
- [Modules](#modules)
- [Authentication](#authentication)
    - [Guard](#guard)
    - [Passwords and Invitations](#passwords-and-invitations)
    - [Two-Factor Authentication](#two-factor-authentication)
    - [Restricting Access](#restricting-access)
- [Tables](#tables)
- [Media Library](#media-library)
    - [Disk and Directory](#disk-and-directory)
    - [Accepted Files](#accepted-files)
    - [Responsive Copies](#responsive-copies)
    - [Image Driver](#image-driver)
    - [Queue](#queue)
- [Edit Locks](#edit-locks)
- [Blocks](#blocks)
- [AI Assistants](#ai-assistants)

## Introduction

AdminPHP's configuration lives in `config/adminphp.php`, published by `php artisan adminphp:install`. A few keys are set through environment variables, in your `.env`; the others are changed in the file.

The package's file is merged with yours: a key missing from your file keeps its default value. You may therefore keep only the keys you change.

## Summary

| Key | Environment Variable | Default Value |
| --- | --- | --- |
| `path` | `ADMINPHP_PATH` | `'admin'` |
| `domain` | `ADMINPHP_DOMAIN` | `null` |
| `site_url` | `ADMINPHP_SITE_URL` | `null` (the application's address) |
| `locale` | `ADMINPHP_LOCALE` | `null` (the application's language) |
| `middleware` | | `['web']` |
| `routes` | | `base_path('routes/adminphp.php')` |
| `guard` | | `'adminphp'` |
| `passwords.reset_expire` | | `60` (minutes) |
| `passwords.invitation_expire` | | `60 * 24 * 7` (minutes, 7 days) |
| `two_factor.required` | `ADMINPHP_2FA_REQUIRED` | `false` |
| `locales` | | `['fr', 'en']` |
| `table_prefix` | | `'adminphp_'` |
| `media.disk` | `ADMINPHP_MEDIA_DISK` | `'public'` |
| `media.directory` | | `'adminphp'` |
| `media.max_size` | | `10240` (KB) |
| `media.mimes` | | `['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif']` |
| `media.document_mimes` | | `['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'zip']` |
| `media.sizes` | | `['sm' => 480, 'md' => 960, 'lg' => 1600, 'xl' => 2400]` |
| `media.variant_format` | | `'webp'` |
| `media.variant_quality` | | `80` |
| `media.driver` | `ADMINPHP_IMAGE_DRIVER` | `'gd'` |
| `media.queue` | `ADMINPHP_MEDIA_QUEUE` | `null` (the default connection) |
| `locks.ttl` | | `120` (seconds) |
| `blocks.views` | | `'blocks'` |
| `mcp.enabled` | `ADMINPHP_MCP` | `true` |
| `mcp.path` | | `'mcp'` |
| `mcp.middleware` | | `['throttle:60,1']` |
| `mcp.dev_server` | `ADMINPHP_MCP_DEV` | `true` when the environment is `local` |

## Admin Address

### Path

`path` is the prefix of the admin's addresses: `admin` places it at `/admin`. Its API is served under `/admin/api`.

```dotenv
ADMINPHP_PATH=manage
```

The admin is then at `https://atelier-lumen.ch/manage`.

### Domain

`domain` serves the admin on a separate domain or subdomain. By default (`null`), it responds on all of the application's domains.

```dotenv
ADMINPHP_DOMAIN=admin.atelier-lumen.ch
```

The `path` is always added to the domain: here, the admin is at `https://admin.atelier-lumen.ch/admin`.

### Link to the Site

The admin's "View site" link leads to `site_url`, or to the application's address (`APP_URL`) when it is empty. Set it when the admin is on a different domain than the site:

```dotenv
ADMINPHP_SITE_URL=https://atelier-lumen.ch
```

### Middleware

`middleware` lists the middleware applied to all of the admin's routes. The `web` group is required: it provides the session, cookies and CSRF protection that the admin needs. Add your own to it:

```php
'middleware' => ['web', 'throttle:120,1'],
```

The admin also applies its own authentication to its API: a middleware does not need to check the login.

## Languages

### Interface Language

`locale` is the language of the admin's screens, messages and emails. When empty, the admin follows the application's language (`app.locale`). The package ships with `fr` and `en`; a line that is missing in a language is shown in English.

```dotenv
ADMINPHP_LOCALE=en
```

See [Admin Language](/docs/admin-language) to change a sentence or add a language.

### Content Languages

`locales` lists the languages in which `translatable()` fields are entered. The first is the default language: a translated, required field must be filled in at least in that language, and it is the fallback when a translation is missing.

```php
'locales' => ['en', 'fr', 'de'],
```

For a single-language site, keep only one: the generators then stop offering translations.

```php
'locales' => ['en'],
```

See [Translations](/docs/translations).

## Modules

`routes` is the path of the file that declares the admin's modules, created by `adminphp:install`:

```php
'routes' => base_path('routes/adminphp.php'),
```

```php
use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(ProjectModule::class);
```

`php artisan adminphp:make:module` adds each module it creates to this file. The file is read each time the application boots, including when routes are cached. See [Modules](/docs/modules).

## Authentication

### Guard

The admin's accounts live in their own table (`adminphp_users`) and sign in through a separate session guard, named by `guard`. A user signed in to your site is therefore not signed in to the admin, and vice versa.

```php
'guard' => 'adminphp',
```

AdminPHP adds this guard to the `auth` configuration itself, with the `adminphp_users` provider, unless your `config/auth.php` already defines a guard with that name.

### Passwords and Invitations

`passwords.reset_expire` is the validity period, in minutes, of a "Forgot password" link. `passwords.invitation_expire` is the validity of the link sent to an invited account so that it can choose its password.

```php
'passwords' => [
    'reset_expire' => 60,
    'invitation_expire' => 60 * 24 * 7,
],
```

Both links use the `adminphp_password_reset_tokens` table. See [Users and Roles](/docs/users).

### Two-Factor Authentication

`two_factor.required` says who must turn on two-factor authentication: nobody (`false`), administrators (`'admin'`), or everybody (`true`). Those who have not done so yet reach only the page to turn it on.

```dotenv
ADMINPHP_2FA_REQUIRED=admin
```

Run the migrations before requiring it. See [Two-Factor Authentication](/docs/two-factor).

### Restricting Access

To go further than "signed in with an admin account", give a function to the `auth()` method of the `AdminPhp` class, for example in the `boot()` method of your `AppServiceProvider`. It receives the request and returns `true` to let it through:

```php
use AdminPhp\AdminPhp;
use Illuminate\Http\Request;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->auth(fn (Request $request): bool => in_array($request->ip(), ['203.0.113.10', '203.0.113.11'], true));
}
```

The function is called on each request to the admin's API, once the account is signed in. If it returns `false`, the request is refused with a 403 error. The signed-in account is available in the function with `$adminPhp->user()`:

```php
$adminPhp->auth(fn (Request $request): bool => str_ends_with($adminPhp->user()?->email ?? '', '@atelier-lumen.ch'));
```

> [!NOTE]
> An account disabled from the admin is signed out on its next request, even before this function is called.

## Tables

`table_prefix` is placed before the name of all of AdminPHP's tables (`adminphp_users`, `adminphp_medias`, `adminphp_blocks`...), so that they do not collide with your application's tables.

```php
'table_prefix' => 'adminphp_',
```

> [!WARNING]
> The prefix is read by the migrations and by the models. Change it before running the migrations: afterward, the models would look for tables that do not exist.

## Media Library

### Disk and Directory

`media.disk` is the Laravel disk (`config/filesystems.php`) where the media library's files are stored, and `media.directory` is the directory inside that disk. An image's responsive copies go in `{directory}/variants/{image id}`.

```dotenv
ADMINPHP_MEDIA_DISK=s3
```

```php
'media' => [
    'disk' => env('ADMINPHP_MEDIA_DISK', 'public'),
    'directory' => 'adminphp',
    // ...
],
```

The disk must be public for images to display on the site. With the `public` disk, run `php artisan storage:link`.

### Accepted Files

`media.max_size` is the maximum size of a file, in kilobytes (10 MB by default). `media.mimes` lists the extensions of accepted images, and `media.document_mimes` those of documents, for `Files` fields.

```php
'max_size' => 20480,
'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'],
'document_mimes' => ['pdf', 'docx', 'xlsx'],
```

> [!WARNING]
> SVG is deliberately not accepted: an SVG file can contain scripts. Do not add it to the extensions.

Do not forget PHP's limits (`upload_max_filesize`, `post_max_size`): they must be at least equal to `max_size`.

### Responsive Copies

`media.sizes` gives the smaller copies made of each image, by name and width in pixels. They are used for the site's responsive images: `$media->url('md')`, `$media->srcset()` and the `<x-adminphp::image>` component.

```php
'sizes' => [
    'sm' => 480,
    'md' => 960,
    'lg' => 1600,
    'xl' => 2400,
],

'variant_format' => 'webp',
'variant_quality' => 80,
```

An image is never enlarged: sizes wider than the original are skipped. GIFs, which may be animated, keep only their original. `media.variant_format` is the format of the copies and `media.variant_quality` their quality, from 1 to 100.

After changing these settings, regenerate the copies of existing images:

```bash
php artisan adminphp:media:regenerate
```

See [Responsive Images](/docs/images).

### Image Driver

`media.driver` chooses the PHP extension that makes the copies: `gd` or `imagick`.

```dotenv
ADMINPHP_IMAGE_DRIVER=imagick
```

If an image cannot be read, the error is written to Laravel's log and the image keeps only its original.

### Queue

The copies are made by the `AdminPhp\Jobs\GenerateMediaVariantsJob` job, pushed onto the queue after the image is saved. `media.queue` is the queue connection used; when empty, it is the default connection (`QUEUE_CONNECTION`).

```dotenv
ADMINPHP_MEDIA_QUEUE=redis
```

With any connection other than `sync`, a worker must be running (`php artisan queue:work`). See [Deployment](/docs/deployment).

## Edit Locks

While one person edits an item, others see it read-only. The admin renews the lock every 30 seconds; `locks.ttl` is the delay, in seconds, after which a lock that has not been renewed (closed tab, lost connection) is released.

```php
'locks' => [
    'ttl' => 120,
],
```

See [Edit Locks](/docs/locks).

## Blocks

`blocks.views` is the directory in `resources/views` where `renderBlocks()` looks for each block's view, named after its type: `blocks.text` for a `text` block.

```php
'blocks' => [
    'views' => 'blocks',
],
```

With `'views' => 'site.blocks'`, the view of a `quote` block is `resources/views/site/blocks/quote.blade.php`. See [Blocks](/docs/blocks).

## AI Assistants

With `laravel/mcp` installed, `mcp` sets the servers that AI assistants connect to:

```php
'mcp' => [
    'enabled' => env('ADMINPHP_MCP', true),
    'path' => 'mcp',
    'middleware' => ['throttle:60,1'],
    'dev_server' => env('ADMINPHP_MCP_DEV', env('APP_ENV') === 'local'),
],
```

- `enabled` turns both servers on. With `ADMINPHP_MCP=false`, they no longer exist, and the "AI assistants" card disappears from "My account".
- `path` is the address of the content server, under the admin's: `/admin/mcp`.
- `middleware` applies to this server before the key is checked. By default, it accepts 60 requests per minute.
- `dev_server` turns on the development server, in the `local` environment only by default.

See [AI Assistants (MCP)](/docs/mcp).
