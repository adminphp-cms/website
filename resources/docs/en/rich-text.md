# Rich Text

- [Introduction](#introduction)
- [The RichText Field](#the-richtext-field)
    - [Toolbar](#toolbar)
    - [Column and Cast](#column-and-cast)
- [Displaying Rich Text](#displaying-rich-text)
    - [The rich-text Component](#the-rich-text-component)
    - [In a Block](#in-a-block)
    - [From Code](#from-code)
- [The Generated HTML](#the-generated-html)
- [Security](#security)
- [Styling](#styling)

## Introduction

Rich text is text formatted by the editor: headings, bold, lists, quotes, links. AdminPHP stores it as JSON, the editor's document (Tiptap), and not as HTML. The site turns it into HTML when it displays it, with a renderer that escapes every text and keeps only what the editor can produce.

## The RichText Field

```php
use AdminPhp\Fields\RichText;

RichText::make('body')->label('Text')->translatable(),
```

### Toolbar

By default, the toolbar offers every tool. `toolbar()` reduces it, for example for a short introduction:

```php
RichText::make('intro')->toolbar(['bold', 'italic', 'link']),
```

The tools are `history`, `heading`, `bold`, `italic`, `underline`, `strike`, `code`, `bulletList`, `orderedList`, `blockquote`, `link`, and `horizontalRule`. An unknown name throws an exception.

### Column and Cast

On a module, the column is a `json`. Cast it to `array`, or list it in `$translatable` if the field is translated:

```php
$table->json('body')->nullable();
```

```php
protected function casts(): array
{
    return ['body' => 'array'];
}
```

## Displaying Rich Text

### The rich-text Component

`<x-adminphp::rich-text>` takes the stored document, already in the right language, and renders its HTML in a `div` that receives your attributes. It displays nothing for an empty text.

```blade
<x-adminphp::rich-text :content="$article->body" class="prose" />
```

### In a Block

A block gives the HTML of one of its rich texts, translated, with `richText()`:

```blade
{{-- resources/views/blocks/text.blade.php --}}
<div class="prose">{{ $block->richText('body') }}</div>
```

Or, to go through the component:

```blade
<x-adminphp::rich-text :content="$block->translated('body')" class="prose" />
```

### From Code

The rendering is done by `AdminPhp\RichTextRenderer`, which returns an `HtmlString`:

```php
use AdminPhp\RichTextRenderer;

$html = app(RichTextRenderer::class)->render($article->body);
```

This is useful for an RSS feed, an email, or an excerpt.

## The Generated HTML

| In the editor | HTML |
| --- | --- |
| Paragraph | `<p>` |
| Headings | `<h2>`, `<h3>` (levels are brought down to between 2 and 3) |
| Lists | `<ul>`, `<ol>`, `<li>` |
| Quote | `<blockquote>` |
| Divider | `<hr>` |
| Line break | `<br>` |
| Bold, italic, underline, strikethrough | `<strong>`, `<em>`, `<u>`, `<s>` |
| Code | `<code>` |
| Link | `<a href="…">`, with `rel="noopener"` to another site |

Headings start at level 2: level 1 remains the page's own.

## Security

- Every text is escaped: an editor cannot inject HTML.
- Only `http`, `https`, `mailto:`, `tel:`, relative (`/…`), or anchor (`#…`) links are rendered. A `javascript:` or `data:` link keeps only its text.
- An unknown element keeps its content, and unknown formatting is ignored.

## Styling

The generated HTML has no classes: style it from its container. With the Tailwind Typography plugin, the `prose` class is enough. Without it, target the elements:

```blade
<x-adminphp::rich-text
    :content="$article->body"
    class="space-y-4 [&_a]:underline [&_h2]:text-2xl [&_h2]:font-semibold [&_ul]:list-disc [&_ul]:pl-6"
/>
```
