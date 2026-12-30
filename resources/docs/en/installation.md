# Installation

- [Introduction](#introduction)
- [Requirements](#requirements)
- [New Site: The Starter](#new-site-the-starter)
- [Existing Application](#existing-application)
    - [Installing the Package](#installing-the-package)
    - [Running the Installer](#running-the-installer)
    - [Creating the First Account](#creating-the-first-account)
    - [Making Images Public](#making-images-public)
- [First Login](#first-login)
- [The Image Queue](#the-image-queue)
- [The Admin Language](#the-admin-language)
- [What's Next](#whats-next)

## Introduction

AdminPHP is added to a Laravel application like any other package. The admin is a Vue application shipped already compiled: there is nothing to build on your side, no Node and no Vite. Your content stays in Eloquent models, which your site displays with its own controllers and Blade views.

There are two paths: start from the starter for a new site, or add the package to an existing application.

## Requirements

- PHP 8.3 or higher, with the `gd` (or `imagick`) and `exif` extensions
- Laravel 12 or 13
- SQLite, MySQL 8, or PostgreSQL

The `gd` or `imagick` extension creates the responsive copies of images; `exif` reads their orientation. The choice between the two is made in the [configuration](/docs/configuration) (`ADMINPHP_IMAGE_DRIVER`).

## New Site: The Starter

To start a site, the [starter](https://github.com/adminphp-cms/starter) comes with AdminPHP already in place: articles, pages, menu, blocks, settings, and a demo.

```bash
git clone https://github.com/adminphp-cms/starter.git my-site
```

Next, follow the starter's `README` to install its dependencies and set up its database.

## Existing Application

### Installing the Package

Add the package with Composer:

```bash
composer require adminphp-cms/core
```

Its service provider is discovered automatically by Laravel.

### Running the Installer

```bash
php artisan adminphp:install
```

The installer:

1. publishes the configuration to `config/adminphp.php`;
2. copies the package migrations into `database/migrations`, dated today;
3. creates the `routes/adminphp.php` file, where your modules will be declared;
4. publishes the admin files to `public/vendor/adminphp`;
5. offers to run the migrations (the default answer is yes).

To run the migrations without being asked, add `--migrate`:

```bash
php artisan adminphp:install --migrate
```

The migrations create the AdminPHP tables, all prefixed with `adminphp_` so they never collide with yours: `adminphp_users`, `adminphp_medias`, `adminphp_blocks`, `adminphp_revisions`... The admin accounts live in `adminphp_users`, separate from the users of your site.

The command is safe to run again: it keeps your configuration and your routes file, and only copies the migrations that are missing. This is how you [upgrade](/docs/upgrade) AdminPHP.

### Creating the First Account

Create the first administrator account:

```bash
php artisan adminphp:user
```

The command asks for the email, the name, and the password (8 characters minimum, except in the `local` environment). They may also be given directly:

```bash
php artisan adminphp:user camille@atelier-lumen.ch --name="Camille Martin"
```

An account created by this command is an `admin`: it also manages the other accounts and the site settings. Later accounts are invited from the admin, by email (see [Users and Roles](/docs/users)). All the options are listed in [Artisan Commands](/docs/artisan-commands).

### Making Images Public

By default, the files of the media library are stored on Laravel's `public` disk, in `storage/app/public/adminphp`. Create the link that makes them accessible from the web:

```bash
php artisan storage:link
```

Without this link, images upload fine in the admin, but are displayed neither in the admin nor on the site.

## First Login

The admin is available at `/admin` on your site, for example `https://atelier-lumen.test/admin`. Log in with the email and password of the account you created: the "Stay logged in" checkbox keeps the session open. The "Forgot your password?" link sends a reset email, which requires email sending to be configured in Laravel.

The admin address is changed with `ADMINPHP_PATH`:

```dotenv
ADMINPHP_PATH=gestion
```

As long as no module is declared, the "Content" section of the menu is empty. You will add your first content in [Your First Module](/docs/first-module).

## The Image Queue

For each uploaded image, AdminPHP creates smaller copies in WebP format, for the responsive images of the site. This work is handed to a Laravel queue job, dispatched after the image is saved.

With `QUEUE_CONNECTION=sync`, the copies are created during the upload, and there is nothing else to run. With another connection (`database`, the default of a new Laravel application, or `redis`), a worker must be running:

```bash
php artisan queue:work
```

> [!NOTE]
> Until the copies exist, the site displays the original image: nothing breaks, the pages are only heavier. `php artisan adminphp:media:regenerate` recreates the copies of all images.

To use a connection other than the default one, set `ADMINPHP_MEDIA_QUEUE` (see [Configuration](/docs/configuration)).

## The Admin Language

The admin speaks French and English. It follows the application's language (`APP_LOCALE`), or the one in `ADMINPHP_LOCALE`:

```dotenv
ADMINPHP_LOCALE=fr
```

This is the language of the interface. The languages of your content are set separately, in the `locales` key of the configuration. See [Admin Language](/docs/admin-language).

## What's Next

- [Configuration](/docs/configuration): all the options of `config/adminphp.php`.
- [Directory Structure](/docs/structure): where your modules, blocks, and views live.
- [Your First Module](/docs/first-module): a piece of content from end to end, from the admin to the site.
