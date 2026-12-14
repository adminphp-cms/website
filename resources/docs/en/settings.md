# Settings

- [Introduction](#introduction)
- [Declaring Settings](#declaring-settings)
    - [The Settings Class](#the-settings-class)
    - [Registering the Class](#registering-the-class)
    - [Title and Description](#title-and-description)
- [Supported Fields](#supported-fields)
    - [Default Values](#default-values)
    - [Validation](#validation)
- [Reading Settings](#reading-settings)
    - [Translated Settings](#translated-settings)
    - [Repeaters](#repeaters)
    - [Images, Files, and Links](#images-files-and-links)
    - [Rich Text](#rich-text)
- [Storage and Loading](#storage-and-loading)
- [Who Can Edit Settings](#who-can-edit-settings)
- [Settings or Singleton](#settings-or-singleton)

## Introduction

Settings are the values of the whole site: its name, its tagline, its logo, the contact email, the links to social networks. Administrators edit them on the "Settings" page of the admin, and your code reads them anywhere: in a controller, a Blade view, a component.

Settings are declared like a module's form, with the same [fields](/docs/fields). They are saved immediately, with no draft, publication, or history.

## Declaring Settings

### The Settings Class

Create a class that extends `AdminPhp\Settings\Settings` and describe its fields in `form()`. Each field becomes a setting, named after the field's name:

```php
namespace App\AdminPhp\Settings;

use AdminPhp\Fields\Image;
use AdminPhp\Fields\Repeater;
use AdminPhp\Fields\Text;
use AdminPhp\Fields\Toggle;
use AdminPhp\Settings\Settings;

class SiteSettings extends Settings
{
    public function form(): array
    {
        return [
            Text::make('site_name')->label('Site Name')->required(),
            Text::make('tagline')->label('Tagline')->translatable(),
            Image::make('logo')->label('Logo'),
            Text::make('contact_email')->label('Contact Email')->email(),
            Toggle::make('maintenance')->label('Site Under Maintenance'),
            Repeater::make('social_links')->label('Social Networks')->fields([
                Text::make('label')->label('Name')->required(),
                Text::make('url')->label('URL')->url()->required(),
            ]),
        ];
    }
}
```

A site has only one settings form: gather all the global values in this class.

### Registering the Class

Declare the class when the application boots with `registerSettings()`, for example in the `boot()` method of your `AppServiceProvider`. The "Settings" page then appears in the admin menu, under "Administration":

```php
use AdminPhp\AdminPhp;
use App\AdminPhp\Settings\SiteSettings;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->registerSettings(SiteSettings::class);
}
```

As long as no class is registered, the admin has no "Settings" page, and its API responds with `404`. Passing `null` removes a class registered earlier:

```php
$adminPhp->registerSettings(null);
```

### Title and Description

By default, the page is called "Settings", in the [admin language](/docs/admin-language). Change its title with the `$title` property, and add a sentence under the title with `$description`:

```php
class SiteSettings extends Settings
{
    protected string $title = 'Site Settings';

    protected string $description = 'The information displayed on every page.';

    // ...
}
```

## Supported Fields

Settings accept the fields that save a value: `Text` (and its email, URL, phone, and number variants), `RichText`, `Select`, `Toggle`, `Date`, `Image`, `Files`, `Browser`, and `Repeater`. Their options apply as in a module: `label()`, `note()`, `placeholder()`, `default()`, `translatable()`, [conditional fields](/docs/conditional-fields), and so on.

Two fields only make sense on a model and are rejected: `Blocks`, which saves its blocks in a separate table, and `Slug`, which computes an address when content is saved. Reading the form for the first time then throws a `LogicException`:

```text
Setting [content] cannot be a Blocks field.
```

### Default Values

A setting that has never been saved takes the `default()` value of its field, in the admin as well as on the site. For a translated field, a string given to `default()` is the value of the default language:

```php
Text::make('site_name')->label('Site Name')->default('Atelier Morel'),
Text::make('tagline')->label('Tagline')->translatable()->default('Architecture and heritage'),
Toggle::make('maintenance')->label('Site Under Maintenance')->default(false),
```

### Validation

Each field validates its value, as in a module: `required()`, the type of a text, `rules()`, and `messages()`. A closure given to `rules()` receives `null`, since settings are not content:

```php
use Illuminate\Database\Eloquent\Model;

Text::make('phone')
    ->label('Phone')
    ->tel()
    ->rules(fn (?Model $item) => ['regex:/^\+33/'])
    ->messages(['regex' => 'Enter a number in international format.']),
```

Checks that involve several fields together go in `validateTogether()`, which returns the errors by field name. It is called only once each field is valid:

```php
public function validateTogether(array $values, ?Model $item): array
{
    if (($values['maintenance'] ?? false) && blank($values['contact_email'] ?? null)) {
        return ['contact_email' => 'Enter a contact email during maintenance.'];
    }

    return [];
}
```

> [!NOTE]
> Only the settings present in the request are validated and saved: a missing setting keeps its value. In `validateTogether()`, check that a value is there before comparing it.

The [Validation](/docs/validation) page details the rules.

## Reading Settings

Read a setting with the `setting()` method of `AdminPhp`, passing it the field's name:

```php
use AdminPhp\AdminPhp;

$siteName = app(AdminPhp::class)->setting('site_name');
```

The second argument is the value returned when the setting is empty and its field has no `default()`:

```php
$email = app(AdminPhp::class)->setting('contact_email', 'contact@atelier-morel.fr');
```

In a Blade view:

```blade
@php($adminPhp = app(\AdminPhp\AdminPhp::class))

<footer>
    <p>{{ $adminPhp->setting('site_name') }}</p>

    @if ($adminPhp->setting('maintenance'))
        <p>The site is under maintenance.</p>
    @endif
</footer>
```

### Translated Settings

A `translatable()` setting is read in the application's current language. If that translation is empty, `setting()` returns the one in the default language, the first of `locales` in `config/adminphp.php`. Request another language with the `locale` argument:

```php
$adminPhp = app(AdminPhp::class);

$adminPhp->setting('tagline');                // Current language, otherwise default language
$adminPhp->setting('tagline', locale: 'fr');  // French, otherwise default language
```

### Repeaters

A `Repeater` setting is read as a list of rows. Each row is an array of its fields' values, with an `id`:

```blade
@foreach (app(\AdminPhp\AdminPhp::class)->setting('social_links', []) as $link)
    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
@endforeach
```

A translated field in a row keeps all its languages (`['fr' => …, 'en' => …]`). Pick the right one with `translate()`, which takes the current language, otherwise the default language, otherwise the first one filled in:

```php
$label = app(AdminPhp::class)->translate($link['label']);
```

### Images, Files, and Links

An `Image` field saves the identifier of its media, and a `Files` field the list of identifiers, in the chosen order. Load them with the `Media` model:

```php
use AdminPhp\AdminPhp;
use AdminPhp\Models\Media;

$logo = Media::query()->find(app(AdminPhp::class)->setting('logo'));
$documents = Media::findInOrder(app(AdminPhp::class)->setting('documents'));
```

```blade
<x-adminphp::image :media="$logo" sizes="200px" alt="Atelier Morel" />
```

An image or a file chosen in the settings counts as used: the media library refuses to delete it as long as it appears there.

A `Browser` field saves a list of references (`[['type' => 'project', 'id' => '01J…'], …]`). `Related::resolve()` loads the matching content, in the chosen order, leaving out content that is not live:

```php
use AdminPhp\Models\Related;

$featuredProjects = Related::resolve(app(AdminPhp::class)->setting('featured_projects', []));
```

Pass `false` as the second argument to keep offline content as well.

### Rich Text

A `RichText` field saves the JSON document of its editor. Display it with the `<x-adminphp::rich-text>` component, which escapes every text and keeps only safe links (see [Rich Text](/docs/rich-text)):

```blade
<x-adminphp::rich-text :content="app(\AdminPhp\AdminPhp::class)->setting('footer_text')" class="prose" />
```

## Storage and Loading

Settings are stored in the `adminphp_settings` table (with the `table_prefix` from the configuration), one row per setting: its key, the field name, and its value as JSON. A translated setting keeps one value per language. The matching Eloquent model is `AdminPhp\Models\Setting`.

`AdminPhp\Settings\SettingsStore` reads and writes these values. It loads all the settings in a single SQL query the first time a setting is read, then keeps them until the end of the HTTP request: reading ten settings in a page costs only one query. There is no other cache: a change made in the admin shows on the site at the next request.

`setting()` goes through this store. You may also use it directly:

```php
use AdminPhp\Settings\SettingsStore;

$siteName = app(SettingsStore::class)->get('site_name', 'Atelier Morel');
$tagline = app(SettingsStore::class)->get('tagline', locale: 'fr');

$stored = app(SettingsStore::class)->all(); // The saved values, by key
```

`all()` returns the values as saved: without default values, and with all the languages of a translated setting.

## Who Can Edit Settings

Only administrators see the "Settings" page and can save it. Editors do not see it in the menu, and the API responds to them with `403`. The rule is the `AdminPhp::MANAGE_SETTINGS` capability (see [Users and Roles](/docs/users)).

In the admin, save with the "Save" button or with ⌘/Ctrl+S. The "Unsaved changes" badge signals a modified form, and the admin asks for confirmation before you leave the page. When the site has several languages and the form has translated fields, a selector chooses the input language.

Settings have no [editing lock](/docs/locks): if two administrators edit them at the same time, the last save wins for the fields it sends.

## Settings or Singleton

Settings suit global values that rarely change and do not need to be reviewed before going live. For unique editorial content, such as the home page, prefer a [singleton](/docs/singletons): it has blocks, a draft, a preview, and a version history.
