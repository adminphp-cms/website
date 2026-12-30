# AI Assistants (MCP)

- [Introduction](#introduction)
- [Installation](#installation)
- [Giving an Assistant Access](#giving-an-assistant-access)
    - [Creating a Key](#creating-a-key)
    - [Read Only or Writing](#read-only-or-writing)
    - [Expiration and Revocation](#expiration-and-revocation)
    - [From the Command Line](#from-the-command-line)
- [Connecting an Assistant](#connecting-an-assistant)
    - [Claude](#claude)
    - [OpenAI](#openai)
    - [Google](#google)
    - [Mistral](#mistral)
    - [Cursor](#cursor)
    - [Another Client](#another-client)
- [What an Assistant Can Do](#what-an-assistant-can-do)
    - [Reading](#reading)
    - [Writing](#writing)
    - [Rich Text in Markdown](#rich-text-in-markdown)
    - [Images From the Web](#images-from-the-web)
    - [What Protects Your Site](#what-protects-your-site)
    - [What It Cannot Do](#what-it-cannot-do)
- [The Development Server](#the-development-server)
    - [Connecting Your Code Assistant](#connecting-your-code-assistant)
    - [Its Tools](#its-tools)
    - [Creating a Module](#creating-a-module)
    - [Laravel Boost](#laravel-boost)
- [Configuration](#configuration)

## Introduction

[MCP](https://modelcontextprotocol.io) is the protocol through which AI assistants use outside tools. AdminPHP provides two MCP servers, for two different uses:

| | Content server | Development server |
| --- | --- | --- |
| For | The people who write the site | The developer who builds it |
| Used to | Read, write, and publish content | Create modules and blocks in the code |
| Where | On the site, at `/admin/mcp` | On your machine, in the project folder |
| Access | A key created under "My account" | No key |
| In production | Yes | No, only with `APP_ENV=local` |

> [!NOTE]
> Version 0.2.0 does not include the MCP servers: they come with the release that follows it.

## Installation

Both servers rely on [`laravel/mcp`](https://laravel.com/docs/mcp), which AdminPHP does not install by itself:

```bash
composer require laravel/mcp
```

On an existing site, also publish and run the new migrations:

```bash
php artisan adminphp:install --migrate
```

The servers are then in place, with nothing to declare. Without `laravel/mcp`, the admin works as usual and does not mention assistants.

## Giving an Assistant Access

An assistant acts on behalf of an admin user, with an access key that belongs to them. It has the same rights as they do: only an administrator's key reaches the [settings](/docs/settings).

### Creating a Key

Each user creates their keys on the "My account" page, in the "AI assistants" card:

1. choose the assistant: Claude, OpenAI, Google, or Mistral;
2. name the key, for example after the device that will use it;
3. choose how long it is valid: 30, 90, or 365 days;
4. check "Allow writing" if the assistant must change content;
5. click "Create a key".

If you use [two-factor authentication](/docs/two-factor#access-keys-of-ai-assistants), a code is asked too: the key opens your account without one.

The admin then shows the setting to copy for the chosen assistant, with the key in it.

> [!WARNING]
> The key is shown only once, and it opens access to your account. Do not share it or commit it. If it is lost or exposed, revoke it and create another one.

### Read Only or Writing

A key is read only by default: the assistant does not see the writing tools, and the server refuses a direct call to one of them. To let an assistant write, create a new key with "Allow writing" checked: the rights of an existing key do not change.

### Expiration and Revocation

Every key expires. The card lists yours with their rights, expiration date, and last use. "Revoke" deletes a key: the assistant using it loses access at once. The keys of a [deactivated](/docs/users#deactivating-a-user) user are refused too, as are those of a user who has not turned on [two-factor authentication](/docs/two-factor#access-keys-of-ai-assistants) when the site requires it.

### From the Command Line

`adminphp:token` creates a key for a user, given their email:

```bash
php artisan adminphp:token camille@atelier-lumen.ch --name="Claude Code" --days=30 --write
```

Without `--write`, the key is read only. See [Artisan Commands](/docs/artisan-commands#adminphptoken) for the other options.

## Connecting an Assistant

The examples below use the address `https://atelier-lumen.ch/admin/mcp`; replace `YOUR_KEY` with the key. The "AI assistants" card gives the same settings already filled in.

> [!NOTE]
> An online assistant (claude.ai, Le Chat) calls your site from the internet: the site must be public and served over HTTPS. A program installed on your machine also reaches a local site.

### Claude

For Claude Code, run this command in a terminal:

```bash
claude mcp add --transport http atelier-lumen https://atelier-lumen.ch/admin/mcp --header "Authorization: Bearer YOUR_KEY"
```

On claude.ai and in the Claude app, add a custom connector in the settings with the server address, choose to sign in with an API key, then paste the key only.

### OpenAI

Codex and the ChatGPT desktop app share the `~/.codex/config.toml` file. Add these lines to it, then restart the program:

```toml
[mcp_servers.atelier-lumen]
url = "https://atelier-lumen.ch/admin/mcp"
http_headers = { Authorization = "Bearer YOUR_KEY" }
```

ChatGPT online does not accept a key: it asks for an OAuth connection, which AdminPHP does not offer.

### Google

For Antigravity, as an app or on the command line:

```bash
agy mcp add --type http -H "Authorization: Bearer YOUR_KEY" atelier-lumen https://atelier-lumen.ch/admin/mcp
```

With Gemini CLI, replace `agy mcp add --type http` with `gemini mcp add --transport http`.

### Mistral

For Mistral Vibe, add these lines at the end of its `config.toml` file, then restart the program:

```toml
[[mcp_servers]]
name = "atelier-lumen"
transport = "streamable-http"
url = "https://atelier-lumen.ch/admin/mcp"

[mcp_servers.auth]
type = "static"
headers = { Authorization = "Bearer YOUR_KEY" }
```

In Le Chat, an administrator of the workspace adds a custom MCP connector with the server address, then pastes the key only as the Bearer token.

### Cursor

Cursor, like other clients configured with a JSON file, takes the address and the header:

```json
{
    "mcpServers": {
        "atelier-lumen": {
            "url": "https://atelier-lumen.ch/admin/mcp",
            "headers": {
                "Authorization": "Bearer YOUR_KEY"
            }
        }
    }
}
```

### Another Client

Any MCP client that supports the HTTP transport and custom headers works: give it the server address and the `Authorization: Bearer YOUR_KEY` header.

## What an Assistant Can Do

You talk to it in your own words; it chooses the tools. For example:

- "Which articles have no English version? Translate them and leave them as drafts."
- "Write an article from these notes and schedule it for Monday at 8 a.m."
- "Reread the published pages and suggest corrections."

### Reading

| Tool | Purpose |
| --- | --- |
| `list-modules` | The modules and what they support |
| `describe-module` | The fields, columns, and filters of a module |
| `list-items` | The items of a module, searched, filtered, and sorted, including the trash |
| `get-item` | An item as edited in the admin, in every language, with its pending draft |
| `search-media`, `get-media` | The files of the media library and the content using them |
| `get-settings` | The site settings, for administrators |

### Writing

With a key that allows writing:

| Tool | Purpose |
| --- | --- |
| `create-item` | Creates an item, blocks and translations included |
| `update-item` | Changes fields of an item |
| `publish-item`, `unpublish-item` | Puts an item online, now or on a given date, or takes it offline |
| `trash-item` | Moves an item to the trash |
| `upload-media` | Adds an image or a document from a public web address |
| `update-settings` | Changes the site settings, for administrators |

The values follow the fields of the module, and the fields left out do not change.

### Rich Text in Markdown

An assistant writes [rich text](/docs/rich-text) in Markdown. AdminPHP turns it into the document the editor stores, within the toolbar of the field: a heading becomes a paragraph when the field offers no headings, and a format the toolbar lacks keeps only its text. This also works in repeaters and in the fields of blocks.

### Images From the Web

`upload-media` adds a file found at a public address to the [media library](/docs/media-library), with the same checks as an upload: accepted types and maximum size. The server refuses the addresses of your own network (`127.0.0.1`, `10.0.0.0/8`, cloud metadata...), even when reached through a redirect.

### What Protects Your Site

- In a publishable module, a new item stays a draft until it is [published](/docs/publishing).
- In a module [with revisions](/docs/drafts-and-revisions), changing a published item prepares a draft: the site does not change until it is published.
- Without revisions, changing a published item changes the site at once. The server first asks the assistant to confirm it with you.
- The rules of the form apply: the assistant receives the same error messages as an editor.
- An item that someone else is [editing in the admin](/docs/locks) cannot be changed.
- In modules with revisions, the history and the dashboard show the name of the key next to the changes made with it.

> [!WARNING]
> Items of modules without publication and the site settings are online as soon as they are saved. Reread what an assistant writes before publishing it: it can invent a quote or a figure.

### What It Cannot Do

An assistant cannot delete content for good, restore an item from the trash or an older version, reorder items, send a file from your computer, or manage users. All this is done in the admin.

## The Development Server

The second server helps a code assistant, such as Claude Code, build your admin. The assistant reads the modules and field types that really exist in your project instead of guessing the syntax. This server does not give access to your content.

It has no web address: the assistant starts it by itself, in the background, on your machine.

### Connecting Your Code Assistant

With Claude Code, run this once in the project folder:

```bash
claude mcp add adminphp -- php artisan mcp:start adminphp
```

For another program, declare a local (stdio) MCP server whose command is `php artisan mcp:start adminphp`, run from the project folder.

### Its Tools

| Tool | Purpose |
| --- | --- |
| `list-modules` | The modules, blocks, and settings class of the project, with their files |
| `describe-module` | The full form of a module |
| `list-field-types` | The available fields: options, migration column, cast, and an example |
| `make-module` | Creates a model, its migration, and its module, like [`adminphp:make:module`](/docs/artisan-commands#adminphpmakemodule) |
| `make-block` | Creates a block, like [`adminphp:make:block`](/docs/artisan-commands#adminphpmakeblock) |

The server also provides a `create-module` prompt, which guides the assistant from the first question to the page that displays the content.

### Creating a Module

Describe what the module must hold, and what it must not have:

> Create a Testimonials module: the person's name, their company (optional), a translatable quote, and a photo. Publishable, with drafts and a trash, and no page on the site.

The assistant generates the files, then completes the migration, the model, and the form. Reread them, then run the migration:

```bash
php artisan migrate
```

> [!NOTE]
> A publishable module is generated with a title and an address (`slug`). Say so if your content has no page of its own, so that the assistant removes them. The server sees a new module only after a restart: reconnect it before asking the assistant to check its work.

### Laravel Boost

AdminPHP ships guidelines and an `adminphp-development` skill for [Laravel Boost](https://github.com/laravel/boost). They teach your code assistant to declare modules, fields, and blocks, and to display their content on the site. Boost installs them with the others:

```bash
php artisan boost:install
```

## Configuration

The `mcp` key of `config/adminphp.php` sets both servers: turning them off, changing the address, or limiting the number of requests. See [Configuration](/docs/configuration#ai-assistants).
