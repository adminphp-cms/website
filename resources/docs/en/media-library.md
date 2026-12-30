# Media Library

- [Introduction](#introduction)
- [Accepted Files](#accepted-files)
- [Uploading Files](#uploading-files)
    - [From the Media Library](#from-the-media-library)
    - [From a Field](#from-a-field)
    - [What Is Stored](#what-is-stored)
- [Searching for a File](#searching-for-a-file)
- [File Details](#file-details)
- [Usage Tracking](#usage-tracking)
    - [What Counts as a Usage](#what-counts-as-a-usage)
    - [Deleting a File](#deleting-a-file)
    - [The MediaUsage Model](#the-mediausage-model)
    - [Rebuilding the Tracking](#rebuilding-the-tracking)
- [The Media Model](#the-media-model)
- [Storage](#storage)

## Introduction

The media library gathers the images and documents of your content. A file uploaded once can be reused everywhere: in an `Image` or `Files` field of a module, a block, a repeater, or the settings. It has its own page in the admin, "Media library", and also opens from every field that picks a file.

The media library knows which content uses each file. It shows you, and it refuses to delete a file that is still in use.

## Accepted Files

The accepted types are configured in `config/adminphp.php`, by extension. Images come from `media.mimes`, and documents from `media.document_mimes`:

```php
'media' => [
    'max_size' => 10240,
    'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'],
    'document_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'zip'],
],
```

| Key | Default | Purpose |
| --- | --- | --- |
| `media.mimes` | `jpg`, `jpeg`, `png`, `webp`, `gif`, `avif` | The accepted images |
| `media.document_mimes` | PDF, Word, Excel, PowerPoint, OpenDocument, text, CSV, ZIP | The other accepted files, for `Files` fields |
| `media.max_size` | `10240` | The maximum size of a file, in kilobytes (10 MB) |

The type of a file is checked against its contents, not only its name. A rejected file displays its error below the upload area, preceded by its name.

> [!WARNING]
> SVG is not accepted, and this is intentional: an SVG file can contain scripts. Add it to `media.mimes` only if you fully trust your editors.

To upload larger files, also consider the limits of PHP (`upload_max_filesize`, `post_max_size`) and of your web server.

## Uploading Files

### From the Media Library

At the top of the "Media library" page, the area "Drop files here or browse your files" accepts several files at once, images and documents. They are uploaded one after the other, in the order they were dropped. Each new file is added at the top of the list and opens in the details.

### From a Field

An `Image` field offers its own upload area, "Drop an image here or browse your files", and the "Choose from the media library" button. The picker that opens shows only images, with a "Search for an image" field. The image you upload or choose fills the field. You may then change it with "Replace" and "Remove".

A `Files` field accepts several files of any type: "Drop files here or browse your files", or "Choose from the media library", which then shows all the files. See [Documents](/docs/documents).

Removing a file from a field does not delete it from the media library: it remains available for other content.

### What Is Stored

An uploaded file receives a random name on the disk, with the extension it had. Its original name is kept only for display, in the `name` attribute, so two files with the same name never replace each other.

AdminPHP also stores its MIME type, its size, the dimensions of an image, and the admin user who uploaded it. For an image, a queued job then prepares its responsive copies (see [Responsive Images](/docs/images)).

## Searching for a File

The search field of the media library filters files by their original name, ignoring case. Files are sorted from newest to oldest.

> [!NOTE]
> The page first shows the 48 most recent files that match the search, and their total number in the title. "Show more" loads the following ones.

## File Details

Clicking a file opens the "Details" card next to the list:

- for an image, the image with its focal point and two cropped previews (see [Focal Point](/docs/focal-point)); for a document, a thumbnail with its extension ("PDF");
- its name, its dimensions for an image, its size, and the date it was added;
- the "Copy address" button, which copies the public address of the file;
- the list of content that uses it, "Used in 2 contents", each with a link to its form;
- the "Delete image" or "Delete file" button.

Content in the trash appears in the list with the label "In the trash", and its link leads to the trash of its module. An image from the settings links to the settings page.

## Usage Tracking

### What Counts as a Usage

On every save, AdminPHP records which media library files the content uses: those of its `Image` and `Files` fields, including inside its blocks and the rows of its repeaters. The tracking covers:

- the live values of a content item;
- its pending draft, for a module with revisions (see [Drafts and Revisions](/docs/drafts-and-revisions)), since it will be published one day;
- the values of the [settings](/docs/settings).

The tracking is updated when a content item is saved or published, when its draft is saved or discarded, and when the settings are saved. A content item moved to the trash still uses its files. A content item deleted permanently releases them.

### Deleting a File

A file that no content uses can be deleted from its details. The admin asks for confirmation, "Permanently delete “site-plan.pdf”? This cannot be undone.", then erases the original file and all its copies from the disk.

As long as a content item uses the file, the button is disabled: "Remove it from this content to be able to delete it." Remove the file from the listed content, or delete that content permanently, to be able to delete it. The server applies the same rule: a request to delete a file in use is refused.

> [!WARNING]
> A file used somewhere other than in AdminPHP fields, for example one whose address was copied into a Blade view or into a text, is not tracked. Nothing prevents you from deleting it.

### The MediaUsage Model

Each usage is a row of the `AdminPhp\Models\MediaUsage` model, in the `adminphp_media_usages` table:

| Column | Contents |
| --- | --- |
| `media_id` | The ID of the media |
| `usable_type` | The name of the module, or `settings` for the settings |
| `usable_id` | The ID of the content, or `settings` for the settings |

The `usages()` relation of a media gives its usages, and the `media()` relation of a usage leads to its media. For example, you may list the files that nothing uses:

```php
use AdminPhp\Models\Media;

$unusedMedias = Media::query()->doesntHave('usages')->get();
```

### Rebuilding the Tracking

The tracking only knows about saves made in the admin. After a database import, a script that modifies content, or the addition of an `Image` field to existing content, rebuild it:

```bash
php artisan adminphp:media:sync-usages
```

The command goes through every content item of every module, trash included, then the settings, and rewrites their usages.

## The Media Model

Each media library file is an `AdminPhp\Models\Media` model, with a ULID key:

| Attribute | Contents |
| --- | --- |
| `name` | The original name of the file, for display |
| `disk` | The disk where it is stored |
| `path` | Its path on the disk |
| `mime_type` | Its MIME type (`image/jpeg`, `application/pdf`…) |
| `size` | Its size, in bytes |
| `width`, `height` | Its dimensions in pixels, `null` for a document |
| `focal_x`, `focal_y` | Its focal point as a percentage, `null` by default |
| `variants` | Its responsive copies, by size name |
| `user_id` | The admin user who uploaded it |
| `created_at` | The date it was added |

Its methods:

| Method | Returns |
| --- | --- |
| `url($size = null)` | The public address of the file, or of one of its copies |
| `srcset()` | All the available widths of an image, for `srcset` |
| `isImage()` | `true` for an image |
| `extension()` | The file extension, in lowercase (`pdf`) |
| `focalPoint()`, `hasFocalPoint()`, `objectPosition()` | Its focal point (see [Focal Point](/docs/focal-point)) |
| `user()` | The relation to the user who uploaded it |
| `usages()` | The relation to its usages |
| `deleteWithFiles()` | Deletes the media, its file, and its copies |

The `images()` and `documents()` scopes separate images from other files:

```php
use AdminPhp\Models\Media;

$latestImages = Media::query()->images()->latest()->take(12)->get();

$documents = Media::query()->documents()->orderBy('name')->get();
```

`Media::findInOrder()` reads the files of a `Files` field in their order (see [Documents](/docs/documents)).

## Storage

Files are stored on a disk of the Laravel filesystem, in a folder of that disk:

| Key | Default | Purpose |
| --- | --- | --- |
| `media.disk` | `public` (`ADMINPHP_MEDIA_DISK`) | The disk of the files |
| `media.directory` | `adminphp` | The folder of the files on that disk |

The disk must be public for the site to display the files. With the Laravel `public` disk, create the symbolic link for `public/storage`:

```bash
php artisan storage:link
```

To store files on object storage, such as Amazon S3, declare the disk in `config/filesystems.php` and name it in your `.env`. [Deployment](/docs/deployment#cloud-storage) gives a complete example:

```dotenv
ADMINPHP_MEDIA_DISK=s3
```

The originals are stored at the root of the folder, and the copies of an image in `adminphp/variants/{media ID}/`.

> [!NOTE]
> Each media remembers its disk. Changing `media.disk` applies only to files uploaded afterward: the older ones are still read from their original disk.
