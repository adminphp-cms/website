# Documents

- [Introduction](#introduction)
- [The Files Field](#the-files-field)
    - [Column and Cast](#column-and-cast)
    - [Validation](#validation)
- [Displaying Documents](#displaying-documents)
    - [In the Chosen Order](#in-the-chosen-order)
    - [In a Block](#in-a-block)
- [File Information](#file-information)
- [File Types](#file-types)

## Introduction

A project has its PDF brochure, a call for tenders has its attachments, and a page has its forms to download. The `Files` field attaches documents from the [media library](/docs/media-library) to an item, in the order chosen by the editor.

## The Files Field

```php
use AdminPhp\Fields\Files;

Files::make('documents')->label('Documents')->max(3),
```

The editor picks files from the media library, or uploads new ones, then puts them in order. `max()` limits how many files may be attached.

### Column and Cast

The field stores a list of media identifiers. On a module, the column is a `json` column, cast to `array`:

```php
$table->json('documents')->nullable();
```

```php
protected function casts(): array
{
    return ['documents' => 'array'];
}
```

In a block or in the settings, the list is stored along with the rest of the content.

### Validation

Each identifier must belong to an existing file of the media library, without duplicates, and the list may not exceed `max()`. `required()` demands at least one file.

## Displaying Documents

### In the Chosen Order

`Media::findInOrder()` loads the media in a single query, in the order of the list. A file deleted in the meantime is ignored.

```blade
@php($documents = AdminPhp\Models\Media::findInOrder($project->documents))

@if ($documents->isNotEmpty())
    <ul>
        @foreach ($documents as $file)
            <li>
                <a href="{{ $file->url() }}" download>{{ $file->name }}</a>
                ({{ strtoupper($file->extension()) }}, {{ Number::fileSize($file->size) }})
            </li>
        @endforeach
    </ul>
@endif
```

### In a Block

```php
class DownloadsBlock extends Block
{
    protected string $title = 'Downloads';

    protected string $icon = 'file-text';

    public function form(): array
    {
        return [
            Text::make('title')->translatable(),
            Files::make('files')->required(),
        ];
    }
}
```

```blade
{{-- resources/views/blocks/downloads.blade.php --}}
<ul>
    @foreach ($block->files('files') as $file)
        <li><a href="{{ $file->url() }}" download>{{ $file->name }}</a></li>
    @endforeach
</ul>
```

## File Information

| Member | Returns |
| --- | --- |
| `$file->url()` | The public URL of the file |
| `$file->name` | The name of the uploaded file, meant for people |
| `$file->extension()` | The extension, in lowercase (`pdf`) |
| `$file->mime_type` | The MIME type |
| `$file->size` | The size in bytes |
| `$file->isImage()` | Whether the file is an image |

## File Types

The accepted documents are those listed in `adminphp.media.document_mimes`: by default, PDF, Word, Excel, PowerPoint, OpenDocument, text, CSV, and ZIP. The maximum size is `adminphp.media.max_size`, in kilobytes. See [Configuration](/docs/configuration).
