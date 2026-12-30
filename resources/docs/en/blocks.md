# Blocks

- [Introduction](#introduction)
- [The Default Blocks](#the-default-blocks)
- [Creating a Block](#creating-a-block)
    - [The Generator](#the-generator)
    - [Block Properties](#block-properties)
    - [The Block Form](#the-block-form)
    - [Fields in the Sidebar](#fields-in-the-sidebar)
- [Adding Blocks to a Module](#adding-blocks-to-a-module)
    - [The Blocks Field](#the-blocks-field)
    - [The HasBlocks Trait](#the-hasblocks-trait)
    - [Multiple Block Areas](#multiple-block-areas)
- [Editing Blocks in the Admin](#editing-blocks-in-the-admin)
    - [Inserting a Block](#inserting-a-block)
    - [Selecting, Moving, and Deleting](#selecting-moving-and-deleting)
    - [Keyboard Shortcuts](#keyboard-shortcuts)
- [Displaying Blocks on the Site](#displaying-blocks-on-the-site)
    - [The renderBlocks Method](#the-renderblocks-method)
    - [Block Views](#block-views)
    - [Preparing Data for the View](#preparing-data-for-the-view)
    - [Overriding a Block Type's View](#overriding-a-block-types-view)
    - [A Missing View](#a-missing-view)
- [Reading a Block's Content](#reading-a-blocks-content)
    - [Translated Fields](#translated-fields)
    - [Rich Text](#rich-text)
    - [Images](#images)
    - [Documents](#documents)
    - [Related Content](#related-content)
- [Querying Blocks](#querying-blocks)

## Introduction

Blocks let editors compose a page from building blocks that you define: a paragraph, an image with its caption, a quote, a gallery, and so on. Each block type is a PHP class that declares its fields, like a module. Editors add, reorder, and delete blocks in the admin; the site displays each one with its own Blade view.

Use blocks when the layout of a piece of content changes from one page to the next: the presentation of a project, an article, an "About" page. For a fixed structure, ordinary fields are enough (see [Fields](/docs/fields)).

## The Default Blocks

AdminPHP comes with three blocks, in `AdminPhp\Blocks`. A `Blocks` field offers them without any configuration:

| Class | Type | Fields |
| --- | --- | --- |
| `TextBlock` | `text` | `body`, a rich text |
| `ImageBlock` | `image` | `image`, `alt` (in the sidebar), and `caption` |
| `QuoteBlock` | `quote` | `quote` and `author` |

Each has a plain view, without any style. Write your own in `resources/views/blocks/{type}.blade.php`, which is used first, or copy those of the package to change them:

```bash
php artisan vendor:publish --tag=adminphp-blocks
```

To offer yours next to them, see [The Blocks Field](#the-blocks-field).

## Creating a Block

### The Generator

The `adminphp:make:block` command creates the block's class in `app/AdminPhp/Blocks`, and its view in `resources/views/blocks`:

```bash
php artisan adminphp:make:block Quote
```

The name may or may not end with `Block`: `Quote` and `QuoteBlock` both create `app/AdminPhp/Blocks/QuoteBlock.php` and `resources/views/blocks/quote.blade.php`. If the class already exists, the command stops. A view that already exists is kept. Add `--force` to overwrite both, including a view you edited:

```bash
php artisan adminphp:make:block Quote --force
```

The generated block contains a required `text` field, translatable when the site has several languages, which its view displays:

```php
namespace App\AdminPhp\Blocks;

use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Text;

class QuoteBlock extends Block
{
    protected string $title = 'Quote';

    protected string $description = '';

    protected string $icon = 'square';

    public function form(): array
    {
        return [
            Text::make('text')->label('Text')->translatable()->required(),
        ];
    }
}
```

### Block Properties

A block extends `AdminPhp\Blocks\Block` and is described with a few properties, all optional:

```php
class ImageBlock extends Block
{
    protected string $title = 'Image';

    protected string $description = 'Photo with caption';

    protected string $icon = 'image';

    protected int $version = 1;
}
```

| Property | Default | Purpose |
| --- | --- | --- |
| `$title` | Derived from the type (`ImageBlock` → "Image") | The block's name in the menu and in its toolbar |
| `$description` | `''` | A line under the title, in the block menu |
| `$icon` | `'square'` | The block's icon, a [Lucide](https://lucide.dev) name among those the admin bundles |
| `$version` | `1` | The version of the content schema, saved with each block |

The block's type, saved in the `type` column, comes from the class name: `QuoteBlock` gives `quote`, `TwoColumnsBlock` gives `two-columns`. It also names the block's view on the site. Do not rename the class of a block that is already in use: the saved blocks would keep the old type.

The admin bundles a limited set of icons. For a block, choose among `pilcrow`, `type`, `image`, `images`, `quote`, `columns`, `video`, `list`, `link`, `layout-grid`, and `square`, or among those of modules (`file-text`, `map-pin`, `star`, `calendar`, and so on). An unknown icon is displayed as `file-text`.

The version is saved in the `schema_version` column of each block. Increase it when you change the shape of a block's content: by reading `$block->schema_version`, you will know which blocks were saved with the old shape.

### The Block Form

The `form()` method returns the block's fields, using the same classes as a module's form:

```php
use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Text;

class ImageBlock extends Block
{
    protected string $title = 'Image';

    protected string $description = 'Photo with caption';

    protected string $icon = 'image';

    public function form(): array
    {
        return [
            Image::make('image')->label('Image')->required(),
            Text::make('alt')->label('Alt Text')->translatable(),
            Text::make('caption')->label('Caption')->translatable(),
        ];
    }
}
```

Each field keeps its usual options: `required()`, `rules()`, `note()`, `placeholder()`, `default()`, `visibleWhen()`, and so on. The default value fills the field when the editor inserts a new block. A conditional field depends on another field of the same block (see [Conditional Fields](/docs/conditional-fields)).

A translatable field keeps one value per language in the block's content. Unlike a module's fields, there is nothing to declare on the model.

> [!WARNING]
> A block cannot contain a `Blocks` field or a `Slug` field: AdminPHP throws a `LogicException` as soon as it reads the block's fields.

### Fields in the Sidebar

Fields marked `inSidebar()` are not displayed in the block itself, but in the form's sidebar, in a "Block: Image" card that appears when the block is selected. Keep them for settings that would clutter the page, such as an alt text:

```php
public function form(): array
{
    return [
        Image::make('image')->label('Image')->required(),
        Text::make('alt')->label('Alt Text')->translatable()->inSidebar(),
        Text::make('caption')->label('Caption')->translatable(),
    ];
}
```

## Adding Blocks to a Module

### The Blocks Field

A `Blocks` field opens a block area in a module's form. It offers the [default blocks](#the-default-blocks), or those listed by its `allow()` method, in menu order:

```php
use AdminPhp\Fields\Blocks;
use AdminPhp\Fields\Text;
use App\AdminPhp\Blocks\GalleryBlock;

public function form(): array
{
    return [
        Text::make('title')->label('Title')->translatable()->required(),
        Blocks::make('content')->label('Content')->allow([
            ...Blocks::DEFAULTS,
            GalleryBlock::class,
        ]),
    ];
}
```

`Blocks::DEFAULTS` contains the three default blocks. Leave it out to offer only yours. With `required()`, the content must have at least one block. Each block is validated with the rules of its own fields.

A `Blocks` field cannot be translatable: `translatable()` throws a `LogicException`. Translate the fields of its blocks instead.

### The HasBlocks Trait

Blocks are not saved in a column of the model, but in the `adminphp_blocks` table. The model therefore needs no column; it needs the `HasBlocks` trait, which gives it the `blocks()` relation and the `renderBlocks()` method:

```php
namespace App\Models;

use AdminPhp\Concerns\HasBlocks;
use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasBlocks;
    use HasPublication;
    use HasUlids;
}
```

The module generator adds it with the `--blocks` option:

```bash
php artisan adminphp:make:module Project --blocks
```

> [!NOTE]
> The blocks table links each block to its content with a ULID identifier. The model must therefore have ULID keys (`HasUlids`), like those created by `adminphp:make:module`.

When content is permanently deleted, its blocks are deleted with it. Content moved to the trash keeps its blocks.

### Multiple Block Areas

A model may have several `Blocks` fields, each with its own allowed blocks. The field's name is saved in the `editor_name` column of each block:

```php
Blocks::make('content')->label('Content')->allow([TextBlock::class, ImageBlock::class, QuoteBlock::class]),
Blocks::make('sidebar')->label('Sidebar')->allow([QuoteBlock::class]),
```

On the site, name the area to display: `$project->renderBlocks('sidebar')` (see [The renderBlocks Method](#the-renderblocks-method)).

## Editing Blocks in the Admin

### Inserting a Block

The last line of the area, "Write here, or type / to choose a block", takes text directly: it becomes a new paragraph. Typing `/` opens the menu of allowed blocks, each with its icon, title, and description, followed by the shapes of the text, such as a heading or a list. The "+" button in the margin opens the same menu.

Typing filters the menu: `/image` keeps only the blocks whose title, description, or type contains "image", ignoring accents. The ↑ and ↓ arrows move through the menu, Enter inserts the chosen block, and Esc closes the menu.

Between two blocks, and above the first one, a "+" button ("Insert a block here") appears on hover. It opens the menu of blocks, with its own "Search for a block" field.

A new block receives the default values of its fields, and its first field takes focus.

### Selecting, Moving, and Deleting

Clicking or typing in a block selects it. A handle then appears in the margin: drag it to move the block, or click it for its actions, "Move up", "Move down", "Duplicate", and "Delete".

A duplicated block is inserted right below the original, with a copy of its content. A deleted block disappears at once, without a confirmation: the message "“Image” block deleted" offers "Undo", as does ⌘Z (Ctrl + Z).

A block whose type is no longer in `allow()` displays "Unknown block type: quote" instead of its fields, and saving is refused as long as it remains. Delete it, or put its type back in `allow()`.

### Keyboard Shortcuts

In a selected block:

| Shortcut | Action |
| --- | --- |
| ⌘ + Shift + D (Ctrl + Shift + D) | Duplicate the block |
| Alt + Shift + ↑ | Move the block up |
| Alt + Shift + ↓ | Move the block down |
| ⌘ + Shift + ⌫ (Ctrl + Shift + ⌫) | Delete the block |
| Esc | Leave the block |

## Displaying Blocks on the Site

### The renderBlocks Method

`renderBlocks()` returns the HTML of a content's blocks, in order, each rendered by the view of its type. The result is an `HtmlString`: display it with `{{ }}`, it is not escaped.

```blade
<article>
    <h1>{{ $project->title }}</h1>

    {{ $project->renderBlocks() }}
</article>
```

With no argument, the method renders the blocks of all the content's areas. When the model has several `Blocks` fields, pass the name of the one to display:

```blade
<main>{{ $project->renderBlocks('content') }}</main>

<aside>{{ $project->renderBlocks('sidebar') }}</aside>
```

In the [preview](/docs/preview), `renderBlocks()` renders the form's blocks, even those that are not saved yet.

### Block Views

Each block type has its view in `resources/views/blocks`, created by the generator and named after its type: `blocks/quote.blade.php` for `QuoteBlock`, `blocks/two-columns.blade.php` for `TwoColumnsBlock`. The view receives the block in `$block` (an `AdminPhp\Models\Block` model) and the content that displays it in `$item`:

```blade
{{-- resources/views/blocks/quote.blade.php --}}
<blockquote class="quote">
    <p>{{ $block->translated('text') }}</p>
    <footer>{{ $item->title }}</footer>
</blockquote>
```

The views folder is set with the `blocks.views` key of `config/adminphp.php`. With `site.blocks`, the `quote` block is rendered by `resources/views/site/blocks/quote.blade.php`:

```php
'blocks' => [
    'views' => 'site.blocks',
],
```

### Preparing Data for the View

When a view needs more than the fields of its block, such as a query, a computed value, or data to reshape, prepare it in PHP with the `viewData()` method of the block class. The array it returns is added to the variables of the view, next to `$block` and `$item`:

```php
namespace App\AdminPhp\Blocks;

use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Text;
use AdminPhp\Models\Block as BlockModel;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

class LatestProjectsBlock extends Block
{
    public function form(): array
    {
        return [
            Text::make('title')->label('Title')->translatable(),
            Text::make('count')->label('Number of projects')->number(min: 1, max: 12)->default(3),
        ];
    }

    public function viewData(BlockModel $block, Model $item): array
    {
        return [
            'projects' => Project::query()
                ->published()
                ->latest('published_at')
                ->take((int) $block->translated('count') ?: 3)
                ->get(),
        ];
    }
}
```

The view then only displays:

```blade
{{-- resources/views/blocks/latest-projects.blade.php --}}
<section>
    <h2>{{ $block->translated('title') }}</h2>

    @foreach ($projects as $project)
        <a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a>
    @endforeach
</section>
```

`viewData()` is also called in the [preview](/docs/preview), with the unsaved values of the form. `$block` and `$item` cannot be replaced: a key with one of these names is ignored.

### Overriding a Block Type's View

The second argument of `renderBlocks()` gives other views per block type, for a place that displays them differently. The other types keep their usual view:

```blade
{{ $project->renderBlocks('sidebar', ['quote' => 'blocks.quote-small']) }}
```

To override a view while keeping all the areas, pass `null` as the field name: `$project->renderBlocks(null, ['image' => 'blocks.image-wide'])`.

### A Missing View

Without a view of your own, a default block uses that of the package. Any other block whose view does not exist yet does not break the page. While `APP_DEBUG` is enabled, it is replaced by a red frame that shows the file to create: "Block "gallery" has no view: create resources/views/blocks/gallery.blade.php". In production, with `APP_DEBUG=false`, it displays nothing.

## Reading a Block's Content

A block's content is stored in its `content` attribute, an array indexed by field name. The `AdminPhp\Models\Block` model offers methods to read it without worrying about the shape of the values:

| Method | Returns |
| --- | --- |
| `translated($field, $locale = null)` | A field's value, in the requested language for a translated field |
| `richText($field, $locale = null)` | The HTML of a `RichText` field, as an `HtmlString` |
| `media($field)` | The `Media` of an `Image` field, or `null` |
| `files($field)` | The `Media` models of a `Files` field, in order |
| `related($field, $onlyPublished = true)` | The content chosen in a `Browser` field, in order |

### Translated Fields

`translated()` returns the value of a translated field in the application's current language, otherwise in the default language (the first of `adminphp.locales`), otherwise in the first language that is filled in. An empty value gives `null`. The value of a non-translated field (a text, a boolean, a list) is returned as is:

```blade
<figcaption>{{ $block->translated('caption') }}</figcaption>
```

Pass a language as the second argument to force it:

```blade
<p lang="en">{{ $block->translated('caption', 'en') }}</p>
```

### Rich Text

`richText()` renders a translated `RichText` field of the block as HTML, with each text escaped and only safe links kept. The language is chosen as with `translated()`:

```blade
{{-- resources/views/blocks/text.blade.php --}}
<div class="prose">{{ $block->richText('body') }}</div>
```

For a non-translated `RichText` field, pass its value to the `<x-adminphp::rich-text>` component:

```blade
<x-adminphp::rich-text :content="$block->content['body'] ?? null" class="prose" />
```

See [Rich Text](/docs/rich-text) for the details of the rendering.

### Images

`media()` returns the media chosen in an `Image` field, or `null` if the field is empty or the media has been deleted. Pass it to the responsive image component, which displays nothing for `null`:

```blade
{{-- resources/views/blocks/image.blade.php --}}
<figure>
    <x-adminphp::image :media="$block->media('image')" :alt="$block->translated('alt')" sizes="(min-width: 1024px) 960px, 100vw" />

    @if ($caption = $block->translated('caption'))
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
```

See [Responsive Images](/docs/images).

### Documents

`files()` returns the media of a `Files` field, in the order chosen by the editor, without those deleted since:

```blade
<ul>
    @foreach ($block->files('documents') as $file)
        <li><a href="{{ $file->url() }}" download>{{ $file->name }}</a></li>
    @endforeach
</ul>
```

See [Documents](/docs/documents).

### Related Content

`related()` returns the content chosen in a `Browser` field of the block, in order. Only the content the site can show is kept; pass `false` as the second argument to get all of it:

```blade
@foreach ($block->related('projects') as $project)
    <a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a>
@endforeach
```

See [Related Content](/docs/relations).

## Querying Blocks

The `blocks()` relation of the `HasBlocks` trait gives a content's blocks, all areas combined, sorted by position. It is an ordinary Eloquent relation: eager load it for a list of content, and filter it by area with the `editor_name` column:

```php
$projects = Project::query()->published()->with('blocks')->get();

$quotes = $project->blocks->where('editor_name', 'content')->where('type', 'quote');
```

The `AdminPhp\Models\Block` model can also be queried directly, for example to find the content that uses a block type. Its `blockable` relation leads to the content:

```php
use AdminPhp\Models\Block;

$projects = Block::query()
    ->where('type', 'gallery')
    ->with('blockable')
    ->get()
    ->pluck('blockable')
    ->unique();
```

| Column | Content |
| --- | --- |
| `type` | The block's type (`quote`) |
| `editor_name` | The name of the `Blocks` field (`content`) |
| `position` | The position in the area, starting at 0 |
| `schema_version` | The block's `$version` at its last save |
| `content` | The field values, by field name |

> [!NOTE]
> Two classes share the name `Block`: `AdminPhp\Blocks\Block`, which your block definitions extend, and `AdminPhp\Models\Block`, the Eloquent model of saved blocks that your views receive.
