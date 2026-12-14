# Translations

- [Introduction](#introduction)
- [Content Languages](#content-languages)
- [Making a Model Translatable](#making-a-model-translatable)
- [Translated Fields](#translated-fields)
    - [Fields That Can Be Translated](#fields-that-can-be-translated)
    - [Default Language Required](#default-language-required)
    - [Translated Addresses](#translated-addresses)
    - [Blocks and Repeaters](#blocks-and-repeaters)
- [In the Admin](#in-the-admin)
- [On the Site](#on-the-site)

## Introduction

AdminPHP separates two kinds of languages: the admin language, which editors read (see [Admin Language](/docs/admin-language)), and the content languages, which the public reads. This page covers the latter: the same article in English and French, edited in a single form.

Translations are built on [spatie/laravel-translatable](https://github.com/spatie/laravel-translatable): each translated field is a JSON column with one value per language.

## Content Languages

Languages are declared in `config/adminphp.php`. The first one is the default language:

```php
'locales' => ['en', 'fr'],
```

## Making a Model Translatable

The model uses the `HasTranslations` trait and lists its translated attributes. Their columns are of type `json`:

```php
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'lead', 'body', 'slug'];
}
```

```php
Schema::create('projects', function (Blueprint $table) {
    $table->ulid('id')->primary();
    $table->json('title');
    $table->json('lead')->nullable();
    $table->json('body')->nullable();
    $table->json('slug');
    // …
});
```

The generator does this for you with `--translatable`:

```bash
php artisan adminphp:make:module Project --translatable
```

> [!WARNING]
> A field marked `translatable()` on a model without `HasTranslations` throws an exception on save: AdminPHP refuses to write an array of languages into a plain column.

## Translated Fields

```php
Text::make('title')->translatable()->required(),
Text::make('lead')->multiline()->translatable(),
RichText::make('body')->translatable(),
Slug::make('slug')->from('title')->translatable(),
```

### Fields That Can Be Translated

Only `Text`, `RichText`, and `Slug` can be translated. Choices, toggles, dates, images, files, and links have the same value in all languages. For an image, translate its alternative text and its caption in neighboring fields.

### Default Language Required

`required()` on a translated field requires only the default language. The other languages can wait for their translation. The rules in `rules()` apply to every language that is filled in.

### Translated Addresses

A translated `Slug` has one address per language, built from the source field in that language, and unique within its language:

```php
Slug::make('slug')->from('title')->translatable(),
```

```php
$project = Project::query()->published()
    ->where('slug->'.app()->getLocale(), $slug)
    ->firstOrFail();
```

### Blocks and Repeaters

A `Blocks` field does not translate itself: it is the fields of its blocks that are translated. The blocks, their order, and their images are shared by all languages, and each text has its translation. The same goes for the rows of a repeater.

```php
class QuoteBlock extends Block
{
    public function form(): array
    {
        return [
            Text::make('quote')->multiline()->translatable()->required(),
            Text::make('author'),
        ];
    }
}
```

## In the Admin

With several languages, the form header shows a language selector. Translated fields display the current language, and the other fields stay the same.

A language in which a translated field is empty carries a warning dot, with the label "Incomplete translation": the editor immediately sees what is left to translate, blocks included. Fields hidden by a [condition](/docs/conditional-fields) do not count.

## On the Site

A translated attribute is read in the application's language, with the spatie/laravel-translatable fallback to the fallback language:

```blade
<h1>{{ $project->title }}</h1>
```

For a specific language, or for all of them:

```php
$project->getTranslation('title', 'fr');
$project->getTranslations('title'); // ['en' => '…', 'fr' => '…']
```

In a block, `translated()` renders the value in the application's language, otherwise in the default language, otherwise in the first language that is filled in. `richText()` does the same for rich text:

```blade
<blockquote>{{ $block->translated('quote') }}</blockquote>
<div>{{ $block->richText('body') }}</div>
<div>{{ $block->richText('body', 'fr') }}</div>
```

The translated values of a repeater or of the settings are read with the same fallback through `translate()`:

```php
use AdminPhp\AdminPhp;

app(AdminPhp::class)->translate($item['question']);
```
