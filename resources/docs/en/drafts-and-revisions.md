# Drafts and Revisions

- [Introduction](#introduction)
- [Enabling Drafts](#enabling-drafts)
- [The Draft of a Published Item](#the-draft-of-a-published-item)
    - [Saving Changes](#saving-changes)
    - [What the Draft Contains](#what-the-draft-contains)
    - [Publishing Changes](#publishing-changes)
    - [Discarding Changes](#discarding-changes)
    - [Unpublishing an Item With a Draft](#unpublishing-an-item-with-a-draft)
- [Published Versions](#published-versions)
    - [Restoring a Version](#restoring-a-version)
- [Tracking Drafts](#tracking-drafts)
- [Reading Drafts and Versions in Code](#reading-drafts-and-versions-in-code)
- [Without HasRevisions](#without-hasrevisions)

## Introduction

On a live site, correcting a published item should not change the page under visitors' eyes before the correction is ready. With the `HasRevisions` trait, changes saved on a published item wait in a draft, apart from the live version, until an editor publishes them. Each publication is kept as a version, which you may restore.

Your site needs no changes: your queries still read the published version, since the draft is stored elsewhere.

## Enabling Drafts

Add `HasRevisions` to a model that already uses `HasPublication`, or generate the module with `--revisions`, which adds both:

```bash
php artisan adminphp:make:module Article --revisions
```

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use AdminPhp\Concerns\HasRevisions;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasPublication;
    use HasRevisions;
    use HasUlids;
}
```

No column needs to be added to the model: drafts and versions are stored in the `adminphp_revisions` table, created by `php artisan adminphp:install`.

> [!WARNING]
> `HasRevisions` without `HasPublication` throws a `LogicException` ("add HasPublication"). A draft only makes sense for a published item.

## The Draft of a Published Item

### Saving Changes

Changes [save themselves](/docs/forms#when-changes-are-saved) shortly after you stop typing. As long as an item is not published, they are written to the item itself: nobody sees it yet, so there is nothing to protect.

Once the item is published, they go to its draft, and the site keeps the live version. The form header shows "Saved, not published", and the "Publication" card reminds you "Saved changes are waiting to be published", with the date and author of the last save.

An item has a single draft: each save adds to it, whoever saves. When they reopen the form, editors find the draft, not the live version.

### What the Draft Contains

The draft keeps the whole form: the model's fields, but also the [blocks](/docs/blocks), the rows of a repeater and the [links to other items](/docs/relations). Until it is published, the site keeps the blocks and links of the live version.

Each save validates the fields that were sent. The full validation of the item takes place on publication.

> [!NOTE]
> The [preview](/docs/preview) shows the form as it is being edited: draft and unsaved changes included.

### Publishing Changes

On a published item that has a draft, the "Publish" button becomes "Publish changes". It validates the whole item, draft and unsaved changes included, writes it to the item, deletes the draft and keeps the new version in the history. If a field is not valid, nothing is published and the draft remains.

Scheduling dates apply to this publication like any other (see [Publishing](/docs/publishing)).

### Discarding Changes

The "Discard changes" button on the "Publication" card deletes the draft, after confirmation: the form returns to the live version. The message "Changes discarded" confirms it.

### Unpublishing an Item With a Draft

"Unpublish" on an item that has a draft applies the draft to the item: once offline, its changes no longer need to be held apart. The form loses nothing of what was saved.

## Published Versions

Each publication of an item that uses `HasRevisions` is kept. The "Published versions" card, in the form's sidebar, lists the 50 most recent, from newest to oldest: the publication date, the person who published, and "latest published" on the first one. Before the first publication, it says "No published version yet".

### Restoring a Version

The "Restore" link of a version, after confirmation, takes it back as a draft:

- on a published item, the restored version waits in the draft, and the site only changes on "Publish changes";
- on an offline item, it is saved on the item, like any save of an offline item.

The message "Version restored, to publish" confirms it. If the form has unsaved changes, the admin warns that they will be lost.

> [!WARNING]
> A version is restored through the module's current form, and validated like a save. A version kept before a change to the form, a field that became required for example, may no longer be valid: the admin then shows the fields to fix, and nothing is restored.

## Tracking Drafts

Items waiting for publication can be found in several places in the admin:

- in the module's listing, the "To publish" tab groups them, and the "To publish" badge flags them in the status column (see [Listings](/docs/listings));
- on the [dashboard](/docs/dashboard), your own drafts come first, under "Pick up where you left off", each module counts the items "to publish", and "Recent activity" shows who saved changes or published, and when.

## Reading Drafts and Versions in Code

The trait adds two relationships to the model. `draftRevision` gives the pending draft, or `null`; `revisions` gives the draft and the published versions, from newest to oldest. These are `AdminPhp\Models\Revision` models:

| Attribute | Content |
| --- | --- |
| `status` | `RevisionStatus::Draft` for the draft, `RevisionStatus::Published` for a published version |
| `payload` | The content, in the shape of the module's form (an array keyed by field name) |
| `user` | The person who saved the draft or published the version (relationship to `AdminPhp\Models\User`) |
| `created_at`, `updated_at` | The creation and last update dates |

```php
use AdminPhp\Enums\RevisionStatus;

$hasPendingChanges = $article->draftRevision()->exists();

$publications = $article->revisions()
    ->where('status', RevisionStatus::Published)
    ->with('user')
    ->get();

foreach ($publications as $revision) {
    echo $revision->created_at->format('Y-m-d H:i').' by '.($revision->user?->name ?? 'unknown');
}
```

## Without HasRevisions

A publishable model without `HasRevisions` has neither drafts nor versions:

- saving a published item changes the site right away;
- "Publish" is used to put an offline item online, or to apply new scheduling dates;
- the listing has no "To publish" tab, the form has no "Published versions" card, and the dashboard does not show this module's activity.

Keep this mode for short or low-exposure content, such as menu links or tags, and use `HasRevisions` for pages and articles that are reviewed before publication.
