# Artisan Commands

- [Introduction](#introduction)
- [adminphp:install](#adminphpinstall)
- [adminphp:user](#adminphpuser)
- [adminphp:make:module](#adminphpmakemodule)
    - [Base Module](#base-module)
    - [Options](#options)
    - [What the Command Creates](#what-the-command-creates)
- [adminphp:make:block](#adminphpmakeblock)
- [adminphp:media:regenerate](#adminphpmediaregenerate)
- [adminphp:media:sync-usages](#adminphpmediasync-usages)
- [adminphp:token](#adminphptoken)

## Introduction

AdminPHP adds these commands to Artisan:

| Command | Purpose |
| --- | --- |
| `adminphp:install` | Publishes the configuration, the migrations, `routes/adminphp.php`, and the admin files, then runs the migrations |
| `adminphp:user` | Creates an admin account, or changes the password and role of an existing account |
| `adminphp:make:module` | Creates a module with its model and migration, declared in `routes/adminphp.php` |
| `adminphp:make:block` | Creates a block |
| `adminphp:media:regenerate` | Rebuilds the responsive copies of images |
| `adminphp:media:sync-usages` | Rebuilds the tracking of the files used by content |
| `adminphp:token` | Creates or revokes the access token of an AI client |

## adminphp:install

```bash
php artisan adminphp:install
```

The command publishes:

- the configuration, `config/adminphp.php`;
- the package migrations, each dated with the moment of publication;
- the `routes/adminphp.php` file, where modules are declared;
- the compiled admin files, in `public/vendor/adminphp`.

It then offers to run the migrations.

| Option | Effect |
| --- | --- |
| `--migrate` | Runs the migrations without asking |
| `--force` | Replaces the configuration that is already published |

You may safely run it again, notably after an [upgrade](/docs/upgrade): it publishes only the migrations that are missing, and keeps your configuration and your routes file.

```bash
php artisan adminphp:install --migrate
```

## adminphp:user

```bash
php artisan adminphp:user
php artisan adminphp:user camille@example.com --name="Camille Martin" --role=editor
```

| Argument or option | Effect |
| --- | --- |
| `email` | The address of the account to create, or whose password to change |
| `--name=` | The name displayed in the admin |
| `--password=` | The password, asked for if missing |
| `--role=` | `admin` (the default for a new account) or `editor` |

Anything missing is asked for. With the address of an existing account, the command changes its password, and its role if `--role` is given. See [Users and Roles](/docs/users).

## adminphp:make:module

```bash
php artisan adminphp:make:module Project
```

`name` is the name of the model, in the singular: `Project` creates `Project`, `ProjectModule`, and the `projects` table.

### Base Module

Without any option, the command offers a base module: publishable content, with an address. If you decline it, the command asks about each feature. With `--no-interaction`, it creates the base module.

### Options

| Option | Model trait | Effect |
| --- | --- | --- |
| `--publishable` | `HasPublication` | Live, offline, and scheduled content, with an address and a preview |
| `--revisions` | `HasRevisions` | Changes to published content wait in a draft (implies `--publishable`) |
| `--translatable` | `HasTranslations` | Content translated into the content languages |
| `--trashable` | `SoftDeletes` | A trash |
| `--sortable` | `HasPosition` | Manual ordering |
| `--nested` | `HasNesting` | Nested content (implies `--sortable`) |
| `--blocks` | `HasBlocks` | Content made of blocks |
| `--force` | | Replaces the existing model and module |

```bash
php artisan adminphp:make:module Project --revisions --translatable --trashable --blocks
php artisan adminphp:make:module MenuLink --nested --translatable
```

### What the Command Creates

- `app/Models/Project.php`, with the chosen traits;
- a `create_projects_table` migration, with the columns they require;
- `app/AdminPhp/Modules/ProjectModule.php`, with a first form;
- the module declaration in `routes/adminphp.php`.

A migration that already exists for the same table is not created again. Then run `php artisan migrate`. See [Your First Module](/docs/first-module).

## adminphp:make:block

```bash
php artisan adminphp:make:block Gallery
```

Creates `app/AdminPhp/Blocks/GalleryBlock.php`, with a first text field. `--force` replaces an existing block. Then add the block to the `allow()` of a `Blocks` field, and create its view. See [Blocks](/docs/blocks).

## adminphp:media:regenerate

```bash
php artisan adminphp:media:regenerate
php artisan adminphp:media:regenerate 01JE5Q… 01JE5R…
```

Rebuilds the responsive copies of all the images in the media library, or of those whose IDs are given, with a progress bar. The work is done by the command itself, without going through the queue. Run it after changing `adminphp.media.sizes`, the format, or the quality. See [Responsive Images](/docs/images).

## adminphp:media:sync-usages

```bash
php artisan adminphp:media:sync-usages
```

Rebuilds the list of content that uses each media library file, for example after importing content directly into the database. This list is what prevents the deletion of a file that is in use. See [Media Library](/docs/media-library).

## adminphp:token

```bash
php artisan adminphp:token editor@example.com --name="Claude"
php artisan adminphp:token editor@example.com --revoke --name="Claude"
```

Creates an access token for an AI client, which then reads and writes the content of the admin through its MCP server, as the given user. The token is printed once, with the address of the server. With `--revoke`, deletes the tokens of the user, or only the one named by `--name`. Requires laravel/mcp. See [AI Agents and MCP](/docs/ai).

