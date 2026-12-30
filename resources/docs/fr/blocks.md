# Blocs

- [Introduction](#introduction)
- [Les blocs par défaut](#les-blocs-par-defaut)
- [Créer un bloc](#creer-un-bloc)
    - [Le générateur](#le-generateur)
    - [Les propriétés du bloc](#les-proprietes-du-bloc)
    - [Le formulaire du bloc](#le-formulaire-du-bloc)
    - [Les champs dans la colonne latérale](#les-champs-dans-la-colonne-laterale)
- [Ajouter des blocs à un module](#ajouter-des-blocs-a-un-module)
    - [Le champ Blocks](#le-champ-blocks)
    - [Le trait HasBlocks](#le-trait-hasblocks)
    - [Plusieurs zones de blocs](#plusieurs-zones-de-blocs)
- [Éditer les blocs dans l’admin](#editer-les-blocs-dans-ladmin)
    - [Insérer un bloc](#inserer-un-bloc)
    - [Sélectionner, déplacer et supprimer](#selectionner-deplacer-et-supprimer)
    - [Raccourcis clavier](#raccourcis-clavier)
- [Afficher les blocs sur le site](#afficher-les-blocs-sur-le-site)
    - [La méthode renderBlocks](#la-methode-renderblocks)
    - [Les vues des blocs](#les-vues-des-blocs)
    - [Préparer les données de la vue](#preparer-les-donnees-de-la-vue)
    - [Remplacer la vue d’un type de bloc](#remplacer-la-vue-dun-type-de-bloc)
    - [Une vue manquante](#une-vue-manquante)
- [Lire le contenu d’un bloc](#lire-le-contenu-dun-bloc)
    - [Les champs traduits](#les-champs-traduits)
    - [Le texte riche](#le-texte-riche)
    - [Les images](#les-images)
    - [Les documents](#les-documents)
    - [Les contenus liés](#les-contenus-lies)
- [Interroger les blocs](#interroger-les-blocs)

## Introduction

Les blocs permettent aux éditeurs de composer une page à partir de briques que vous définissez : un paragraphe, une image avec sa légende, une citation, une galerie… Chaque type de bloc est une classe PHP qui déclare ses champs, comme un module. Les éditeurs ajoutent, réordonnent et suppriment les blocs dans l’admin ; le site affiche chacun avec sa propre vue Blade.

Servez-vous des blocs quand la mise en page d’un contenu change d’une page à l’autre : la présentation d’un projet, un article, une page « À propos ». Pour une structure fixe, des champs ordinaires suffisent (voir [Champs](/docs/fields)).

## Les blocs par défaut

AdminPHP est livré avec trois blocs, dans `AdminPhp\Blocks`. Un champ `Blocks` les propose sans aucune configuration :

| Classe | Type | Champs |
| --- | --- | --- |
| `TextBlock` | `text` | `body`, un texte riche |
| `ImageBlock` | `image` | `image`, `alt` (dans la colonne latérale) et `caption` |
| `QuoteBlock` | `quote` | `quote` et `author` |

Chacun a une vue simple, sans style. Écrivez la vôtre dans `resources/views/blocks/{type}.blade.php`, qui passe en premier, ou copiez celles du package pour les modifier :

```bash
php artisan vendor:publish --tag=adminphp-blocks
```

Pour proposer les vôtres à côté, voir [Le champ Blocks](#le-champ-blocks).

## Créer un bloc

### Le générateur

La commande `adminphp:make:block` crée la classe du bloc dans `app/AdminPhp/Blocks`, et sa vue dans `resources/views/blocks` :

```bash
php artisan adminphp:make:block Quote
```

Le nom peut finir par `Block` ou non : `Quote` et `QuoteBlock` créent tous deux `app/AdminPhp/Blocks/QuoteBlock.php` et `resources/views/blocks/quote.blade.php`. Si la classe existe déjà, la commande s’arrête. Une vue déjà présente est gardée. Ajoutez `--force` pour écraser les deux, y compris une vue que vous avez modifiée :

```bash
php artisan adminphp:make:block Quote --force
```

Le bloc généré contient un champ `text` obligatoire, traduisible quand le site a plusieurs langues, que sa vue affiche :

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
            Text::make('text')->label('Texte')->translatable()->required(),
        ];
    }
}
```

### Les propriétés du bloc

Un bloc étend `AdminPhp\Blocks\Block` et se décrit avec quelques propriétés, toutes facultatives :

```php
class ImageBlock extends Block
{
    protected string $title = 'Image';

    protected string $description = 'Photo avec légende';

    protected string $icon = 'image';

    protected int $version = 1;
}
```

| Propriété | Par défaut | Rôle |
| --- | --- | --- |
| `$title` | Tiré du type (`ImageBlock` → « Image ») | Le nom du bloc dans le menu et dans sa barre d’outils |
| `$description` | `''` | Une ligne sous le titre, dans le menu des blocs |
| `$icon` | `'square'` | L’icône du bloc, un nom [Lucide](https://lucide.dev) parmi ceux que l’admin embarque |
| `$version` | `1` | La version du schéma du contenu, enregistrée avec chaque bloc |

Le type du bloc, enregistré dans la colonne `type`, vient du nom de la classe : `QuoteBlock` donne `quote`, `TwoColumnsBlock` donne `two-columns`. Il nomme aussi la vue du bloc sur le site. Ne renommez donc pas la classe d’un bloc déjà utilisé : les blocs enregistrés garderaient l’ancien type.

L’admin embarque un jeu limité d’icônes. Pour un bloc, choisissez parmi `pilcrow`, `type`, `image`, `images`, `quote`, `columns`, `video`, `list`, `link`, `layout-grid` et `square`, ou parmi celles des modules (`file-text`, `map-pin`, `star`, `calendar`…). Une icône inconnue s’affiche comme `file-text`.

La version est enregistrée dans la colonne `schema_version` de chaque bloc. Augmentez-la quand vous changez la forme du contenu d’un bloc : en lisant `$block->schema_version`, vous saurez quels blocs ont été enregistrés avec l’ancienne forme.

### Le formulaire du bloc

La méthode `form()` retourne les champs du bloc, avec les mêmes classes que le formulaire d’un module :

```php
use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Text;

class ImageBlock extends Block
{
    protected string $title = 'Image';

    protected string $description = 'Photo avec légende';

    protected string $icon = 'image';

    public function form(): array
    {
        return [
            Image::make('image')->label('Image')->required(),
            Text::make('alt')->label('Texte alternatif')->translatable(),
            Text::make('caption')->label('Légende')->translatable(),
        ];
    }
}
```

Chaque champ garde ses options habituelles : `required()`, `rules()`, `note()`, `placeholder()`, `default()`, `visibleWhen()`… La valeur par défaut remplit le champ quand l’éditeur insère un nouveau bloc. Un champ conditionnel dépend d’un autre champ du même bloc (voir [Champs conditionnels](/docs/conditional-fields)).

Un champ traduisible garde une valeur par langue dans le contenu du bloc. Contrairement aux champs d’un module, il n’y a rien à déclarer sur le modèle.

> [!WARNING]
> Un bloc ne peut contenir ni champ `Blocks` ni champ `Slug` : AdminPHP lève une `LogicException` dès qu’il lit les champs du bloc.

### Les champs dans la colonne latérale

Les champs marqués `inSidebar()` ne s’affichent pas dans le bloc lui-même, mais dans la colonne latérale du formulaire, dans une carte « Bloc : Image » qui apparaît quand le bloc est sélectionné. Gardez-les pour les réglages qui encombreraient la page, comme un texte alternatif :

```php
public function form(): array
{
    return [
        Image::make('image')->label('Image')->required(),
        Text::make('alt')->label('Texte alternatif')->translatable()->inSidebar(),
        Text::make('caption')->label('Légende')->translatable(),
    ];
}
```

## Ajouter des blocs à un module

### Le champ Blocks

Un champ `Blocks` ouvre une zone de blocs dans le formulaire d’un module. Il propose les [blocs par défaut](#les-blocs-par-defaut), ou ceux que liste sa méthode `allow()`, dans l’ordre du menu :

```php
use AdminPhp\Fields\Blocks;
use AdminPhp\Fields\Text;
use App\AdminPhp\Blocks\GalleryBlock;

public function form(): array
{
    return [
        Text::make('title')->label('Titre')->translatable()->required(),
        Blocks::make('content')->label('Contenu')->allow([
            ...Blocks::DEFAULTS,
            GalleryBlock::class,
        ]),
    ];
}
```

`Blocks::DEFAULTS` contient les trois blocs par défaut. Retirez-le pour ne proposer que les vôtres. Avec `required()`, le contenu doit compter au moins un bloc. Chaque bloc est validé avec les règles de ses propres champs.

Un champ `Blocks` ne peut pas être traduisible : `translatable()` lève une `LogicException`. Traduisez plutôt les champs de ses blocs.

### Le trait HasBlocks

Les blocs ne sont pas enregistrés dans une colonne du modèle, mais dans la table `adminphp_blocks`. Le modèle n’a donc aucune colonne à prévoir ; il lui faut le trait `HasBlocks`, qui lui donne la relation `blocks()` et la méthode `renderBlocks()` :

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

Le générateur de modules l’ajoute avec l’option `--blocks` :

```bash
php artisan adminphp:make:module Project --blocks
```

> [!NOTE]
> La table des blocs relie chaque bloc à son contenu par un identifiant ULID. Le modèle doit donc avoir des clés ULID (`HasUlids`), comme ceux que crée `adminphp:make:module`.

Quand un contenu est supprimé définitivement, ses blocs le sont avec lui. Un contenu mis à la corbeille garde les siens.

### Plusieurs zones de blocs

Un modèle peut avoir plusieurs champs `Blocks`, chacun avec ses blocs autorisés. Le nom du champ est enregistré dans la colonne `editor_name` de chaque bloc :

```php
Blocks::make('content')->label('Contenu')->allow([TextBlock::class, ImageBlock::class, QuoteBlock::class]),
Blocks::make('sidebar')->label('Encadré')->allow([QuoteBlock::class]),
```

Sur le site, nommez la zone à afficher : `$project->renderBlocks('sidebar')` (voir [La méthode renderBlocks](#la-methode-renderblocks)).

## Éditer les blocs dans l’admin

### Insérer un bloc

La dernière ligne de la zone, « Écrivez ici, ou tapez / pour choisir un bloc », prend directement du texte : il devient un nouveau paragraphe. Taper `/` ouvre le menu des blocs autorisés, chacun avec son icône, son titre et sa description, suivis des formes du texte, comme un titre ou une liste. Le bouton « + » dans la marge ouvre le même menu.

Taper filtre le menu : `/image` ne garde que les blocs dont le titre, la description ou le type contient « image », accents ignorés. Les flèches ↑ et ↓ parcourent le menu, Entrée insère le bloc choisi, Échap ferme le menu.

Entre deux blocs, et au-dessus du premier, un bouton « + » (« Insérer un bloc ici ») apparaît au survol. Il ouvre le menu des blocs, avec son propre champ « Chercher un bloc ».

Un nouveau bloc reçoit les valeurs par défaut de ses champs, et son premier champ prend le focus.

### Sélectionner, déplacer et supprimer

Cliquer ou écrire dans un bloc le sélectionne. Une poignée apparaît alors dans la marge : glissez-la pour déplacer le bloc, ou cliquez dessus pour ses actions, « Monter », « Descendre », « Dupliquer » et « Supprimer ».

Un bloc dupliqué est inséré juste sous l’original, avec une copie de son contenu. Un bloc supprimé disparaît tout de suite, sans confirmation : le message « Bloc « Image » supprimé » propose « Annuler », tout comme ⌘Z (Ctrl + Z).

Un bloc dont le type n’est plus dans `allow()` affiche « Type de bloc inconnu : quote » au lieu de ses champs, et l’enregistrement est refusé tant qu’il reste là. Supprimez-le, ou remettez son type dans `allow()`.

### Raccourcis clavier

Dans un bloc sélectionné :

| Raccourci | Action |
| --- | --- |
| ⌘ + Maj + D (Ctrl + Maj + D) | Dupliquer le bloc |
| Alt + Maj + ↑ | Monter le bloc |
| Alt + Maj + ↓ | Descendre le bloc |
| ⌘ + Maj + ⌫ (Ctrl + Maj + ⌫) | Supprimer le bloc |
| Échap | Quitter le bloc |

## Afficher les blocs sur le site

### La méthode renderBlocks

`renderBlocks()` retourne le HTML des blocs d’un contenu, dans leur ordre, chacun rendu par la vue de son type. Le résultat est une `HtmlString` : affichez-le avec `{{ }}`, il n’est pas échappé.

```blade
<article>
    <h1>{{ $project->title }}</h1>

    {{ $project->renderBlocks() }}
</article>
```

Sans argument, la méthode rend les blocs de toutes les zones du contenu. Quand le modèle a plusieurs champs `Blocks`, donnez le nom de celui à afficher :

```blade
<main>{{ $project->renderBlocks('content') }}</main>

<aside>{{ $project->renderBlocks('sidebar') }}</aside>
```

Dans l’[aperçu](/docs/preview), `renderBlocks()` rend les blocs du formulaire, même ceux qui ne sont pas encore enregistrés.

### Les vues des blocs

Chaque type de bloc a sa vue dans `resources/views/blocks`, nommée d’après son type : `blocks/quote.blade.php` pour `QuoteBlock`, `blocks/two-columns.blade.php` pour `TwoColumnsBlock`. La vue reçoit le bloc dans `$block` (un modèle `AdminPhp\Models\Block`) et le contenu qui l’affiche dans `$item` :

```blade
{{-- resources/views/blocks/quote.blade.php --}}
<blockquote class="quote">
    <p>{{ $block->translated('text') }}</p>
    <footer>{{ $item->title }}</footer>
</blockquote>
```

Le dossier des vues se règle avec la clé `blocks.views` de `config/adminphp.php`. Avec `site.blocks`, le bloc `quote` est rendu par `resources/views/site/blocks/quote.blade.php` :

```php
'blocks' => [
    'views' => 'site.blocks',
],
```

### Préparer les données de la vue

Quand une vue a besoin de plus que les champs de son bloc, comme une requête, une valeur calculée ou des données à remettre en forme, préparez-les en PHP avec la méthode `viewData()` de la classe du bloc. Le tableau qu’elle renvoie s’ajoute aux variables de la vue, à côté de `$block` et `$item` :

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
            Text::make('title')->label('Titre')->translatable(),
            Text::make('count')->label('Nombre de projets')->number(min: 1, max: 12)->default(3),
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

La vue n’a plus qu’à afficher :

```blade
{{-- resources/views/blocks/latest-projects.blade.php --}}
<section>
    <h2>{{ $block->translated('title') }}</h2>

    @foreach ($projects as $project)
        <a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a>
    @endforeach
</section>
```

`viewData()` est aussi appelée dans l’[aperçu](/docs/preview), avec les valeurs non enregistrées du formulaire. `$block` et `$item` ne peuvent pas être remplacées : une clé portant l’un de ces noms est ignorée.

### Remplacer la vue d’un type de bloc

Le second argument de `renderBlocks()` donne d’autres vues par type de bloc, pour un endroit qui les affiche autrement. Les autres types gardent leur vue habituelle :

```blade
{{ $project->renderBlocks('sidebar', ['quote' => 'blocks.quote-small']) }}
```

Pour remplacer une vue en gardant toutes les zones, passez `null` comme nom de champ : `$project->renderBlocks(null, ['image' => 'blocks.image-wide'])`.

### Une vue manquante

Sans vue de votre part, un bloc par défaut utilise celle du package. Tout autre bloc dont la vue n’existe pas encore ne casse pas la page. Tant que `APP_DEBUG` est activé, il est remplacé par un cadre rouge qui indique le fichier à créer : « Bloc « gallery » sans vue : créez resources/views/blocks/gallery.blade.php ». En production, avec `APP_DEBUG=false`, il n’affiche rien.

## Lire le contenu d’un bloc

Le contenu d’un bloc est rangé dans son attribut `content`, un tableau indexé par nom de champ. Le modèle `AdminPhp\Models\Block` offre des méthodes pour le lire sans se soucier de la forme des valeurs :

| Méthode | Retourne |
| --- | --- |
| `translated($field, $locale = null)` | La valeur d’un champ, dans la langue demandée pour un champ traduit |
| `richText($field, $locale = null)` | Le HTML d’un champ `RichText`, en `HtmlString` |
| `media($field)` | Le `Media` d’un champ `Image`, ou `null` |
| `files($field)` | Les `Media` d’un champ `Files`, dans leur ordre |
| `related($field, $onlyPublished = true)` | Les contenus choisis dans un champ `Browser`, dans leur ordre |

### Les champs traduits

`translated()` donne la valeur d’un champ traduit dans la langue courante de l’application, sinon dans la langue par défaut (la première de `adminphp.locales`), sinon dans la première langue remplie. Une valeur vide donne `null`. La valeur d’un champ non traduit (un texte, un booléen, une liste) est retournée telle quelle :

```blade
<figcaption>{{ $block->translated('caption') }}</figcaption>
```

Donnez une langue en second argument pour la forcer :

```blade
<p lang="en">{{ $block->translated('caption', 'en') }}</p>
```

### Le texte riche

`richText()` rend un champ `RichText` traduit du bloc en HTML, chaque texte échappé et seuls les liens sûrs gardés. La langue se choisit comme avec `translated()` :

```blade
{{-- resources/views/blocks/text.blade.php --}}
<div class="prose">{{ $block->richText('body') }}</div>
```

Pour un champ `RichText` non traduit, passez sa valeur au composant `<x-adminphp::rich-text>` :

```blade
<x-adminphp::rich-text :content="$block->content['body'] ?? null" class="prose" />
```

Voir [Texte riche](/docs/rich-text) pour le détail du rendu.

### Les images

`media()` retourne le média choisi dans un champ `Image`, ou `null` si le champ est vide ou si le média a été supprimé. Passez-le au composant d’image responsive, qui n’affiche rien pour `null` :

```blade
{{-- resources/views/blocks/image.blade.php --}}
<figure>
    <x-adminphp::image :media="$block->media('image')" :alt="$block->translated('alt')" sizes="(min-width: 1024px) 960px, 100vw" />

    @if ($caption = $block->translated('caption'))
        <figcaption>{{ $caption }}</figcaption>
    @endif
</figure>
```

Voir [Images responsives](/docs/images).

### Les documents

`files()` retourne les médias d’un champ `Files`, dans l’ordre choisi par l’éditeur, sans ceux supprimés depuis :

```blade
<ul>
    @foreach ($block->files('documents') as $file)
        <li><a href="{{ $file->url() }}" download>{{ $file->name }}</a></li>
    @endforeach
</ul>
```

Voir [Documents](/docs/documents).

### Les contenus liés

`related()` retourne les contenus choisis dans un champ `Browser` du bloc, dans leur ordre. Seuls ceux que le site peut montrer sont gardés ; passez `false` en second argument pour les avoir tous :

```blade
@foreach ($block->related('projects') as $project)
    <a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a>
@endforeach
```

Voir [Liens entre contenus](/docs/relations).

## Interroger les blocs

La relation `blocks()` du trait `HasBlocks` donne les blocs d’un contenu, toutes zones confondues, triés par position. C’est une relation Eloquent ordinaire : chargez-la d’avance pour une liste de contenus, et filtrez-la par zone avec la colonne `editor_name` :

```php
$projects = Project::query()->published()->with('blocks')->get();

$quotes = $project->blocks->where('editor_name', 'content')->where('type', 'quote');
```

Le modèle `AdminPhp\Models\Block` s’interroge aussi directement, par exemple pour trouver les contenus qui utilisent un type de bloc. Sa relation `blockable` mène au contenu :

```php
use AdminPhp\Models\Block;

$projects = Block::query()
    ->where('type', 'gallery')
    ->with('blockable')
    ->get()
    ->pluck('blockable')
    ->unique();
```

| Colonne | Contenu |
| --- | --- |
| `type` | Le type du bloc (`quote`) |
| `editor_name` | Le nom du champ `Blocks` (`content`) |
| `position` | La position dans la zone, à partir de 0 |
| `schema_version` | La `$version` du bloc à son dernier enregistrement |
| `content` | Les valeurs des champs, par nom de champ |

> [!NOTE]
> Deux classes portent le nom `Block` : `AdminPhp\Blocks\Block`, dont héritent vos définitions de blocs, et `AdminPhp\Models\Block`, le modèle Eloquent des blocs enregistrés que reçoivent vos vues.
