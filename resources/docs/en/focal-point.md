# Focal Point

- [Introduction](#introduction)
- [Choosing the Focal Point](#choosing-the-focal-point)
    - [With the Mouse](#with-the-mouse)
    - [With the Keyboard](#with-the-keyboard)
    - [Going Back to the Center](#going-back-to-the-center)
- [On the Site](#on-the-site)
    - [With the Image Component](#with-the-image-component)
    - [In Your Own Markup](#in-your-own-markup)
- [Updating an Existing Site](#updating-an-existing-site)

## Introduction

The same photo may appear as a square in the project list, as a wide banner at the top of its page, and as a portrait on a phone. Cropped around the center, it may lose what matters most: the facade, a face, the entrance of a building. The focal point tells the site which part of the image to keep visible when it crops it.

The editor chooses the point once, in the media library. It then applies everywhere the image is used, on the site as well as in the admin thumbnails.

## Choosing the Focal Point

### With the Mouse

On the "Media library" page, click an image to open its details. Then click the part of the image to keep visible: a round marker is placed there, and the point is saved immediately ("Focal point saved").

Below the image, two previews, "Square crop" and "Wide crop", show the effect of the point on two frame shapes.

A focal point exists only for images. A document has none: its detail panel does not show the selector, and the server rejects a focal point for it ("Only an image has a focal point.").

### With the Keyboard

You may also select the image with the Tab key. The arrow keys then move the point by 5%; with Shift, by 1%. The point is saved shortly after you release the arrow keys.

| Key | Effect |
| --- | --- |
| ← → ↑ ↓ | Moves the point by 5% |
| Shift + ← → ↑ ↓ | Moves the point by 1% |

### Going Back to the Center

An image without a focal point is cropped around the center: its marker is shown half transparent in the middle of the image. Once a point is chosen, the "Back to the center" button clears it ("Focal point back to the center").

## On the Site

### With the Image Component

The `<x-adminphp::image>` component writes the focal point as an `object-position` on the `<img>` tag. An image displayed with `object-fit: cover` in a frame of a different shape than its own then keeps that part visible:

```blade
<x-adminphp::image :media="$cover" class="aspect-square w-full object-cover" />
```

```html
<img src="…" … class="aspect-square w-full object-cover" style="object-position: 30% 75%;">
```

The point has no effect on an image displayed whole, without `object-fit: cover`. There is nothing to add to your views: without a focal point, the component writes no `object-position`, and the browser centers the image.

A `style` given to the component is kept, after the position:

```blade
<x-adminphp::image :media="$cover" class="w-full object-cover" style="aspect-ratio: 21 / 9" />
```

```html
<img … class="w-full object-cover" style="object-position: 30% 75%; aspect-ratio: 21 / 9">
```

See [Responsive Images](/docs/images) for the component's other attributes.

### In Your Own Markup

The `AdminPhp\Models\Media` model exposes the focal point in three forms:

| Method | Returns |
| --- | --- |
| `objectPosition()` | The CSS position, `"30% 75%"`, or `"50% 50%"` without a focal point |
| `focalPoint()` | The two percentage values, `['x' => 30, 'y' => 75]`, or the center `['x' => 50, 'y' => 50]` |
| `hasFocalPoint()` | `true` when the editor has chosen a point |

`objectPosition()` suits any CSS position property, such as `background-position` for a background image:

```blade
<section
    class="hero bg-cover"
    style="background-image: url('{{ $cover->url('xl') }}'); background-position: {{ $cover->objectPosition() }}"
>
    <h1>{{ $project->title }}</h1>
</section>
```

`focalPoint()` gives you the values for a calculation or a script, and `hasFocalPoint()` lets you write nothing when the editor has chosen nothing:

```blade
<img
    src="{{ $photo->url('md') }}"
    alt=""
    @if ($photo->hasFocalPoint())
        data-focus-x="{{ $photo->focalPoint()['x'] }}"
        data-focus-y="{{ $photo->focalPoint()['y'] }}"
    @endif
>
```

The values are stored in the `focal_x` and `focal_y` columns of the media table: two integers from 0 to 100, as a percentage of the image's width and height, and `null` until a point is chosen.

## Updating an Existing Site

The focal point requires two more columns in the media table. A media library installed before they existed receives them through the `add_focal_point_to_adminphp_medias_table` migration. After updating AdminPHP, run the installer again:

```bash
php artisan adminphp:install --migrate
```

The installer publishes only the migrations your project is missing, then runs the migrations without asking. It leaves your `config/adminphp.php` as it is.

> [!NOTE]
> The migration does nothing on a table that already has the columns: a site installed with the focal point can run it safely.
