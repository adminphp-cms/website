# Modules

- [Introduction](#introduction)
- [Créer un module](#creer-un-module)
    - [Nom du module](#nom-du-module)
- [Propriétés du module](#proprietes-du-module)
    - [Modèle](#modele)
    - [Titre et description](#titre-et-description)
    - [Icône](#icone)
    - [Champ titre](#champ-titre)
    - [Tri par défaut](#tri-par-defaut)
    - [Vue de l’aperçu](#vue-de-lapercu)
    - [Profondeur d’imbrication](#profondeur-dimbrication)
    - [Contenu unique](#contenu-unique)
- [Méthodes à surcharger](#methodes-a-surcharger)
    - [Le formulaire](#le-formulaire)
    - [Le nom d’un contenu](#le-nom-dun-contenu)
    - [La recherche](#la-recherche)
    - [Colonnes et filtres](#colonnes-et-filtres)
    - [Validation de plusieurs champs](#validation-de-plusieurs-champs)
    - [Variables de l’aperçu](#variables-de-lapercu)
- [Les traits du modèle](#les-traits-du-modele)
    - [Publication](#publication)
    - [Brouillons et versions](#brouillons-et-versions)
    - [Traductions](#traductions)
    - [Corbeille](#corbeille)
    - [Ordre manuel](#ordre-manuel)
    - [Imbrication](#imbrication)
    - [Blocs](#blocs)
    - [Liens vers d’autres contenus](#liens-vers-dautres-contenus)
- [Déclarer les modules](#declarer-les-modules)
    - [Le fichier des modules](#le-fichier-des-modules)
    - [Depuis le code](#depuis-le-code)

## Introduction

Un module est une classe PHP qui décrit un type de contenu de votre site : les projets d’un cabinet d’architectes, les articles du journal, les pages, les liens du menu. Il dit quel modèle Eloquent il édite, quels champs remplissent les éditeurs, et comment la liste de l’admin se présente.

Le module ne remplace pas votre modèle : il le décrit pour l’admin. Sur le site, vous continuez à lire vos contenus avec Eloquent et Blade. Ce que sait faire un module (publication, traductions, corbeille, ordre manuel…) vient des [traits de son modèle](#les-traits-du-modele).

## Créer un module

La commande `adminphp:make:module` crée le module, son modèle et sa migration, et le déclare dans `routes/adminphp.php` (voir [Commandes Artisan](/docs/commandes)) :

```bash
php artisan adminphp:make:module Project
```

Un module étend `AdminPhp\Modules\Module`. Il déclare au minimum son modèle et son formulaire :

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Image;
use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $title = 'Projets';

    protected string $description = 'Les réalisations du cabinet.';

    protected string $icon = 'briefcase';

    public function form(): array
    {
        return [
            Text::make('title')->label('Titre')->required(),
            Text::make('lead')->label('Chapeau')->multiline(),
            Slug::make('slug')->label('Adresse')->from('title')->prefix('/projets/'),
            Image::make('cover')->label('Couverture')->inSidebar(),
        ];
    }
}
```

### Nom du module

Chaque module a un nom, tiré du nom de sa classe sans le suffixe `Module`, en kebab case : `ProjectModule` devient `project`, `MenuLinkModule` devient `menu-link`. La méthode `name()` le donne :

```php
(new MenuLinkModule)->name(); // "menu-link"
```

Ce nom sert dans les adresses de l’admin et de son API (`modules/project/items`). Il sert aussi d’alias du modèle dans la morph map de Laravel : les tables polymorphes d’AdminPHP (blocs, liens entre contenus, versions, verrous) enregistrent `project` plutôt que `App\Models\Project`.

> [!WARNING]
> Renommer la classe d’un module change son nom, donc l’alias enregistré dans ces tables : les blocs, les versions et les liens déjà enregistrés ne retrouveraient plus leur contenu.

## Propriétés du module

Les propriétés protégées du module règlent son comportement. Toutes ont une valeur par défaut, sauf `$model` :

| Propriété | Type | Par défaut | Rôle |
| --- | --- | --- | --- |
| `$model` | `string` | aucune | La classe du modèle Eloquent édité |
| `$title` | `string` | le pluriel du nom | Le nom du module dans la navigation |
| `$description` | `string` | `''` | Une phrase sous le titre du module |
| `$icon` | `string` | `'file-text'` | L’icône Lucide du module |
| `$titleField` | `string` | `'title'` | Le champ qui nomme un contenu |
| `$defaultSort` | `string` | `'-updated_at'` | Le tri initial de la liste |
| `$previewView` | `?string` | `null` | La vue Blade de l’aperçu |
| `$nestingDepth` | `int` | `0` | Le nombre de niveaux d’imbrication |
| `$isSingleton` | `bool` | `false` | Un contenu unique, sans liste |

### Modèle

`$model` est la classe du modèle que le module édite. Les champs du formulaire lisent et écrivent ses attributs :

```php
use App\Models\Project;

protected string $model = Project::class;
```

Donnez au modèle des identifiants ULID (`HasUlids`, avec `$table->ulid('id')->primary()` dans la migration), comme le fait le générateur : un champ `Browser` ne choisit que des contenus identifiés par un ULID.

### Titre et description

`$title` est le nom du module dans la navigation et en tête de sa liste. Sans valeur, AdminPHP le tire du nom du module, au pluriel anglais (`ProjectModule` donne « Projects ») : donnez-le pour un admin en français. `$description` est une phrase affichée sous ce titre :

```php
protected string $title = 'Projets';

protected string $description = 'Les réalisations du cabinet, de l’esquisse à la livraison.';
```

Les méthodes `title()` et `description()` rendent ces valeurs. Surchargez-les pour les calculer, par exemple pour les traduire :

```php
public function title(): string
{
    return __('Projets');
}
```

### Icône

`$icon` est le nom, en kebab case, d’une icône [Lucide](https://lucide.dev) parmi celles que l’admin embarque. Un nom inconnu affiche `file-text` :

```php
protected string $icon = 'briefcase';
```

Les icônes prévues pour les modules :

| Nom | Par exemple pour |
| --- | --- |
| `book-open` | Guides, publications |
| `briefcase` | Projets, références |
| `calendar` | Événements, agenda |
| `file-text` | Pages (par défaut) |
| `folder` | Catégories, dossiers |
| `house` | Page d’accueil |
| `image` | Galeries, photos |
| `layout-grid` | Sections, collections |
| `mail` | Contact, lettres d’information |
| `map-pin` | Adresses, restaurants, agences |
| `megaphone` | Annonces, communiqués |
| `menu` | Menu de navigation |
| `newspaper` | Articles, actualités |
| `shopping-bag` | Produits, boutique |
| `star` | Mises en avant, avis |
| `tag` | Étiquettes |
| `users` | Équipe, intervenants |

Les autres icônes embarquées (`columns`, `images`, `pilcrow`, `square`, `type`, `video`, `quote`, `link`, `list`…) servent aux [blocs](/docs/blocs) et à l’interface.

### Champ titre

`$titleField` est le nom du champ qui nomme un contenu : dans la première colonne de la liste, le fil d’Ariane du formulaire, le sélecteur d’un champ `Browser`, la recherche, et pour le suffixe « (copie) » d’un contenu dupliqué. Par défaut, c’est `title` :

```php
protected string $titleField = 'name';

public function form(): array
{
    return [
        Text::make('name')->label('Nom')->required(),
    ];
}
```

Le champ titre doit être un champ du formulaire. Un contenu dont le titre est vide est nommé par son identifiant.

### Tri par défaut

`$defaultSort` est l’ordre initial de la liste : un nom de colonne, précédé de `-` pour l’ordre décroissant. Par défaut, les derniers contenus modifiés viennent en premier :

```php
protected string $defaultSort = 'title';
```

Ce tri s’applique aussi quand la liste reçoit une colonne qui n’est pas triable. Un module ordonné à la main (`HasPosition`) affiche sa liste dans son ordre tant que rien ne la filtre, ne la cherche ni ne la trie.

### Vue de l’aperçu

`$previewView` est la vue Blade de votre site qui affiche un contenu. Elle active le bouton « Aperçu » du formulaire, qui montre le contenu tel que le formulaire le décrit, sans rien enregistrer :

```php
protected ?string $previewView = 'projects.show';
```

La vue reçoit le contenu dans `$item`, et sous le nom du module en camel case : `$project` pour `ProjectModule`, `$menuLink` pour `MenuLinkModule`. Sans vue (`null`), le module n’a pas d’aperçu. Voir [Aperçu](/docs/apercu).

### Profondeur d’imbrication

`$nestingDepth` est le nombre de niveaux sous lesquels un contenu peut se ranger : `0` pour une liste à plat, `1` pour des contenus et leurs sous-contenus, `2` pour trois niveaux :

```php
use App\Models\MenuLink;

class MenuLinkModule extends Module
{
    protected string $model = MenuLink::class;

    protected string $title = 'Menu';

    protected string $icon = 'menu';

    protected int $nestingDepth = 1;
}
```

Le modèle doit utiliser `HasPosition` et `HasNesting`, sinon le module lève une `LogicException`. Voir [Ordre et arborescences](/docs/arborescences).

### Contenu unique

Avec `$isSingleton`, le module édite un seul contenu, comme la page d’accueil : la navigation ouvre directement son formulaire. Le contenu est créé au premier enregistrement, et ne peut être ni dupliqué ni supprimé :

```php
class HomePageModule extends Module
{
    protected string $model = HomePage::class;

    protected string $title = 'Accueil';

    protected string $icon = 'house';

    protected bool $isSingleton = true;
}
```

`singletonItem()` rend ce contenu, ou `null` tant qu’il n’a pas été enregistré. Voir [Pages uniques](/docs/pages-uniques).

## Méthodes à surcharger

### Le formulaire

`form()` est la seule méthode obligatoire : elle rend la liste des champs du formulaire, dans leur ordre d’affichage. Voir [Formulaires](/docs/formulaires) et [Champs](/docs/champs).

```php
public function form(): array
{
    return [
        Text::make('title')->label('Titre')->required(),
    ];
}
```

### Le nom d’un contenu

`itemTitle()` rend le nom d’un contenu dans la langue demandée. Par défaut, il lit le [champ titre](#champ-titre), se replie sur une autre langue remplie, puis sur l’identifiant. Surchargez-le pour composer un nom :

```php
use Illuminate\Database\Eloquent\Model;

public function itemTitle(Model $model, string $locale): string
{
    $title = parent::itemTitle($model, $locale);

    return $model->year !== null ? "{$title} ({$model->year})" : $title;
}
```

### La recherche

`search()` restreint la requête de la liste aux contenus qui correspondent au terme cherché. Par défaut, elle cherche dans le champ titre, sans tenir compte de la casse, dans toutes les langues s’il est traduit. Elle sert aussi au sélecteur des champs `Browser`, qui passe par la liste. Surchargez-la pour chercher ailleurs :

```php
use Illuminate\Database\Eloquent\Builder;

public function search(Builder $query, string $term): void
{
    $query->where(function (Builder $query) use ($term): void {
        $query->whereLike('title', "%{$term}%")
            ->orWhereLike('reference', "%{$term}%");
    });
}
```

### Colonnes et filtres

`columns()` rend les colonnes de la liste, et `filters()` ses filtres. Par défaut, la liste montre le titre, le statut de publication pour un module publiable, et la date de dernière modification, sans filtre :

```php
use AdminPhp\Modules\Column;
use AdminPhp\Modules\Filter;

public function columns(): array
{
    return [
        Column::make('cover'),
        Column::make('title')->sortable(),
        Column::status(),
        Column::make('category')->sortable(),
        Column::make('updated_at')->label('Modifié')->sortable(),
    ];
}

public function filters(): array
{
    return [
        Filter::make('category'),
        Filter::make('is_featured')->label('À la une'),
    ];
}
```

Une colonne qui porte le nom d’un champ en prend le libellé et le format. Un filtre se fait à partir d’un champ `Select` ou `Toggle`. Voir [Listes](/docs/listes).

### Validation de plusieurs champs

`validateTogether()` vérifie des champs les uns par rapport aux autres, une fois que chacun est valide. Elle rend les erreurs par nom de champ :

```php
use Illuminate\Database\Eloquent\Model;

public function validateTogether(array $values, ?Model $item): array
{
    if (isset($values['starts_on'], $values['ends_on']) && $values['ends_on'] < $values['starts_on']) {
        return ['ends_on' => 'Le chantier doit finir après son début.'];
    }

    return [];
}
```

Voir [Validation](/docs/validation#validation-de-plusieurs-champs).

### Variables de l’aperçu

`previewData()` rend les variables passées à la [vue de l’aperçu](#vue-de-lapercu). Surchargez-la pour en ajouter, en gardant celles par défaut :

```php
use Illuminate\Database\Eloquent\Model;

protected function previewData(Model $item): array
{
    return [
        ...parent::previewData($item),
        'otherProjects' => Project::query()->published()->whereKeyNot($item->getKey())->limit(3)->get(),
    ];
}
```

Pour rendre autre chose qu’une vue, surchargez `preview(Model $item)`, qui rend un `Renderable` ou une chaîne HTML.

## Les traits du modèle

Les fonctionnalités d’un module viennent des traits de son modèle. Le générateur les ajoute selon ses options :

| Trait | Option du générateur | Migration | Ce qu’il active |
| --- | --- | --- | --- |
| `AdminPhp\Concerns\HasPublication` | `--publishable` | `$table->publication()` | En ligne, hors ligne, publication programmée |
| `AdminPhp\Concerns\HasRevisions` | `--revisions` | aucune colonne | Brouillon des contenus publiés, versions restaurables |
| `Spatie\Translatable\HasTranslations` | `--translatable` | colonnes `json` | Champs traduits dans chaque langue |
| `Illuminate\Database\Eloquent\SoftDeletes` | `--trashable` | `$table->softDeletes()` | Corbeille |
| `AdminPhp\Concerns\HasPosition` | `--sortable` | `$table->position()` | Ordre manuel par glisser-déposer |
| `AdminPhp\Concerns\HasNesting` | `--nested` | `$table->nesting()` | Contenus rangés sous d’autres |
| `AdminPhp\Concerns\HasBlocks` | `--blocks` | aucune colonne | Lecture et rendu des blocs |
| `AdminPhp\Concerns\HasRelated` | aucune | aucune colonne | Lecture des contenus choisis dans un `Browser` |

Un modèle complet ressemble à ceci :

```php
namespace App\Models;

use AdminPhp\Concerns\HasBlocks;
use AdminPhp\Concerns\HasPublication;
use AdminPhp\Concerns\HasRelated;
use AdminPhp\Concerns\HasRevisions;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Project extends Model
{
    use HasBlocks, HasPublication, HasRelated, HasRevisions, HasTranslations, HasUlids, SoftDeletes;

    /**
     * @var array<int, string>
     */
    public array $translatable = ['title', 'lead'];
}
```

### Publication

`HasPublication` donne au contenu un statut (en ligne ou hors ligne) et une fenêtre de publication. La migration ajoute ses colonnes avec `$table->publication()`. Le scope `published()` ne garde que les contenus que le site peut montrer à cet instant :

```php
$project = Project::query()->published()->where('slug', $slug)->firstOrFail();
```

`isPublished()` dit si le contenu est publié, et `visibility()` rend sa visibilité (`AdminPhp\Enums\Visibility` : `Draft`, `Scheduled`, `Live` ou `Expired`). Voir [Publication](/docs/publication).

### Brouillons et versions

`HasRevisions`, avec `HasPublication`, garde les modifications d’un contenu publié dans un brouillon jusqu’à leur publication, et l’historique de ses versions publiées. Sans `HasPublication`, le module lève une `LogicException`. Sans `HasRevisions`, enregistrer un contenu publié change le site tout de suite. Voir [Brouillons et versions](/docs/brouillons-et-versions).

### Traductions

`HasTranslations`, du paquet `spatie/laravel-translatable`, permet les champs `->translatable()`. Chaque attribut traduit figure dans `$translatable`, et sa colonne est en `json` :

```php
public array $translatable = ['title', 'lead', 'slug'];
```

Un champ traduit dont l’attribut manque dans `$translatable` lève une `LogicException` à l’enregistrement. Voir [Traductions](/docs/traductions).

### Corbeille

Avec `SoftDeletes` de Laravel, un contenu supprimé passe d’abord par la corbeille, d’où il peut être restauré. Un [contenu unique](#contenu-unique) n’a pas de corbeille.

### Ordre manuel

`HasPosition` laisse les éditeurs ordonner les contenus à la main, par glisser-déposer dans la liste. Un nouveau contenu se place en dernier. La migration ajoute la colonne avec `$table->position()`, et le scope `ordered()` lit les contenus dans cet ordre :

```php
$projects = Project::query()->published()->ordered()->get();
```

### Imbrication

`HasNesting`, avec `HasPosition`, range un contenu sous un autre du même module, jusqu’à la [profondeur](#profondeur-dimbrication) du module. La migration ajoute la colonne `parent_id` avec `$table->nesting()`. Le trait donne les relations `parent()` et `children()`, et le scope `roots()` :

```php
$menu = MenuLink::query()->roots()->ordered()->with('children')->get();
```

Avec `SoftDeletes`, un contenu part à la corbeille avec ses descendants, et revient avec eux.

### Blocs

`HasBlocks` donne la relation `blocks()` et la méthode `renderBlocks()`, qui affiche sur le site les blocs d’un champ `Blocks`. Voir [Blocs](/docs/blocs).

```blade
{{ $project->renderBlocks() }}
```

### Liens vers d’autres contenus

`HasRelated` lit avec `related()` les contenus choisis dans un champ `Browser` du module, dans leur ordre. Seuls les contenus que le site peut montrer sont rendus, sauf avec `onlyPublished: false` :

```php
$relatedProjects = $project->related('related_projects');
```

Voir [Liens entre contenus](/docs/relations).

## Déclarer les modules

### Le fichier des modules

Les modules sont déclarés dans `routes/adminphp.php`, avec la façade `AdminPhpRoutes`. Ils apparaissent dans la navigation dans l’ordre de ce fichier :

```php
use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\ArticleModule;
use App\AdminPhp\Modules\HomePageModule;
use App\AdminPhp\Modules\MenuLinkModule;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(HomePageModule::class);
AdminPhpRoutes::module(ProjectModule::class);
AdminPhpRoutes::module(ArticleModule::class);
AdminPhpRoutes::module(MenuLinkModule::class);
```

Le fichier est lu à chaque démarrage de l’application, même quand les routes sont en cache. Son chemin est la clé `routes` de `config/adminphp.php`. Le générateur `adminphp:make:module` y ajoute les modules qu’il crée.

### Depuis le code

Un module peut aussi être enregistré depuis le code, par exemple dans le `boot()` d’un service provider, avec `registerModules()` :

```php
use AdminPhp\AdminPhp;
use App\AdminPhp\Modules\ProjectModule;

public function boot(): void
{
    app(AdminPhp::class)->registerModules([ProjectModule::class]);
}
```

`registerModule()` enregistre un seul module et le rend. Les routes de l’admin d’un module enregistré après le démarrage d’AdminPHP sont ajoutées aussitôt.
