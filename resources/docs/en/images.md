# Responsive Images

- [Introduction](#introduction)
- [Image Copies](#image-copies)
    - [Sizes](#sizes)
    - [Format and Quality](#format-and-quality)
    - [Processing Driver](#processing-driver)
    - [Queue](#queue)
- [Regenerating Copies](#regenerating-copies)
- [Displaying an Image](#displaying-an-image)
    - [The Image Component](#the-image-component)
    - [Component Attributes](#component-attributes)
    - [Custom Markup](#custom-markup)
- [GIFs and Images Without Copies](#gifs-and-images-without-copies)
- [Alternative Text](#alternative-text)

## Introduction

A photo uploaded by an editor often weighs several megabytes, for a few hundred pixels on a phone screen. For every image in the media library, AdminPHP therefore prepares smaller copies, in WebP. The `<x-adminphp::image>` component offers them to the browser with `srcset`, and the browser downloads the smallest one that fills the space of the image.

Copies are prepared automatically, after the image is uploaded. You choose their widths, format, and quality in `config/adminphp.php`.

## Image Copies

The settings for copies are under the `media` key of `config/adminphp.php`:

```php
'media' => [
    'sizes' => [
        'sm' => 480,
        'md' => 960,
        'lg' => 1600,
        'xl' => 2400,
    ],

    'variant_format' => 'webp',
    'variant_quality' => 80,

    'driver' => env('ADMINPHP_IMAGE_DRIVER', 'gd'),

    'queue' => env('ADMINPHP_MEDIA_QUEUE'),
],
```

| Key | Default | Purpose |
| --- | --- | --- |
| `media.sizes` | `sm` 480, `md` 960, `lg` 1600, `xl` 2400 | The copies to prepare, by name and width in pixels |
| `media.variant_format` | `webp` | The format of the copies |
| `media.variant_quality` | `80` | The quality of the copies, from 0 to 100 |
| `media.driver` | `gd` (`ADMINPHP_IMAGE_DRIVER`) | The processing driver, `gd` or `imagick` |
| `media.queue` | `null` (`ADMINPHP_MEDIA_QUEUE`) | The queue connection that prepares the copies |

### Sizes

Each entry of `media.sizes` maps a name to a width in pixels. The height follows, to keep the image's proportions. Add, remove, or rename sizes to suit your layout:

```php
'sizes' => [
    'thumb' => 320,
    'md' => 960,
    'wide' => 1920,
],
```

An image is never enlarged: a size as wide as or wider than the original is skipped. An image 1200 pixels wide therefore receives the `thumb` and `md` copies here, but not `wide`. The orientation recorded by the camera is applied to the copies.

Copies are stored on the media disk, in `adminphp/variants/{media id}/{size}.webp`.

### Format and Quality

`media.variant_format` sets the format of all copies, `webp` by default, which every current browser can display. `media.variant_quality` controls their compression: the lower the value, the lighter the files and the more visible the loss.

```php
'variant_format' => 'webp',
'variant_quality' => 75,
```

The original is never modified: it stays in its format, at its size.

### Processing Driver

Copies are made with the `gd` PHP extension by default. To use Imagick, install the `imagick` extension and change the driver in your `.env`:

```dotenv
ADMINPHP_IMAGE_DRIVER=imagick
```

### Queue

Copies are prepared by the `AdminPhp\Jobs\GenerateMediaVariantsJob` job, queued when the image is uploaded, once the upload has been saved to the database. The editor therefore does not wait for processing to finish before continuing.

The job runs on your application's default queue connection. To choose another one, name it in `ADMINPHP_MEDIA_QUEUE`:

```dotenv
ADMINPHP_MEDIA_QUEUE=redis
```

With a `sync` connection, copies are made during the upload. With any other connection, a worker must be running to prepare them:

```bash
php artisan queue:work
```

As long as an image's copies are not ready, the site displays its original.

You may also dispatch the job yourself, for example after creating a media item from an import script:

```php
use AdminPhp\Jobs\GenerateMediaVariantsJob;

GenerateMediaVariantsJob::dispatch($media);
```

The job replaces previously made copies, and deletes those of a size that no longer exists. If the image cannot be read, it keeps only its original and a warning is written to the log: `AdminPhp could not resize media [...]`.

## Regenerating Copies

An image's copies are made once, with the settings of the moment. After changing `media.sizes`, the format, or the quality, regenerate them for the whole media library:

```bash
php artisan adminphp:media:regenerate
```

For just a few images, pass their identifiers:

```bash
php artisan adminphp:media:regenerate 01JF3Z8K2M4N6P8Q0R2S4T6V8W 01JF3Z9A1B3C5D7E9F1G3H5J7K
```

The command processes images one by one, without going through the queue, and displays its progress.

## Displaying an Image

### The Image Component

The `<x-adminphp::image>` component writes a complete `<img>` tag: the original as `src`, all available widths in `srcset`, the image's dimensions, and lazy loading.

```blade
<x-adminphp::image :media="$cover" alt="The Vineyard House, garden side" sizes="(min-width: 1024px) 50vw, 100vw" />
```

```html
<img
    src="https://example.com/storage/adminphp/Yx3….jpg"
    srcset="…/sm.webp 480w, …/md.webp 960w, …/lg.webp 1600w, https://example.com/storage/adminphp/Yx3….jpg 2000w"
    sizes="(min-width: 1024px) 50vw, 100vw"
    alt="The Vineyard House, garden side"
    width="2000" height="1333"
    loading="lazy"
    decoding="async"
>
```

The component expects an `AdminPhp\Models\Media` model. An `Image` field stores the media identifier: retrieve the model with `Media::query()->find()`, or with `$block->media()` in a block. For `null`, the component displays nothing, which saves you a check around every optional image:

```php
use AdminPhp\Models\Media;

$cover = Media::query()->find($project->cover);
```

The `width` and `height` attributes reserve the image's space while it loads, which keeps the page from jumping. Give the image a width in CSS (`w-full`, `max-width: 100%`) so that it fits its container.

### Component Attributes

| Attribute | Default | Purpose |
| --- | --- | --- |
| `media` | Required | The media to display, or `null` |
| `alt` | `''` | The alternative text |
| `sizes` | `100vw` | The width of the image on screen, so the browser can choose its copy |
| `loading` | `lazy` | `lazy` to load the image as it approaches the viewport, `eager` to load it immediately |

`sizes` tells the browser how much space the image will occupy, before it even reads the stylesheet. With the default value, `100vw`, it chooses a copy as wide as the screen. For an image in a column, give its real width:

```blade
<x-adminphp::image :media="$photo" sizes="(min-width: 768px) 33vw, 100vw" />
```

For the main image at the top of a page, visible as soon as it opens, load it immediately:

```blade
<x-adminphp::image :media="$cover" loading="eager" fetchpriority="high" class="h-[70vh] w-full object-cover" />
```

Any other attribute, such as `class`, `style`, `id`, or `fetchpriority`, is copied onto the `<img>` tag. When the image has a focal point, the component adds `object-position` to the given `style` (see [Focal Point](/docs/focal-point)).

### Custom Markup

For a `<picture>` tag, a background image, or an Open Graph tag, the `Media` model provides the URLs itself.

`url()` returns the URL of the original. With a size name from `media.sizes`, it returns the URL of the copy, or that of the original as long as the copy does not exist, and for an image smaller than that size:

```blade
<meta property="og:image" content="{{ $cover?->url('lg') }}">

<div class="hero" style="background-image: url('{{ $cover->url('xl') }}')"></div>
```

`srcset()` returns all available widths, from the copies to the original, in the format of the `srcset` attribute:

```blade
<img src="{{ $photo->url('md') }}" srcset="{{ $photo->srcset() }}" sizes="50vw" alt="">
```

```text
https://example.com/storage/adminphp/variants/01JF…/sm.webp 480w, https://example.com/storage/adminphp/variants/01JF…/md.webp 960w, https://example.com/storage/adminphp/Yx3….jpg 1200w
```

The original's dimensions are in `$media->width` and `$media->height`, and those of each copy in `$media->variants`:

```php
$media->variants;
// ['sm' => ['path' => 'adminphp/variants/01JF…/sm.webp', 'width' => 480, 'height' => 320], …]
```

## GIFs and Images Without Copies

A GIF may be animated, and its copies would lose the animation. It therefore keeps only its original: `url('md')` returns the original, and `srcset()` contains only that.

An image smaller than all the sizes, or one that the processing driver could not read, also keeps only its original. The component displays it normally, with a `srcset` reduced to the original.

## Alternative Text

An `Image` field stores only the media identifier, and a file name is not alternative text. Add a text field next to the image, translatable, so that the editor can describe the image in the context of the content:

```php
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Text;

Image::make('cover')->label('Cover')->inSidebar(),
Text::make('cover_alt')->label('Cover Alternative Text')->translatable()->inSidebar()
    ->note('Describe the image for people who cannot see it.'),
```

```blade
<x-adminphp::image :media="$cover" :alt="$project->cover_alt ?? ''" />
```

Without `alt`, the component writes `alt=""`: screen readers then ignore the image, which suits a decorative image. In a block, the same field is read with `$block->translated('alt')` (see [Blocks](/docs/blocks)).
