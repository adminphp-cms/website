# Dashboard

- [Introduction](#introduction)
- [Picking Up Where You Left Off](#picking-up-where-you-left-off)
- [Contents](#contents)
    - [Title, Icon, and Description](#title-icon-and-description)
    - [Where Each Module Stands](#where-each-module-stands)
    - [Singletons](#singletons)
- [Recent Activity](#recent-activity)
    - [What Is Recorded](#what-is-recorded)
    - [What Is Not Recorded](#what-is-not-recorded)
- [Latest Files and Users](#latest-files-and-users)
- [Dashboard Data](#dashboard-data)

## Introduction

The dashboard is the first page of the admin, at the admin's address (`/admin` by default). It greets the user ("Hello, Claire", or "Good evening" from 6 p.m.), shows the date, then opens on what is left to finish. Below, cards show the contents, the latest files, the team's activity, and the users.

It is built from your modules, with nothing to configure. The users card shows only to administrators.

## Picking Up Where You Left Off

The top of the page shows up to four items to finish, the most recent first and in large, with its cover:

- "Changes to publish": your own drafts on published items, in the modules with `HasRevisions`;
- "Not published yet": the items of the whole team that were never put online.

When nothing is waiting, the page asks "What would you like to write?", with a button for each module.

## Contents

Every module declared in `routes/adminphp.php` has its line in the "Content" card, in the order of declaration, as in the menu. Clicking it opens the module's list; the "+" button ("Create in Projects") opens the form for a new item directly.

With no modules at all, the dashboard displays "No modules yet". See [Your First Module](/docs/first-module) to create one.

### Title, Icon, and Description

The line reuses the module's title and icon. The description shows only for a singleton without publishing:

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

### Where Each Module Stands

Under its title, a publishable module (whose model uses `HasPublication`) says where its items stand, for example "24 live, 2 to publish". Each part shows only if it is not zero:

| Text | Items counted |
| --- | --- |
| "24 live" | Published items |
| "2 offline" | Items that were never published or were unpublished |
| "2 to publish" | Published items with changes waiting in a draft (modules with `HasRevisions`) |

The other modules show their number of items. Items in the trash are not counted. An empty module displays "Nothing yet, get started".

> [!NOTE]
> "Live" counts items with the published status, including those whose [publication window](/docs/publishing) has not started yet or has ended. The site, for its part, shows only those returned by the `published()` scope.

### Singletons

The line of a [singleton](/docs/singletons) has no count and no "+" button, and opens the form directly. It says where the item stands: "Live", "Offline", "Changes to publish", or "Not created yet" as long as it has never been saved.

## Recent Activity

The "Recent activity" card lists the latest saves and publications, all modules combined, from newest to oldest. Each line says who did what, on which item, and when:

> Claire Morel published **Lake House**, 2 hours ago
>
> Paul saved changes to **Renovating a Barn**, 3 days ago

A change made by an AI assistant through [MCP](/docs/mcp) ends with "via" and the name of its access key, for example "via Claude".

The item's title leads to its form. It is displayed in the default language of the content, using its live value. As long as nothing has been saved, the card says that the team's saves and publications will show up there.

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

When an item is moved to the trash or deleted, its lines disappear from the activity.

## Latest Files and Users

"Latest files" shows the last files added to the [media library](/docs/media-library). Clicking one opens its details.

Administrators also see the "Users" card: the people who logged in last, with their role, and the invitations still waiting. "Manage users" leads to the ["Users" page](/docs/users).

## Dashboard Data

The admin reads these routes of its API, among others, reserved for signed-in AdminPHP users:

| Request | Content |
| --- | --- |
| `GET /admin/api/modules` | The modules, with `count`, and `counts` (`published`, `unpublished`, `pendingChanges`) for publishable modules |
| `GET /admin/api/resume` | The items to finish, with `title`, `coverUrl`, `state` (`pending` or `unpublished`), and `at` |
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

`action` is `published` or `saved`. `userName` is `null` when the author no longer exists; the admin then displays "Someone". `via` is the name of the access key of a change made through MCP, `null` otherwise.
