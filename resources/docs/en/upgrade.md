# Upgrade Guide

- [Introduction](#introduction)
- [Versioning Policy](#versioning-policy)
    - [Before 1.0](#before-10)
    - [Release Notes](#release-notes)
- [Upgrading AdminPHP](#upgrading-adminphp)
    - [Updating the Package](#updating-the-package)
    - [Publishing and Running New Migrations](#publishing-and-running-new-migrations)
    - [What the Command Publishes and What It Keeps](#what-the-command-publishes-and-what-it-keeps)
- [The Admin Files](#the-admin-files)
- [Migrations](#migrations)
- [Configuration](#configuration)
- [Translations](#translations)
- [After the Update](#after-the-update)
- [Upgrading to 0.4 from 0.3](#upgrading-to-04-from-03)
- [Upgrading to 0.3 from 0.2](#upgrading-to-03-from-02)

## Introduction

Upgrading AdminPHP takes two commands: `composer update` for the package code, then `php artisan adminphp:install --migrate` to publish what the new version brings (new migrations, admin files) and run the migrations. This page explains the versioning policy, what each step does, and the few files you should watch yourself.

## Versioning Policy

AdminPHP follows [semantic versioning](https://semver.org/): a `MAJOR.MINOR.PATCH` number. A patch release (0.4.1 → 0.4.2) only fixes bugs, a minor release adds features, and a major release may change the API.

### Before 1.0

Until 1.0, a minor release (0.3 → 0.4) may change the API. Require `^0.4` in your `composer.json`: you receive the fixes and additions of 0.4, and never 0.5 unless you choose it.

```json
{
    "require": {
        "adminphp-cms/core": "^0.4"
    }
}
```

To move to the next minor version, change the constraint (`^0.5`) after reading its release notes.

### Release Notes

Each [published release](https://github.com/adminphp-cms/core/releases) explains what changes and how to upgrade: new migrations, new configuration keys, API changes. Read them before changing minor versions.

## Upgrading AdminPHP

### Updating the Package

Update the package alone, without touching the other dependencies:

```bash
composer update adminphp-cms/core
```

### Publishing and Running New Migrations

Next, run the installer again with the `--migrate` option:

```bash
php artisan adminphp:install --migrate
```

The command is designed to be run again: it publishes only the migrations your application is missing, republishes the admin files, then runs `php artisan migrate` without asking any question.

> [!NOTE]
> In the `production` environment, `php artisan migrate` asks for a confirmation itself, which `--migrate` does not bypass. Upgrade locally, commit the new migrations, and let your deployment run `php artisan migrate --force` (see [Deployment](/docs/deployment)).

### What the Command Publishes and What It Keeps

| Item | On upgrade |
| --- | --- |
| `config/adminphp.php` | Kept as is. Replaced only with `--force` |
| Package migrations | Only the new ones are copied to `database/migrations`, dated today. Those already published are reported as `ALREADY PUBLISHED` and skipped |
| `routes/adminphp.php` | Kept as is. Created only if it does not exist |
| Admin files (`public/vendor/adminphp`) | Always republished and replaced |
| Translations (`lang/vendor/adminphp`) | Never touched by the command |

> [!WARNING]
> `--force` replaces your `config/adminphp.php` with the package's: your settings are lost. Do not use it for a simple upgrade.

## The Admin Files

The admin is a Vue application shipped compiled in the package. Its files are copied to `public/vendor/adminphp`, and those of an older version do not match the PHP code of a newer one. `adminphp:install` republishes them every time it runs.

They are also published with the `laravel-assets` tag, which the `composer.json` of a Laravel application republishes after every `composer update` (the `post-update-cmd` script). If you use neither, republish them yourself:

```bash
php artisan vendor:publish --tag=adminphp-assets --force
```

> [!NOTE]
> If the files are missing, the admin throws an error that gives this same command: "AdminPhp assets are not published".

## Migrations

AdminPHP's migrations are not loaded from the package: they are copied to your application's `database/migrations`, with today's date in front of their name. The tables are published first, then the changes that later versions make to them.

To know whether a migration is already published, the command looks for a file that ends with its name (`*_create_adminphp_medias_table.php`). A migration from a new version, such as `add_focal_point_to_adminphp_medias_table.php`, which adds the focal point to an existing media library, is therefore the only one copied.

> [!WARNING]
> Do not publish the migrations with `vendor:publish`: the `adminphp-migrations` tag no longer exists. Always go through `php artisan adminphp:install`, which does not copy migrations that are already present under new dates.

The published migrations are part of your application: commit them with your code, so that production runs them along with yours.

## Configuration

Your `config/adminphp.php` is never replaced. A key added by a new version takes its default value, because the package's configuration is merged with yours. The release notes point out new keys: copy them into your file if you want to change them. The complete list is in [Configuration](/docs/configuration).

## Translations

If you have not published the translations, there is nothing to do: the admin reads those of the package.

If you published them to change a sentence (`php artisan vendor:publish --tag=adminphp-lang`), your files in `lang/vendor/adminphp` only override the lines they contain: lines added by a new version come from the package. After an upgrade, just check that the lines you changed still exist under the same key, by comparing your files with those in the package's `lang` folder.

For a language the package does not provide, the new lines are missing from your files: add them, otherwise the admin shows them in English. Running the publication again only adds the files that do not exist yet in your project; with `--force`, it would overwrite your translations.

```bash
# Adds the missing files, keeps yours
php artisan vendor:publish --tag=adminphp-lang
```

See [Admin Language](/docs/admin-language).

## After the Update

Depending on what the version changes, its release notes may ask you to run one of these commands:

```bash
# The sizes of image copies have changed (adminphp.media.sizes)
php artisan adminphp:media:regenerate

# The tracking of used files is new or has changed
php artisan adminphp:media:sync-usages
```

If you cache routes or configuration, rebuild the caches after the update. See [Artisan Commands](/docs/artisan-commands) and [Deployment](/docs/deployment).

## Upgrading to 0.4 from 0.3

```bash
composer require adminphp-cms/core:^0.4
php artisan adminphp:install --migrate
```

- **Migration**: four new columns in the users table, for [two-factor authentication](/docs/two-factor). Until it has run, everybody logs in with their password only.
- **Login messages**: they now come from the package's translations. If you changed `auth.failed` or `auth.throttle` for the admin, move your texts to `session` in `lang/vendor/adminphp/{locale}/messages.php`.
- **`related()`** reads `relatedItems` when it is already loaded. Reload it if your code changes the links in between (see [Related Content](/docs/relations)).
- **`adminphp:make:block --force`** now also overwrites the view of the block.

## Upgrading to 0.3 from 0.2

```bash
composer require adminphp-cms/core:^0.3
php artisan adminphp:install --migrate
```

- **Migrations**: the table of the access keys, and a column on the revisions.
- **Phone photos**: upright photos uploaded with GD could be turned the wrong way. `php artisan adminphp:media:regenerate` repairs them.
- **Your own blocks**: `Block` gains `viewData()`, `view()`, and `$view`. Rename yours if a block already uses one of these names for something else.
- **`Blocks` fields without `allow()`** offered nothing, and now offer the [default blocks](/docs/blocks#the-default-blocks).
