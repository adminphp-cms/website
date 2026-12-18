# Dashboard

- [Introduction](#introduction)
- [Module Cards](#module-cards)
    - [Title, Icon, and Description](#title-icon-and-description)
    - [Counters](#counters)
    - [Singletons](#singletons)
- [Recent Activity](#recent-activity)
    - [What Is Recorded](#what-is-recorded)
    - [What Is Not Recorded](#what-is-not-recorded)
- [Dashboard Data](#dashboard-data)

## Introduction

The dashboard is the first page of the admin, at the admin's address (`/admin` by default). It greets the user ("Hello, Claire", or "Good evening" from 6 p.m.), shows the date, then displays where your content stands: one card per module, and the team's latest saves and publications.

It is the same for every user, editors and administrators alike. It is built from your modules, with nothing to configure.

## Module Cards

Every module declared in `routes/adminphp.php` has its card, in the order of declaration, as in the menu. Clicking the card opens the module's list; the "+" button ("Create in Projects") opens the form for a new item directly.

With no modules at all, the dashboard displays "No modules yet". See [Your First Module](/docs/first-module) to create one.

### Title, Icon, and Description

The card reuses the module's title and icon. A module without publishing also displays its description, or "Content" if it has none:

```php
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $title = 'Projects';

    protected string $description = 'Our work, from first sketch to construction site.';

    protected string $icon = 'briefcase';
}
```

`$icon` is the name of a [Lucide](https://lucide.dev) icon in lowercase with hyphens (`file-text`, `newspaper`, `briefcase`, `calendar`, and so on), `file-text` by default. See [Modules](/docs/modules).

### Counters

The large number on the card is the number of items in the module. Items in the trash are not counted. An empty module displays "Nothing yet, get started".

A publishable module (whose model uses `HasPublication`) adds badges, each displayed only if it is not zero:

| Badge | Items counted |
| --- | --- |
| "3 live" | Published items |
| "2 offline" | Items that were never published or were unpublished |
| "1 to publish" | Published items with changes waiting in a draft (modules with `HasRevisions`) |

> [!NOTE]
> "Live" counts items with the published status, including those whose [publication window](/docs/publishing) has not started yet or has ended. The site, for its part, shows only those returned by the `published()` scope.

### Singletons

The card of a [singleton](/docs/singletons) has no counter and no "+" button: it displays the module's description, and its link opens the form directly. Its badges say where the item stands: "Live", "Offline", "Changes to publish", or "Not created yet" as long as it has never been saved.

## Recent Activity

Under the cards, the "Recent activity" block lists the eight latest saves and publications, all modules combined, from newest to oldest. Each line says who did what, on which item, in which module, and when:

> **Claire** published Lake House · Projects · 2 hours ago
>
> **Paul** saved changes to Renovating a Barn · Articles · 3 days ago

A change made by an AI client through [MCP](/docs/ai) ends with "via" and the name of its access token, for example "· via Claude".

The item's title leads to its form. It is displayed in the default language of the content, using its live value. As long as nothing has been saved, the block displays "No activity yet".

### What Is Recorded

Activity comes from the revision history, kept by the modules whose model uses `HasRevisions` (see [Drafts and Revisions](/docs/drafts-and-revisions)):

- **"published"**: each publication of an item, which keeps a revision in the history;
- **"saved changes to"**: saving a draft on an item that is already published, including restoring an older revision.

An item has a single draft: successive saves of the same draft produce a single line, at the time of the last one and under the name of its author.

### What Is Not Recorded

Everything else leaves no trace in the activity:

- items of modules without `HasRevisions`, whose saves change the site immediately;
- the creation of an item and its saves as long as it has never been published;
- unpublishing, moving to the trash, deletion, and duplication;
- the media library, the [settings](/docs/settings), and the [users](/docs/users).

When an item is moved to the trash or deleted, its lines disappear from the activity. The block may then show fewer than eight.

## Dashboard Data

The admin reads two routes of its API, reserved for signed-in AdminPHP users:

| Request | Content |
| --- | --- |
| `GET /admin/api/modules` | The modules, with `count`, and `counts` (`published`, `unpublished`, `pendingChanges`) for publishable modules |
| `GET /admin/api/activity` | The eight latest activity entries |

Each activity entry has this shape:

```json
{
    "id": "01JF8Z3W6Q4N9V2B7T5K1M0XRC",
    "action": "published",
    "module": "project",
    "moduleTitle": "Projects",
    "icon": "briefcase",
    "itemId": "01JF8Z2K3H5D7C9B1N4M6P8QRS",
    "itemTitle": "Lake House",
    "userName": "Claire Morel",
    "via": null,
    "at": "2026-12-14T09:30:00+00:00"
}
```

`action` is `published` or `saved`. `userName` is `null` when the author no longer exists; the admin then displays "Someone". `via` is the name of the access token of a change made through MCP, `null` otherwise.
