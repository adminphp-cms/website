# Admin Language

- [Introduction](#introduction)
- [Choosing the Language](#choosing-the-language)
- [What Is Translated](#what-is-translated)
- [Changing a Text](#changing-a-text)
- [Adding a Language](#adding-a-language)
- [Content Languages](#content-languages)

## Introduction

The admin ships in English and French. Its language, the one editors read, is independent of the content languages, the ones the public reads: a French-speaking team can edit a site in German and Italian.

## Choosing the Language

The admin speaks the application's language (`APP_LOCALE`), unless `ADMINPHP_LOCALE` sets another one:

```dotenv
ADMINPHP_LOCALE=fr
```

This is the `locale` key of `config/adminphp.php`:

```php
'locale' => env('ADMINPHP_LOCALE'),
```

The language applies to the whole admin and to all its users.

## What Is Translated

The package's translation files cover:

- the admin screens: menus, buttons, listings, forms, media library, dashboard;
- the API messages: refusals, errors, confirmations;
- the invitation and password reset emails;
- the messages of the Artisan commands.

What you write yourself stays as it is: field labels (`label()`), module and block titles, help text (`note()`), custom validation messages. Write them in your team's language.

> [!NOTE]
> Standard validation errors ("The title field is required") come from Laravel's translations, in the application's language. Install Laravel's translations for your language (for example `lang/fr/validation.php` for French) to get them in that language.

## Changing a Text

Publish the translation files:

```bash
php artisan vendor:publish --tag=adminphp-lang
```

They arrive in `lang/vendor/adminphp/{language}`, one file per part of the admin (`common.php`, `form.php`, `listing.php`, `media.php`...). Change a line: it replaces the package's line.

```php
// lang/vendor/adminphp/en/form.php
return [
    // ...
    'new_item' => 'New record',
];
```

Keep only the lines you change if you want to benefit from the fixes in later versions for the others.

## Adding a Language

Copy the published English folder under the language code, translate it, and choose that language:

```bash
cp -R lang/vendor/adminphp/en lang/vendor/adminphp/de
```

```dotenv
ADMINPHP_LOCALE=de
```

A missing line is shown in English in the admin. A complete translation is welcome in the package: see the [contribution guide](/docs/contributions).

## Content Languages

The languages in which content is translated are a different setting, `locales` in `config/adminphp.php`. See [Translations](/docs/translations).
