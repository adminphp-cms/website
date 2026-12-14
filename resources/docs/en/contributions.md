# Contribution Guide

- [Introduction](#introduction)
- [The Repositories](#the-repositories)
- [The Core Package](#the-core-package)
    - [Installing the Project](#installing-the-project)
    - [Running the Tests](#running-the-tests)
    - [Testing on MySQL and PostgreSQL](#testing-on-mysql-and-postgresql)
    - [Writing Tests](#writing-tests)
    - [Code Style](#code-style)
- [The Vue Admin](#the-vue-admin)
    - [Rebuilding the Compiled Files](#rebuilding-the-compiled-files)
    - [Trying the Admin Locally](#trying-the-admin-locally)
    - [Translations](#translations)
- [The Documentation and the Website](#the-documentation-and-the-website)
- [Branches and Pull Requests](#branches-and-pull-requests)
    - [Continuous Integration](#continuous-integration)

## Introduction

Thank you for wanting to improve AdminPHP! Fixes, new features, translations, or documentation: every contribution goes through a pull request on GitHub. This page explains where each part of the project lives, how to run the tests, and what a pull request must contain to be accepted.

## The Repositories

The project is split into three repositories of the [adminphp-cms](https://github.com/adminphp-cms) organization:

| Repository | Contents |
| --- | --- |
| [adminphp-cms/core](https://github.com/adminphp-cms/core) | The `adminphp-cms/core` Composer package: the PHP code, the Vue admin, the migrations, the translations, and the generators |
| [adminphp-cms/website](https://github.com/adminphp-cms/website) | The project website and this documentation, itself edited with AdminPHP |
| [adminphp-cms/starter](https://github.com/adminphp-cms/starter) | The starting application for a new site, with AdminPHP already in place |

A bug or a feature in the admin belongs in `core`. A mistake in the documentation belongs in `website`.

## The Core Package

### Installing the Project

Clone the repository and install its PHP dependencies:

```bash
git clone git@github.com:adminphp-cms/core.git adminphp
cd adminphp
composer install
```

The package requires PHP 8.3 or higher, with the `gd`, `exif`, and `fileinfo` extensions. It is tested with Laravel 12 and 13, thanks to [Orchestra Testbench](https://packages.tools/testbench).

### Running the Tests

The tests use [Pest](https://pestphp.com):

```bash
vendor/bin/pest
```

Or, with the Composer script:

```bash
composer test
```

By default, they run on in-memory SQLite: there is nothing to configure. To run a single file or a single test:

```bash
vendor/bin/pest tests/Feature/PublicationTest.php
vendor/bin/pest --filter="publishes an item"
```

The tests are organized by subject:

| Directory | Contents |
| --- | --- |
| `tests/Feature` | The admin API, the fields, publishing, the media library... |
| `tests/Console` | The Artisan commands and the generators |
| `tests/Routing` | The declaration of modules in `routes/adminphp.php` |
| `tests/Fixtures` | The sample modules, models, blocks, and settings used by the tests |
| `tests/database/migrations` | The tables of the sample models |

### Testing on MySQL and PostgreSQL

AdminPHP works on SQLite, MySQL 8, and PostgreSQL. A query or a migration that touches the database must pass on all three. To run the tests on MySQL or PostgreSQL, create an empty database and provide its connection through environment variables:

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=adminphp \
DB_USERNAME=root DB_PASSWORD=secret vendor/bin/pest
```

```bash
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5432 DB_DATABASE=adminphp \
DB_USERNAME=postgres DB_PASSWORD=secret vendor/bin/pest
```

> [!NOTE]
> JSON columns do not keep the order of their keys on MySQL, and PostgreSQL is strict about types and the order of foreign keys. These are the two most common reasons for a test that passes on SQLite and fails elsewhere.

### Writing Tests

Every fix or feature comes with its Pest tests. The tests in `tests/Feature` call the admin API as the Vue application would, with an administrator logged in through `actingAsAdmin()` (defined in `tests/Pest.php`):

```php
use AdminPhp\Tests\Fixtures\Article;

it('publishes an article', function () {
    actingAsAdmin();

    $article = Article::query()->forceCreate(['title' => ['en' => 'A Stone Barn']]);

    $this->postJson("/admin/api/modules/article/items/{$article->id}/publish")->assertOk();

    expect($article->fresh()->isPublished())->toBeTrue();
});
```

The `ArticleModule` module in `tests/Fixtures` is registered for every test. It uses almost every field: use it before adding a new sample module.

### Code Style

The PHP code follows the [Laravel Pint](https://laravel.com/docs/pint) style. Format it before proposing your changes:

```bash
composer format
```

Continuous integration checks the style with `vendor/bin/pint --test`.

## The Vue Admin

The admin is a Vue 3 application written in TypeScript, in `resources/js`. It is shipped compiled: applications that install AdminPHP have nothing to build. The compiled files are therefore versioned in the repository's `public` directory, which applications publish to `public/vendor/adminphp`.

### Rebuilding the Compiled Files

After changing `resources/js`, install the dependencies and rebuild the admin:

```bash
npm install
npm run build
```

`npm run build` first checks the types (`vue-tsc`), then compiles with Vite into `public`. To check the types only:

```bash
npm run typecheck
```

During development, `npm run dev` recompiles the admin on every change.

> [!WARNING]
> Commit the rebuilt `public` directory along with your changes to `resources/js`. Continuous integration runs `npm run build` again and fails if the result differs from the committed files.

### Trying the Admin Locally

The repository contains a small Testbench application (the `workbench` directory) that registers the `ArticleModule` sample module. This script creates its SQLite database, runs the migrations, and starts a server:

```bash
composer serve
```

The admin opens at `/admin`. Create an account there with the package command, run through Testbench:

```bash
vendor/bin/testbench adminphp:user
```

### Translations

The admin texts are in `lang/en` and `lang/fr`. A new line is added in both languages, under the same key. The lines read by the Vue application are in the files listed by `SpaController::INTERFACE_GROUPS` (`common`, `listing`, `form`...); the generators' questions are in `console.php`, and the emails are in `notifications.php`.

## The Documentation and the Website

The documentation lives in the `website` repository, one Markdown file per page in `resources/docs`. The menu, with the title of each page, is in `config/docs.php`. Each page has a link to edit it directly on GitHub.

To run the website locally, clone `core` next to it, in a directory named `adminphp`: the website uses it through a symbolic link, and your changes to the package show up right away.

```bash
git clone git@github.com:adminphp-cms/core.git adminphp
git clone git@github.com:adminphp-cms/website.git adminphp-website
cd adminphp-website
composer run setup
php artisan storage:link
php artisan db:seed
```

## Branches and Pull Requests

1. Fork the repository and create a branch from `main`, named after the change: `fix/slug-accents`, `feature/date-range-filter`.
2. Make one change per pull request: a fix, or a feature with its tests and its documentation.
3. Before opening the pull request, run the tests (`vendor/bin/pest`), the formatting (`composer format`), and, if you touched the admin, `npm run build`.
4. Describe what the change fixes or brings, and how to verify it. For a change visible in the admin, a screenshot helps the review.

A new feature that changes the public API (a field method, a configuration key, a command) is best discussed first in an issue.

### Continuous Integration

Every pull request runs three checks on GitHub Actions:

| Check | What it runs |
| --- | --- |
| Tests | `vendor/bin/pest --compact` with PHP 8.3, 8.4, and 8.5, Laravel 12 and 13, on SQLite; then PHP 8.5 and Laravel 13 on MySQL 8.4 and PostgreSQL 16 |
| Code style | `vendor/bin/pint --test` |
| Admin front | `npm run build`, then a check that `public` matches the committed files |

A pull request is merged once the three checks are green and the review is done.
