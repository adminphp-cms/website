# Traductions

- [Introduction](#introduction)
- [Langues des contenus](#langues-des-contenus)
- [Rendre un modèle traduisible](#rendre-un-modele-traduisible)
- [Champs traduits](#champs-traduits)
    - [Champs qui se traduisent](#champs-qui-se-traduisent)
    - [Langue par défaut obligatoire](#langue-par-defaut-obligatoire)
    - [Adresses traduites](#adresses-traduites)
    - [Blocs et répéteurs](#blocs-et-repeteurs)
- [Dans l’admin](#dans-ladmin)
- [Sur le site](#sur-le-site)

## Introduction

AdminPHP sépare deux langues : celle de l’admin, que lisent les éditeurs (voir [Langue de l’admin](/docs/admin-language)), et celles des contenus, que lit le public. Cette page traite des secondes : un même article en français et en anglais, édité dans un seul formulaire.

Les traductions reposent sur [spatie/laravel-translatable](https://github.com/spatie/laravel-translatable) : chaque champ traduit est une colonne JSON avec une valeur par langue.

## Langues des contenus

Les langues se déclarent dans `config/adminphp.php`. La première est la langue par défaut :

```php
'locales' => ['fr', 'en'],
```

## Rendre un modèle traduisible

Le modèle utilise le trait `HasTranslations` et liste ses attributs traduits ; leurs colonnes sont en `json` :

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

Le générateur le fait pour vous avec `--translatable` :

```bash
php artisan adminphp:make:module Project --translatable
```

> [!WARNING]
> Un champ marqué `translatable()` sur un modèle sans `HasTranslations` lève une exception à l’enregistrement : AdminPHP refuse d’écrire un tableau de langues dans une colonne simple.

## Champs traduits

```php
Text::make('title')->translatable()->required(),
Text::make('lead')->multiline()->translatable(),
RichText::make('body')->translatable(),
Slug::make('slug')->from('title')->translatable(),
```

### Champs qui se traduisent

Seuls `Text`, `RichText` et `Slug` se traduisent. Les choix, interrupteurs, dates, images, fichiers et liens ont la même valeur dans toutes les langues. Pour une image, traduisez son texte alternatif et sa légende, dans des champs voisins.

### Langue par défaut obligatoire

`required()` sur un champ traduit n’exige que la langue par défaut. Les autres langues peuvent attendre leur traduction ; les règles de `rules()` s’appliquent à chaque langue remplie.

### Adresses traduites

Un `Slug` traduit a une adresse par langue, faite à partir du champ source dans cette langue, et unique dans sa langue :

```php
Slug::make('slug')->from('title')->translatable(),
```

```php
$project = Project::query()->published()
    ->where('slug->'.app()->getLocale(), $slug)
    ->firstOrFail();
```

### Blocs et répéteurs

Un champ `Blocks` ne se traduit pas lui-même : ce sont les champs de ses blocs qui le sont. Les blocs, leur ordre et leurs images sont communs à toutes les langues, et chaque texte a sa traduction. Il en va de même des lignes d’un répéteur.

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

## Dans l’admin

Avec plusieurs langues, l’en-tête du formulaire montre un sélecteur de langue. Les champs traduits affichent la langue en cours, et les autres champs restent les mêmes.

Une langue dont un champ traduit est vide porte un point d’avertissement, avec l’indication « Traduction incomplète » : l’éditeur voit tout de suite ce qui reste à traduire, blocs compris. Les champs cachés par une [condition](/docs/conditional-fields) ne comptent pas.

## Sur le site

Un attribut traduit se lit dans la langue de l’application, avec le repli de spatie/laravel-translatable sur la langue de repli :

```blade
<h1>{{ $project->title }}</h1>
```

Pour une langue précise, ou pour toutes :

```php
$project->getTranslation('title', 'en');
$project->getTranslations('title'); // ['fr' => '…', 'en' => '…']
```

Dans un bloc, `translated()` rend la valeur dans la langue de l’application, sinon dans la langue par défaut, sinon dans la première langue remplie ; `richText()` fait de même pour un texte riche :

```blade
<blockquote>{{ $block->translated('quote') }}</blockquote>
<div>{{ $block->richText('body') }}</div>
<div>{{ $block->richText('body', 'en') }}</div>
```

Les valeurs traduites d’un répéteur ou des réglages se lisent avec le même repli grâce à `translate()` :

```php
use AdminPhp\AdminPhp;

app(AdminPhp::class)->translate($item['question']);
```
