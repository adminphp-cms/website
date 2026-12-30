# Publishing

- [Introduction](#introduction)
- [Making a Model Publishable](#making-a-model-publishable)
    - [The HasPublication Trait](#the-haspublication-trait)
    - [Migration Columns](#migration-columns)
- [Publishing in the Admin](#publishing-in-the-admin)
    - [Publishing an Item](#publishing-an-item)
    - [Scheduling a Publication](#scheduling-a-publication)
    - [Unpublishing an Item](#unpublishing-an-item)
    - [Saving a Published Item](#saving-a-published-item)
    - [In the List and the Dashboard](#in-the-list-and-the-dashboard)
- [Reading Published Content](#reading-published-content)
    - [The published Scope](#the-published-scope)
    - [Status and Publication Date](#status-and-publication-date)
    - [Visibility](#visibility)

## Introduction

A publishable item is either online or offline. Editors write it offline, publish it when it is ready, unpublish it when needed, and can schedule a go-live date and a take-down date. On the site, you read only the items that are online at that moment, using the `published()` scope.

Publishing comes from the model's `HasPublication` trait. Add `HasRevisions` so that changes to a published item wait in a draft instead of changing the site right away: see [Drafts and Revisions](/docs/drafts-and-revisions).

## Making a Model Publishable

### The HasPublication Trait

The generator adds the trait with the `--publishable` option (or `--revisions`, which implies it):

```bash
php artisan adminphp:make:module Project --publishable
```

You may also add it to an existing model:

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublication;
    use HasUlids;
}
```

The model's module becomes publishable on its own: the form gains the "Publish" button and the "Publication" card, and the list gains its tabs and its status column. There is nothing to declare on the module.

A new item is offline. The trait declares the casts of its columns: `status` as a `PublicationStatus` enum, and the three dates as `datetime`.

### Migration Columns

The `$table->publication()` macro adds the columns the trait needs:

```php
Schema::create('projects', function (Blueprint $table) {
    $table->ulid('id')->primary();
    $table->string('title');
    $table->string('slug')->unique();
    $table->publication();
    $table->timestamps();
});
```

| Column | Type | Purpose |
| --- | --- | --- |
| `status` | String, `draft` by default | `draft` (offline) or `published` |
| `published_at` | Date, nullable | The date of the first publication |
| `publish_start_at` | Date, nullable | The start of the scheduled publication |
| `publish_end_at` | Date, nullable | The end of the scheduled publication |

The macro also adds an index on `status`, `publish_start_at`, and `publish_end_at`, which the `published()` scope uses.

## Publishing in the Admin

### Publishing an Item

An offline item saves itself while you write (see [Forms](/docs/forms#when-changes-are-saved)), and stays offline. "Publish" puts it online with the form's changes, whether they are saved or not. On a new item, "Publish" saves it and then publishes it.

Before publishing, AdminPHP validates the whole item: an item with an empty required field, or with a value that is no longer valid, is not published, and the fields to fix are displayed.

Once the item is published, the button becomes "Published" and stays inactive as long as there is nothing new to put online. It becomes "Publish changes" again as soon as a field or a scheduling date changes. The "Publication" card shows "First published on …".

### Scheduling a Publication

In the "Publication" card of the side column, the "Schedule publication" link opens two dates:

- "Visible from": the item is online starting at this date and time;
- "Until": the item is no longer online starting at this date and time.

The dates apply to the next publication: choose them, then click "Publish". If left empty, the item is online right away, with no end. The end date must come after the start date, or after the present moment when there is no start date.

No scheduled task is needed: a scheduled item is published as soon as you click "Publish", and the `published()` scope shows or hides it depending on the time of the request. While it waits for its start date, its badge reads "Scheduled"; after its end date, "Expired".

> [!NOTE]
> The "Publication" card appears once the item has been saved. To schedule a new item, save it first.

> [!WARNING]
> The "Publish" bulk action in the list publishes without dates: it removes the scheduling of the selected items. Schedule from the form.

### Unpublishing an Item

The "Unpublish" button of the "Publication" card, after confirmation, takes a published item off the site. It goes back offline and keeps its dates: `published_at` remains the date of the first publication.

### Saving a Published Item

What "Save" (or Cmd/Ctrl+S) does on a published item depends on the model:

- without `HasRevisions`, the changes are saved on the item, and the site shows them right away;
- with `HasRevisions`, they are saved as you write and wait in a draft, and the site keeps the published version until you click "Publish changes".

See [Drafts and Revisions](/docs/drafts-and-revisions).

### In the List and the Dashboard

The list of a publishable module separates its items into tabs, "All", "Published", and "Offline", and its status column shows the visibility of each item: "Live", "Scheduled", "Expired", or "Offline". Several items can be published or unpublished at once with the bulk actions. See [Listings](/docs/listings).

On the [dashboard](/docs/dashboard), the module's card counts its live and offline items.

## Reading Published Content

### The published Scope

The `published()` scope keeps only the items the site can show at that moment: published, and within their publication window if they are scheduled.

```php
use App\Models\Project;

$project = Project::query()->published()->where('slug', $slug)->firstOrFail();

$latestProjects = Project::query()
    ->published()
    ->latest('published_at')
    ->limit(6)
    ->get();
```

> [!WARNING]
> Without `published()`, a query also returns offline items, items scheduled for later, and expired items. Add it to every query on the site.

### Status and Publication Date

`isPublished()` tells whether the item is published, regardless of its scheduling dates. `status` is an `AdminPhp\Enums\PublicationStatus` enum, `Draft` or `Published`, and the dates are Carbon instances:

```php
use AdminPhp\Enums\PublicationStatus;

$project->isPublished();                              // true for a published item, even a scheduled one
$project->status === PublicationStatus::Published;   // The same thing
$project->published_at?->translatedFormat('j F Y');  // For a "Published on …" line on the project page
```

`published_at` is the date of the first publication: it changes neither when the item is published again, nor when it is unpublished.

### Visibility

`visibility()` tells what the site shows right now, taking status and dates into account. It returns an `AdminPhp\Enums\Visibility` enum:

| Case | Item | Label in the admin |
| --- | --- | --- |
| `Visibility::Draft` | Not published | Offline |
| `Visibility::Scheduled` | Published, its start date has not arrived yet | Scheduled |
| `Visibility::Live` | Published and visible | Live |
| `Visibility::Expired` | Published, its end date has passed | Expired |

```php
use AdminPhp\Enums\Visibility;

if ($project->visibility() === Visibility::Scheduled) {
    // Announce the project before it goes live.
}
```
