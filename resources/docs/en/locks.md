# Editing Locks

- [Introduction](#introduction)
- [How It Works](#how-it-works)
    - [Acquiring the Lock](#acquiring-the-lock)
    - [Renewal and Expiration](#renewal-and-expiration)
    - [Releasing the Lock](#releasing-the-lock)
- [What Others See](#what-others-see)
    - [Read-Only Mode](#read-only-mode)
    - [Taking Over](#taking-over)
    - [After Losing Control](#after-losing-control)
    - [In the List](#in-the-list)
- [What the API Rejects](#what-the-api-rejects)
- [Configuration](#configuration)
- [The Lock Model](#the-lock-model)

## Introduction

When two people edit the same content at the same time, they end up overwriting each other's work. Editing locks prevent this: only one user at a time edits a piece of content, and the others see it read-only and may take over.

Locks work on their own, for every module, with nothing to declare. This page explains what editors experience and how to adjust the duration of a lock.

## How It Works

### Acquiring the Lock

When a user opens the form of existing content, the admin takes that content's lock in their name. If nobody else holds it, they get it and edit the content normally. New content that has not been saved yet has no lock.

Each piece of content has at most one lock, which records who holds it and since when they have been editing the content.

### Renewal and Expiration

As long as the form stays open, the admin renews the lock every 30 seconds. A lock that is no longer renewed expires after `ttl` seconds, 120 by default: a tab closed abruptly, a computer put to sleep, or a lost connection therefore does not block the content for long.

Renewing the lock does not change its start time: others see how long the person has been editing the content.

### Releasing the Lock

The lock is released as soon as its holder leaves the form: they open another admin page, close the tab, or reload the page. The admin sends this request even while the page is closing.

Only the holder releases their lock. Permanently deleting content also deletes its lock.

## What Others See

### Read-Only Mode

A user who opens content locked by someone else sees it read-only: the fields no longer respond, and the "Save", "Publish", and "Move to trash" buttons are disabled. A banner at the top of the form shows who is editing the content:

> **Claire** has been editing this content for 5 minutes. You are seeing it read-only.

The admin keeps requesting the lock every 30 seconds. As soon as it is free, the user gets it: the form reloads the last saved version and becomes editable again.

### Taking Over

The banner's "Take over" button removes the lock from its holder, after a confirmation:

> Claire will no longer be able to save their changes. Take over?

This is useful when someone left content open when they went away, or when a fix cannot wait. Warn the person if you can: their unsaved changes are lost.

### After Losing Control

The user who lost the lock finds out at the next renewal, or when trying to save. Their form switches to read-only, with this banner:

> **Paul** took over this content. Your unsaved changes can no longer be saved.

It stays read-only even once the lock is released, because their form may be older than what has been saved since. They have two buttons:

- "Reload" reloads the page with the last saved version.
- "Take over again" takes the lock back while keeping their own form, for example to save a text they do not want to lose. By saving, they may overwrite the other person's changes.

### In the List

In a module's list, a padlock and the person's name appear next to the title of locked content, with the tooltip "Claire is editing this content". The lock holder does not see this padlock on their own content.

Bulk actions (publish, unpublish, move to trash, restore, delete permanently) skip content locked by someone else: the rest is processed, and the admin reports the items that were not.

## What the API Rejects

The lock is more than a display: the API refuses to modify content whose active lock is held by someone else. It responds with `423 Locked`, and a message in the [admin language](/docs/admin-language):

```json
{
    "message": "Claire is editing this content right now: your changes cannot be saved."
}
```

The following are rejected:

| Action | Request |
| --- | --- |
| Save | `PUT modules/{module}/items/{id}` |
| Move to trash | `DELETE modules/{module}/items/{id}` |
| Publish | `POST modules/{module}/items/{id}/publish` |
| Unpublish | `POST modules/{module}/items/{id}/unpublish` |
| Discard changes | `DELETE modules/{module}/items/{id}/draft` |
| Restore a version | `POST modules/{module}/items/{id}/revisions/{revision}/restore` |

Reading content, duplicating it, previewing it, or changing the order of the list remain possible. Content with no lock, or whose lock has expired, may be modified by any user.

The lock is taken and released with two routes, which the admin calls for you:

| Request | Effect |
| --- | --- |
| `POST modules/{module}/items/{id}/lock` | Takes or renews the lock; with `{"takeOver": true}`, removes it from its holder |
| `DELETE modules/{module}/items/{id}/lock` | Releases the lock, if it is yours |

The first returns the state of the lock after the request:

```json
{
    "data": {
        "isMine": false,
        "userName": "Claire",
        "lockedAt": "2026-12-14T10:00:00+00:00"
    }
}
```

## Configuration

The lifetime of a lock that is not renewed is set in seconds in `config/adminphp.php`:

```php
'locks' => [
    'ttl' => 120,
],
```

A shorter duration frees abandoned content sooner; a longer one better tolerates unstable connections.

> [!WARNING]
> The admin renews locks every 30 seconds, whatever the configuration. Keep a `ttl` well above 30: otherwise, a lock expires between two renewals and another user can take it while its holder is editing the content.

## The Lock Model

Locks are stored in the `adminphp_locks` table, using the `AdminPhp\Models\Lock` model. You may read them, for example to show who is working on what:

```php
use AdminPhp\Models\Lock;

$activeLocks = Lock::query()
    ->with('user', 'lockable')
    ->get()
    ->filter(fn (Lock $lock): bool => $lock->isActive());
```

| Member | Description |
| --- | --- |
| `user` | The AdminPHP user who holds the lock (`AdminPhp\Models\User`) |
| `lockable` | The locked content |
| `locked_at` | Since when this holder has been editing the content |
| `renewed_at` | Last renewal |
| `isActive()` | The lock has been renewed less than `ttl` seconds ago |

An expired lock stays in the table until someone opens the content, but it no longer blocks anything.
