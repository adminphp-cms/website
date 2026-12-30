# Champs

- [Introduction](#introduction)
- [Options communes](#options-communes)
    - [Libellé, aide et texte indicatif](#libelle-aide-et-texte-indicatif)
    - [Valeur par défaut](#valeur-par-defaut)
    - [Champs obligatoires](#champs-obligatoires)
    - [Champs traduits](#champs-traduits)
    - [Colonne de côté](#colonne-de-cote)
- [Texte](#texte)
    - [Texte sur plusieurs lignes](#texte-sur-plusieurs-lignes)
    - [E-mail, adresse web et téléphone](#e-mail-adresse-web-et-telephone)
    - [Nombres](#nombres)
- [Texte riche](#texte-riche)
- [Adresse](#adresse)
- [Liste de choix](#liste-de-choix)
    - [Options d’une enum](#options-dune-enum)
    - [Options calculées](#options-calculees)
    - [Choix multiple](#choix-multiple)
- [Interrupteur](#interrupteur)
- [Date](#date)
- [Image](#image)
- [Fichiers](#fichiers)
- [Liens vers d’autres contenus](#liens-vers-dautres-contenus)
- [Répéteur](#repeteur)
- [Blocs](#blocs)
- [Récapitulatif](#recapitulatif)

## Introduction

Un formulaire est une liste de champs. Chaque champ se crée avec `make()` et le nom de la colonne qu’il remplit, puis se configure par des méthodes chaînées :

```php
use AdminPhp\Fields\Text;

Text::make('title')->label('Titre')->translatable()->required(),
```

Les mêmes champs servent partout : dans le formulaire d’un [module](/docs/modules), dans un [bloc](/docs/blocks), dans une ligne de [répéteur](#repeteur) et dans les [réglages](/docs/settings). Chaque champ valide sa valeur, la normalise avant de l’enregistrer et sait l’afficher dans une [liste](/docs/listings) quand c’est possible.

## Options communes

Tous les champs héritent de `AdminPhp\Fields\Field` et partagent ces options.

| Méthode | Effet |
| --- | --- |
| `label(string $label)` | Le nom affiché ; par défaut, tiré du nom du champ |
| `note(string $note)` | Une aide affichée sous le champ |
| `placeholder(string $placeholder)` | Un texte affiché tant que le champ est vide |
| `default(mixed $value)` | La valeur d’un nouveau contenu, bloc, ligne ou réglage |
| `required(bool $isRequired = true)` | Obligatoire |
| `translatable(bool $isTranslatable = true)` | Une valeur par langue des contenus |
| `inSidebar(bool $isInSidebar = true)` | Affiché dans la colonne de côté |
| `rules(array\|Closure $rules)` | Des règles de validation Laravel en plus, voir [Validation](/docs/validation) |
| `messages(array $messages)` | Les messages de ces règles |
| `visibleWhen()`, `visibleWhenFilled()`, `visibleWhenEmpty()` | Affiché selon un autre champ, voir [Champs conditionnels](/docs/conditional-fields) |

### Libellé, aide et texte indicatif

```php
Text::make('email')
    ->label('E-mail de contact')
    ->note('Affiché dans le pied de page.')
    ->placeholder('contact@exemple.ch'),
```

### Valeur par défaut

`default()` donne la valeur d’un contenu créé, d’un bloc inséré, d’une ligne ajoutée à un répéteur ou d’un réglage jamais enregistré, dans la forme que le formulaire édite :

```php
Toggle::make('is_featured')->default(true),
Select::make('category')->options([...])->default('news'),
Text::make('rooms')->number(min: 1)->default(1),
```

### Champs obligatoires

`required()` refuse une valeur vide. Pour un champ traduit, seule la langue par défaut des contenus est obligatoire : les autres langues peuvent attendre leur traduction.

### Champs traduits

`translatable()` donne au champ une valeur par langue de `adminphp.locales`. Le modèle doit utiliser le trait `HasTranslations` de spatie/laravel-translatable et lister l’attribut dans `$translatable`, et sa colonne est un `json` :

```php
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'lead', 'slug'];
}
```

Seuls `Text`, `RichText` et `Slug` se traduisent. Les autres champs (choix, dates, images…) ont la même valeur dans toutes les langues ; un `Blocks` ne se traduit pas lui-même : traduisez les champs de ses blocs. Voir [Traductions](/docs/translations).

### Colonne de côté

Le formulaire a deux colonnes : le contenu, et une colonne de côté avec la publication. `inSidebar()` y place un champ qui règle le contenu plutôt qu’il ne le compose : une catégorie, une date, une couverture. Voir [Formulaires](/docs/forms).

```php
Image::make('cover')->label('Couverture')->inSidebar(),
```

## Texte

`Text` est une ligne de texte, de 255 caractères au plus par défaut.

```php
use AdminPhp\Fields\Text;

Text::make('title')->required(),
Text::make('reference')->maxLength(20),
```

Un texte vide ou fait d’espaces est enregistré comme `null` ; les espaces au début et à la fin sont retirés.

### Texte sur plusieurs lignes

```php
Text::make('lead')->label('Chapeau')->multiline(),
```

### E-mail, adresse web et téléphone

Un texte d’un type donné affiche le bon clavier sur mobile, et il est validé selon ce type :

```php
Text::make('email')->email(),                 // Règle email
Text::make('website')->url(),                 // Adresse http ou https
Text::make('phone')->tel(),
```

> [!NOTE]
> Ces types valent pour une seule ligne : `multiline()` ne se combine pas avec `email()`, `url()`, `tel()` ou `number()`.

### Nombres

`number()` attend un nombre, entre un minimum et un maximum éventuels. Avec un pas entier, il doit être entier. La valeur est enregistrée comme un nombre, pas comme un texte :

```php
Text::make('rooms')->number(min: 1, max: 20, step: 1),
Text::make('surface')->number(min: 0, step: 0.5),
```

### Apparence dans un bloc

Dans un [bloc](/docs/blocks), `appearance()` montre un texte proche de ce qu’en fait le site pendant qu’on l’écrit : un titre (`Heading`), un sous-titre (`Subheading`), une citation (`Quote`) ou une légende (`Caption`). La valeur reste un simple texte :

```php
use AdminPhp\Enums\TextAppearance;

Text::make('quote')->multiline()->appearance(TextAppearance::Quote),
Text::make('author')->appearance(TextAppearance::Caption),
```

## Texte riche

`RichText` est un éditeur de texte mis en forme : titres, gras, italique, listes, citations, liens. Il enregistre le document JSON de l’éditeur ; la colonne est un `json`, castée en `array` (ou traduite) :

```php
use AdminPhp\Fields\RichText;

RichText::make('body')->translatable(),
```

`toolbar()` réduit la barre d’outils à ce dont le champ a besoin :

```php
RichText::make('intro')->toolbar(['bold', 'italic', 'link']),
```

| Outil | Effet |
| --- | --- |
| `history` | Annuler, rétablir |
| `heading` | Titres |
| `bold`, `italic`, `underline`, `strike` | Mises en forme |
| `code` | Code dans le texte |
| `bulletList`, `orderedList` | Listes |
| `blockquote` | Citation |
| `link` | Lien |
| `horizontalRule` | Séparateur |

Un outil inconnu lève une exception. Pour afficher le texte sur le site, voir [Texte riche](/docs/rich-text).

## Adresse

`Slug` est l’adresse d’un contenu, faite à partir d’un autre champ, le titre par défaut :

```php
use AdminPhp\Fields\Slug;

Slug::make('slug')->from('title')->prefix('/projets/'),
```

- Laissée vide, elle est générée à l’enregistrement à partir de ce champ ; tapée à la main, elle est normalisée (minuscules, sans accents, tirets).
- Elle ne suit pas les changements ultérieurs du titre : une adresse publiée reste stable.
- Elle est unique par défaut, contenus à la corbeille compris : une adresse prise reçoit un suffixe « -2 », « -3 »… `unique(false)` lève cette contrainte.
- `prefix()` n’est qu’affiché, devant le champ : il montre l’adresse complète à l’éditeur.
- Elle s’affiche dans la colonne de côté, sauf avec `inSidebar(false)`.

Une adresse traduite a une valeur par langue, chacune unique dans sa langue :

```php
Slug::make('slug')->from('title')->translatable(),
```

## Liste de choix

`Select` choisit une valeur parmi des options données en `valeur => libellé` :

```php
use AdminPhp\Fields\Select;

Select::make('category')->options([
    'news' => 'Actualité',
    'event' => 'Événement',
]),
```

Seules les valeurs des options sont acceptées. Un `Select` peut servir de [filtre](/docs/listings) de liste.

### Options d’une enum

Donnez une enum à valeurs : les libellés viennent de sa méthode `label()` si elle en a une, sinon du nom de chaque cas :

```php
enum ProjectStatus: string
{
    case Study = 'study';
    case Building = 'building';

    public function label(): string
    {
        return match ($this) {
            self::Study => 'À l’étude',
            self::Building => 'En chantier',
        };
    }
}

Select::make('status')->options(ProjectStatus::class),
```

### Options calculées

Une fonction n’est appelée que lorsque les options sont nécessaires : utile pour choisir parmi des enregistrements.

```php
Select::make('architect_id')->options(
    fn (): array => Architect::query()->orderBy('name')->pluck('name', 'id')->all(),
),
```

### Choix multiple

`multiple()` permet plusieurs valeurs, enregistrées en liste : castez la colonne en `array` sur le modèle.

```php
Select::make('tags')->options([...])->multiple(),
```

```php
protected function casts(): array
{
    return ['tags' => 'array'];
}
```

## Interrupteur

`Toggle` est un interrupteur, enregistré comme un booléen, jamais `null` :

```php
use AdminPhp\Fields\Toggle;

Toggle::make('is_featured')->label('À la une'),
```

`accepted()` exige qu’il soit activé, par exemple pour une case de consentement. Un interrupteur peut servir de [filtre](/docs/listings) de liste.

## Date

`Date` est une date du calendrier (`Y-m-d`), ou un moment précis avec `withTime()`, enregistré dans le fuseau horaire de l’application :

```php
use AdminPhp\Fields\Date;

Date::make('event_on')->label('Date de l’événement'),
Date::make('starts_at')->label('Début')->withTime(),
```

Castez la colonne en `date` ou `datetime` sur le modèle.

## Image

`Image` choisit une image de la [médiathèque](/docs/media-library), ou en envoie une. Il enregistre l’identifiant (un ULID) de son média : la colonne est un `ulid`, nullable.

```php
use AdminPhp\Fields\Image;

Image::make('cover')->label('Couverture')->inSidebar(),
```

```php
$table->ulid('cover')->nullable();
```

Donnez le texte alternatif et la légende avec des champs voisins, pour pouvoir les traduire :

```php
Image::make('image')->required(),
Text::make('alt')->label('Texte alternatif')->translatable(),
Text::make('caption')->label('Légende')->translatable(),
```

Pour l’afficher, voir [Images responsives](/docs/images).

## Fichiers

`Files` joint des documents de la médiathèque à télécharger (PDF, Word, Excel…), dans l’ordre choisi :

```php
use AdminPhp\Fields\Files;

Files::make('documents')->label('Documents')->max(3),
```

Il enregistre une liste d’identifiants de médias : la colonne est un `json`, castée en `array`. Voir [Documents](/docs/documents).

## Liens vers d’autres contenus

`Browser` choisit des contenus d’autres modules, dans l’ordre voulu : projets liés, page mise en avant…

```php
use AdminPhp\Fields\Browser;

Browser::make('related_projects')
    ->label('Projets liés')
    ->modules([ProjectModule::class])
    ->max(3),
```

Sur un module, les liens ne sont pas dans la table du modèle mais dans la table `adminphp_related` : le modèle utilise le trait `HasRelated` et les lit avec `related()`. Dans un bloc, un répéteur ou les réglages, ils sont enregistrés avec le reste du contenu. Voir [Liens entre contenus](/docs/relations).

## Répéteur

`Repeater` est une liste de lignes faites des mêmes champs : questions d’une FAQ, intervenants, étapes…

```php
use AdminPhp\Fields\Repeater;

Repeater::make('faq')
    ->label('Questions fréquentes')
    ->fields([
        Text::make('question')->translatable()->required(),
        RichText::make('answer')->translatable(),
    ])
    ->itemLabel('question')
    ->addLabel('Ajouter une question')
    ->min(1)
    ->max(10),
```

| Méthode | Effet |
| --- | --- |
| `fields(array $fields)` | Les champs de chaque ligne |
| `min(int $min)`, `max(int $max)` | Le nombre de lignes permis |
| `itemLabel(string $fieldName)` | Le champ qui nomme une ligne repliée, le premier texte par défaut |
| `addLabel(string $label)` | Le texte du bouton d’ajout |

Les lignes sont enregistrées en JSON, chacune avec son identifiant : `[['id' => '01J…', 'question' => ['fr' => '…'], …], …]`. Sur un module, la colonne est un `json`, castée en `array`. Traduisez les champs des lignes plutôt que le répéteur lui-même.

```blade
@foreach ($project->faq ?? [] as $item)
    <h3>{{ app(AdminPhp\AdminPhp::class)->translate($item['question']) }}</h3>
@endforeach
```

## Blocs

`Blocks` compose un contenu avec des blocs. Il propose par défaut un texte, une image et une citation, ou les blocs que liste `allow()` :

```php
use AdminPhp\Fields\Blocks;

Blocks::make('content'),
Blocks::make('content')->allow([...Blocks::DEFAULTS, GalleryBlock::class]),
```

Le modèle utilise le trait `HasBlocks` ; les blocs sont enregistrés dans leur propre table, pas dans une colonne du modèle. Voir [Blocs](/docs/blocks).

## Récapitulatif

| Champ | Enregistre | Colonne | Traduisible | Liste |
| --- | --- | --- | --- | --- |
| `Text` | Un texte, ou un nombre | `string`, `text` ou numérique (`json` si traduit) | Oui | Oui |
| `RichText` | Un document JSON | `json` | Oui | Non |
| `Slug` | Une adresse | `string` (`json` si traduit) | Oui | Oui |
| `Select` | Une valeur, ou une liste | `string` (`json` si multiple) | Non | Oui |
| `Toggle` | Un booléen | `boolean` | Non | Oui |
| `Date` | Une date ou un moment | `date` ou `datetime` | Non | Oui |
| `Image` | L’identifiant d’un média | `ulid` | Non | Oui |
| `Files` | Une liste d’identifiants | `json` | Non | Non |
| `Browser` | Des liens | Table `adminphp_related` | Non | Non |
| `Repeater` | Une liste de lignes | `json` | Non | Non |
| `Blocks` | Des blocs | Table des blocs | Non | Non |
