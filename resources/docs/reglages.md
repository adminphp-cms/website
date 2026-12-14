# Réglages

- [Introduction](#introduction)
- [Déclarer les réglages](#declarer-les-reglages)
    - [La classe Settings](#la-classe-settings)
    - [Enregistrer la classe](#enregistrer-la-classe)
    - [Titre et description](#titre-et-description)
- [Champs pris en charge](#champs-pris-en-charge)
    - [Valeurs par défaut](#valeurs-par-defaut)
    - [Validation](#validation)
- [Lire les réglages](#lire-les-reglages)
    - [Réglages traduits](#reglages-traduits)
    - [Répéteurs](#repeteurs)
    - [Images, fichiers et liens](#images-fichiers-et-liens)
    - [Texte riche](#texte-riche)
- [Stockage et chargement](#stockage-et-chargement)
- [Qui peut modifier les réglages](#qui-peut-modifier-les-reglages)
- [Réglages ou page unique](#reglages-ou-page-unique)

## Introduction

Les réglages sont les valeurs du site entier : son nom, son slogan, son logo, l’e-mail de contact, les liens vers les réseaux sociaux. Les administrateurs les modifient sur la page « Réglages » de l’admin, et votre code les lit partout : dans un contrôleur, une vue Blade, un composant.

Les réglages se déclarent comme le formulaire d’un module, avec les mêmes [champs](/docs/champs). Ils sont enregistrés tout de suite, sans brouillon, sans publication ni historique.

## Déclarer les réglages

### La classe Settings

Créez une classe qui étend `AdminPhp\Settings\Settings` et décrivez ses champs dans `form()`. Chaque champ devient un réglage, nommé d’après le nom du champ :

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
            Text::make('site_name')->label('Nom du site')->required(),
            Text::make('tagline')->label('Slogan')->translatable(),
            Image::make('logo')->label('Logo'),
            Text::make('contact_email')->label('E-mail de contact')->email(),
            Toggle::make('maintenance')->label('Site en maintenance'),
            Repeater::make('social_links')->label('Réseaux sociaux')->fields([
                Text::make('label')->label('Nom')->required(),
                Text::make('url')->label('Adresse')->url()->required(),
            ]),
        ];
    }
}
```

Un site n’a qu’un formulaire de réglages : réunissez toutes les valeurs globales dans cette classe.

### Enregistrer la classe

Déclarez la classe au démarrage de l’application avec `registerSettings()`, par exemple dans la méthode `boot()` de votre `AppServiceProvider`. La page « Réglages » apparaît alors dans le menu de l’admin, sous « Administration » :

```php
use AdminPhp\AdminPhp;
use App\AdminPhp\Settings\SiteSettings;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->registerSettings(SiteSettings::class);
}
```

Tant qu’aucune classe n’est enregistrée, l’admin n’a pas de page « Réglages », et son API répond `404`. Passer `null` retire une classe enregistrée plus tôt :

```php
$adminPhp->registerSettings(null);
```

### Titre et description

La page s’appelle « Réglages » par défaut, dans la [langue de l’admin](/docs/langue). Changez son titre avec la propriété `$title`, et ajoutez une phrase sous le titre avec `$description` :

```php
class SiteSettings extends Settings
{
    protected string $title = 'Réglages du site';

    protected string $description = 'Les informations affichées sur toutes les pages.';

    // ...
}
```

## Champs pris en charge

Les réglages acceptent les champs qui enregistrent une valeur : `Text` (et ses variantes e-mail, URL, téléphone, nombre), `RichText`, `Select`, `Toggle`, `Date`, `Image`, `Files`, `Browser` et `Repeater`. Leurs options s’appliquent comme dans un module : `label()`, `note()`, `placeholder()`, `default()`, `translatable()`, les [champs conditionnels](/docs/champs-conditionnels)…

Deux champs n’ont de sens que sur un modèle et sont refusés : `Blocks`, qui enregistre ses blocs dans une table à part, et `Slug`, qui calcule une adresse à l’enregistrement d’un contenu. La première lecture du formulaire lève alors une `LogicException` :

```text
Setting [content] cannot be a Blocks field.
```

### Valeurs par défaut

Un réglage jamais enregistré vaut la valeur `default()` de son champ, dans l’admin comme sur le site. Pour un champ traduit, une chaîne donnée à `default()` est la valeur de la langue par défaut :

```php
Text::make('site_name')->label('Nom du site')->default('Atelier Morel'),
Text::make('tagline')->label('Slogan')->translatable()->default('Architecture et patrimoine'),
Toggle::make('maintenance')->label('Site en maintenance')->default(false),
```

### Validation

Chaque champ valide sa valeur, comme dans un module : `required()`, le type d’un texte, `rules()` et `messages()`. Une closure donnée à `rules()` reçoit `null`, puisque les réglages ne sont pas un contenu :

```php
use Illuminate\Database\Eloquent\Model;

Text::make('phone')
    ->label('Téléphone')
    ->tel()
    ->rules(fn (?Model $item) => ['regex:/^\+33/'])
    ->messages(['regex' => 'Indiquez un numéro au format international.']),
```

Les vérifications de plusieurs champs ensemble vont dans `validateTogether()`, qui rend les erreurs par nom de champ. Elle n’est appelée qu’une fois chaque champ valide :

```php
public function validateTogether(array $values, ?Model $item): array
{
    if (($values['maintenance'] ?? false) && blank($values['contact_email'] ?? null)) {
        return ['contact_email' => 'Indiquez un e-mail de contact pendant la maintenance.'];
    }

    return [];
}
```

> [!NOTE]
> Seuls les réglages présents dans la requête sont validés et enregistrés : un réglage absent garde sa valeur. Dans `validateTogether()`, vérifiez qu’une valeur est là avant de la comparer.

La page [Validation](/docs/validation) détaille les règles.

## Lire les réglages

Lisez un réglage avec la méthode `setting()` de `AdminPhp`, en lui donnant le nom du champ :

```php
use AdminPhp\AdminPhp;

$siteName = app(AdminPhp::class)->setting('site_name');
```

Le deuxième argument est la valeur rendue quand le réglage est vide et que son champ n’a pas de `default()` :

```php
$email = app(AdminPhp::class)->setting('contact_email', 'contact@atelier-morel.fr');
```

Dans une vue Blade :

```blade
@php($adminPhp = app(\AdminPhp\AdminPhp::class))

<footer>
    <p>{{ $adminPhp->setting('site_name') }}</p>

    @if ($adminPhp->setting('maintenance'))
        <p>Le site est en maintenance.</p>
    @endif
</footer>
```

### Réglages traduits

Un réglage `translatable()` est lu dans la langue courante de l’application. Si cette traduction est vide, `setting()` rend celle de la langue par défaut, la première de `locales` dans `config/adminphp.php`. Demandez une autre langue avec l’argument `locale` :

```php
$adminPhp = app(AdminPhp::class);

$adminPhp->setting('tagline');                // Langue courante, sinon langue par défaut
$adminPhp->setting('tagline', locale: 'en');  // Anglais, sinon langue par défaut
```

### Répéteurs

Un réglage `Repeater` se lit comme une liste de lignes. Chaque ligne est un tableau des valeurs de ses champs, avec un `id` :

```blade
@foreach (app(\AdminPhp\AdminPhp::class)->setting('social_links', []) as $link)
    <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
@endforeach
```

Un champ traduit dans une ligne garde toutes ses langues (`['fr' => …, 'en' => …]`). Choisissez la bonne avec `translate()`, qui prend la langue courante, sinon la langue par défaut, sinon la première remplie :

```php
$label = app(AdminPhp::class)->translate($link['label']);
```

### Images, fichiers et liens

Un champ `Image` enregistre l’identifiant de son média, et un champ `Files` la liste des identifiants, dans l’ordre choisi. Chargez-les avec le modèle `Media` :

```php
use AdminPhp\AdminPhp;
use AdminPhp\Models\Media;

$logo = Media::query()->find(app(AdminPhp::class)->setting('logo'));
$documents = Media::findInOrder(app(AdminPhp::class)->setting('documents'));
```

```blade
<x-adminphp::image :media="$logo" sizes="200px" alt="Atelier Morel" />
```

Une image ou un fichier choisi dans les réglages compte comme utilisé : la médiathèque refuse de le supprimer tant qu’il y figure.

Un champ `Browser` enregistre une liste de références (`[['type' => 'project', 'id' => '01J…'], …]`). `Related::resolve()` charge les contenus correspondants, dans l’ordre choisi, en écartant ceux qui ne sont pas en ligne :

```php
use AdminPhp\Models\Related;

$featuredProjects = Related::resolve(app(AdminPhp::class)->setting('featured_projects', []));
```

Passez `false` en deuxième argument pour garder aussi les contenus hors ligne.

### Texte riche

Un champ `RichText` enregistre le document JSON de son éditeur. Affichez-le avec le composant `<x-adminphp::rich-text>`, qui échappe chaque texte et ne garde que les liens sûrs (voir [Texte riche](/docs/texte-riche)) :

```blade
<x-adminphp::rich-text :content="app(\AdminPhp\AdminPhp::class)->setting('footer_text')" class="prose" />
```

## Stockage et chargement

Les réglages sont rangés dans la table `adminphp_settings` (avec le préfixe `table_prefix` de la configuration), une ligne par réglage : sa clé, le nom du champ, et sa valeur en JSON. Un réglage traduit garde une valeur par langue. Le modèle Eloquent correspondant est `AdminPhp\Models\Setting`.

`AdminPhp\Settings\SettingsStore` lit et écrit ces valeurs. Il charge tous les réglages en une seule requête SQL, la première fois qu’un réglage est lu, puis les garde jusqu’à la fin de la requête HTTP : lire dix réglages dans une page ne coûte qu’une requête. Il n’y a pas d’autre cache : une modification faite dans l’admin se voit sur le site à la requête suivante.

`setting()` passe par ce store. Vous pouvez aussi l’utiliser directement :

```php
use AdminPhp\Settings\SettingsStore;

$siteName = app(SettingsStore::class)->get('site_name', 'Atelier Morel');
$tagline = app(SettingsStore::class)->get('tagline', locale: 'en');

$stored = app(SettingsStore::class)->all(); // Les valeurs enregistrées, par clé
```

`all()` rend les valeurs telles qu’enregistrées : sans les valeurs par défaut, et toutes les langues d’un réglage traduit.

## Qui peut modifier les réglages

Seuls les administrateurs voient la page « Réglages » et peuvent l’enregistrer. Les éditeurs ne la voient pas dans le menu, et l’API leur répond `403`. La règle est la capacité `AdminPhp::MANAGE_SETTINGS` (voir [Utilisateurs et rôles](/docs/utilisateurs#roles-et-capacites)).

Dans l’admin, enregistrez avec le bouton « Enregistrer » ou avec ⌘/Ctrl+S. Le badge « Modifications non enregistrées » signale un formulaire modifié, et l’admin demande confirmation avant de quitter la page. Quand le site a plusieurs langues et que le formulaire a des champs traduits, un sélecteur choisit la langue de saisie.

Les réglages n’ont pas de [verrou d’édition](/docs/verrous) : si deux administrateurs les modifient en même temps, le dernier enregistrement l’emporte pour les champs qu’il envoie.

## Réglages ou page unique

Les réglages conviennent aux valeurs globales, qui changent rarement et n’ont pas besoin d’être relues avant d’être en ligne. Pour un contenu éditorial unique, comme la page d’accueil, préférez une [page unique](/docs/pages-uniques) : elle a des blocs, un brouillon, un aperçu et un historique des versions.
