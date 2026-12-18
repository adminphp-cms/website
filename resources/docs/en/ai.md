# AI Agents and MCP

- [Introduction](#introduction)
- [Installation](#installation)
- [Connecting an AI Client](#connecting-an-ai-client)
    - [Creating an Access Token](#creating-an-access-token)
    - [Configuring the Client](#configuring-the-client)
    - [Revoking a Token](#revoking-a-token)
- [What an AI Client Can Do](#what-an-ai-client-can-do)
    - [Reading Content](#reading-content)
    - [Writing Content](#writing-content)
    - [Rich Text in Markdown](#rich-text-in-markdown)
    - [Images From the Web](#images-from-the-web)
- [Safeguards](#safeguards)
- [Building the Admin With an AI Agent](#building-the-admin-with-an-ai-agent)
    - [The Development Server](#the-development-server)
    - [Laravel Boost](#laravel-boost)
- [Configuration](#configuration)

## Introduction

AdminPHP speaks the [Model Context Protocol](https://modelcontextprotocol.io) (MCP), the standard way for AI assistants to use the tools of an application. It ships two MCP servers:

- **The content server**, served by your site at `/admin/mcp`. AI clients such as Claude, ChatGPT, or Cursor read and write the content of the admin through it, as an admin user: "write a review of this restaurant as a draft", "translate the last three articles into English", "which pages use this image?".
- **The development server**, started on your machine by Artisan. Your coding agent uses it to build the admin itself: list the modules, learn the field types, and run the generators.

Both are built on [laravel/mcp](https://github.com/laravel/mcp), an optional dependency: without it, AdminPHP serves no MCP server.

## Installation

Require laravel/mcp in your application:

```bash
composer require laravel/mcp
```

Then publish and run the migration of the access tokens, as for any [upgrade](/docs/upgrade):

```bash
php artisan adminphp:install --migrate
```

The content server is now served at `/admin/mcp`, under the address of your admin.

## Connecting an AI Client

### Creating an Access Token

An AI client authenticates with an access token, which belongs to an admin user: it acts as that user, with the same role. Create one with the `adminphp:token` command, giving the email address of the user and a name for the token:

```bash
php artisan adminphp:token editor@example.com --name="Claude"
```

The command prints the token once, with the address of the server. Copy it then: only a fingerprint of the token is stored, so it cannot be shown again. A user may have several tokens, one per client.

### Configuring the Client

The server speaks MCP over HTTP: give your client its address and the token in an `Authorization` header. With [Claude Code](https://docs.claude.com/en/docs/claude-code/mcp):

```bash
claude mcp add --transport http adminphp https://example.com/admin/mcp \
    --header "Authorization: Bearer adminphp_…"
```

Clients configured with a JSON file, such as Cursor, take the same two values:

```json
{
    "mcpServers": {
        "adminphp": {
            "url": "https://example.com/admin/mcp",
            "headers": {
                "Authorization": "Bearer adminphp_…"
            }
        }
    }
}
```

The client then finds the tools of the server on its own, with their description and the instructions of the server: there is nothing to explain to it.

### Revoking a Token

Revoke the tokens of a user with the `--revoke` option, all of them or only the one named:

```bash
php artisan adminphp:token editor@example.com --revoke --name="Claude"
php artisan adminphp:token editor@example.com --revoke
```

A token also stops working as soon as its user is [deactivated](/docs/users).

## What an AI Client Can Do

### Reading Content

| Tool | Purpose |
| --- | --- |
| `list-modules` | The modules, their number of items and the locales of the content |
| `describe-module` | The fields of a module, with their type, options, and whether they are required or translatable |
| `list-items` | The items of a module, with search, filters, views, sorting, and pages |
| `get-item` | An item as edited in the admin, its pending draft included |
| `search-media` | The images and documents of the media library |
| `get-media` | A file of the library, with the content that uses it |
| `get-settings` | The [settings](/docs/settings) of the site, for administrators |

### Writing Content

| Tool | Purpose |
| --- | --- |
| `create-item` | Creates an item, as a draft in a publishable module |
| `update-item` | Changes fields of an item: a published item keeps what the site shows, and the changes wait in its draft |
| `publish-item` | Publishes an item with its draft, now or within a publication window |
| `unpublish-item` | Takes an item off the site |
| `trash-item` | Moves an item to the trash, from where it can be restored |
| `upload-media` | Adds an image or a document found at a public URL to the media library |
| `update-settings` | Changes the settings of the site, for administrators |

The values follow the fields of the module, as the admin form sends them: one value per locale for a translatable field, media IDs for images and files, a list of rows for a repeater, and a list of blocks for a blocks field. Fields left out are not changed.

### Rich Text in Markdown

An AI client writes [rich text](/docs/rich-text) in Markdown, the way it writes everywhere else. AdminPHP turns it into the document the editor stores, within the toolbar of the field: a heading becomes a paragraph when the field offers no headings, and a format the toolbar lacks keeps only its text. This works at any depth, in repeaters and in the fields of blocks.

### Images From the Web

`upload-media` adds a file found at a public URL to the [media library](/docs/media-library), with the same checks as an upload: accepted types and maximum size. The server only fetches public `http` and `https` addresses: an address of your own network (`127.0.0.1`, `10.0.0.0/8`, cloud metadata…) is refused, even when reached through a redirect.

## Safeguards

An AI client goes through the same rules as an editor in the admin:

- **Drafts first.** New items are drafts, and the changes to a published item wait in its [draft](/docs/drafts-and-revisions): nothing reaches the site until `publish-item`, which the instructions of the server reserve for when the user asks for it.
- **Edit locks.** An item that someone is editing in the admin cannot be changed: the client is told who holds the [lock](/docs/locks).
- **Validation.** The rules of the form apply, and the client receives the same error messages as an editor.
- **Roles.** The client has the role of the token's user: an editor cannot reach the settings.
- **Activity.** Drafts and publications made through MCP appear in the activity of the [dashboard](/docs/dashboard) under the name of the user, followed by "via" and the name of the token.
- **Rate limit.** The server accepts 60 requests per minute by default.

## Building the Admin With an AI Agent

### The Development Server

The development server gives your coding agent (Claude Code, Cursor…) the structure of the admin and its generators. Register it in your agent; it starts with Artisan:

```bash
claude mcp add adminphp -- php artisan mcp:start adminphp
```

| Tool | Purpose |
| --- | --- |
| `list-modules` | The modules with their class, model, table, files, features, and fields, the blocks, and the settings class |
| `describe-module` | The complete form of a module |
| `list-field-types` | Each field type: its class, the column it needs in the migration, the cast of the model, its options, and an example |
| `make-module` | Runs [`adminphp:make:module`](/docs/artisan-commands#adminphpmakemodule) with the chosen features |
| `make-block` | Runs [`adminphp:make:block`](/docs/artisan-commands#adminphpmakeblock) |

It also offers the `create-module` prompt: describe what the module should hold, and the agent follows the steps from the generator to the page of the site, as in [Your First Module](/docs/first-module).

The development server only runs in the `local` environment. A module made by `make-module` shows up in `list-modules` once the server restarts.

### Laravel Boost

AdminPHP ships guidelines and an `adminphp-development` skill for [Laravel Boost](https://github.com/laravel/boost). They teach your agent how to declare modules, fields, and blocks, and how to show their content on the site. Boost installs them with the others:

```bash
php artisan boost:install
```

## Configuration

The MCP servers are configured in the `mcp` section of `config/adminphp.php`:

```php
'mcp' => [
    'enabled' => env('ADMINPHP_MCP', true),
    'path' => 'mcp',
    'middleware' => ['throttle:60,1'],
    'dev_server' => env('ADMINPHP_MCP_DEV', env('APP_ENV') === 'local'),
],
```

| Key | Purpose |
| --- | --- |
| `enabled` | Serves the content server; `ADMINPHP_MCP=false` turns it off |
| `path` | Its address, under the path of the admin: `/admin/mcp` by default |
| `middleware` | Middleware of its route, before the token check |
| `dev_server` | Registers the development server; `ADMINPHP_MCP_DEV` forces it on or off |
