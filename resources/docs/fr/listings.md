# Listes

- [Introduction](#introduction)
- [Colonnes](#colonnes)
    - [Colonnes par défaut](#colonnes-par-defaut)
    - [Déclarer les colonnes](#declarer-les-colonnes)
    - [Intitulé d’une colonne](#intitule-dune-colonne)
    - [La colonne du titre](#la-colonne-du-titre)
    - [La colonne de statut](#la-colonne-de-statut)
    - [Format selon le champ](#format-selon-le-champ)
    - [Colonnes hors formulaire](#colonnes-hors-formulaire)
    - [Images](#images)
- [Tri](#tri)
    - [Colonnes triables](#colonnes-triables)
    - [Tri par défaut](#tri-par-defaut)
- [Filtres](#filtres)
    - [Filtrer sur une liste de choix](#filtrer-sur-une-liste-de-choix)
    - [Filtrer sur un interrupteur](#filtrer-sur-un-interrupteur)
- [Recherche](#recherche)
    - [Rechercher dans d’autres colonnes](#rechercher-dans-dautres-colonnes)
- [Vues de publication](#vues-de-publication)
- [Corbeille](#corbeille)
    - [Restaurer ou supprimer définitivement](#restaurer-ou-supprimer-definitivement)
- [Actions groupées](#actions-groupees)
- [Duplication](#duplication)
- [Pagination](#pagination)
- [Listes ordonnées à la main](#listes-ordonnees-a-la-main)

## Introduction

Chaque module a sa liste dans l’admin : c’est la page qui s’ouvre depuis le menu. Elle montre les contenus du module en tableau, avec des colonnes, un tri, des filtres, une recherche et, selon les traits du modèle, des vues de publication, une corbeille et des actions sur plusieurs contenus à la fois.

Tout se déclare sur la classe du module, dans les méthodes `columns()` et `filters()` et la propriété `$defaultSort`. Une colonne ou un filtre porte le nom d’un champ du formulaire : il en reprend l’intitulé et le format, sans rien répéter.

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Date;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Text;
use AdminPhp\Fields\Toggle;
use AdminPhp\Modules\Column;
use AdminPhp\Modules\Filter;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $defaultSort = '-completed_on';

    public function form(): array
    {
        return [
            Text::make('title')->label('Titre')->required(),
            Image::make('cover')->label('Couverture')->inSidebar(),
            Select::make('category')->label('Catégorie')->options([
                'housing' => 'Logement',
                'school' => 'École',
                'renovation' => 'Rénovation',
            ])->inSidebar(),
            Toggle::make('is_featured')->label('À la une')->inSidebar(),
            Date::make('completed_on')->label('Livraison'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::make('cover'),
            Column::make('title')->sortable(),
            Column::status(),
            Column::make('category')->sortable(),
            Column::make('is_featured')->label('Une'),
            Column::make('completed_on')->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::make('category'),
            Filter::make('is_featured'),
        ];
    }
}
```

## Colonnes

### Colonnes par défaut

Un module qui ne déclare pas `columns()` montre trois colonnes : le titre (triable), le statut de publication si le modèle utilise `HasPublication`, et la date de dernière modification, « Modifié » (triable).

### Déclarer les colonnes

Surchargez `columns()` et renvoyez une liste de `Column`, dans l’ordre d’affichage. `Column::make()` prend le nom d’un champ du formulaire ou d’un attribut du modèle :

```php
use AdminPhp\Modules\Column;

public function columns(): array
{
    return [
        Column::make('title')->sortable(),
        Column::make('category'),
        Column::make('updated_at')->label('Modifié')->sortable(),
    ];
}
```

Déclarer `columns()` remplace toutes les colonnes par défaut : ajoutez vous-même le titre, le statut et la date si vous les voulez.

### Intitulé d’une colonne

Une colonne prend l’intitulé (`label()`) du champ du même nom. Sans champ, elle prend le nom de l’attribut mis en forme : `updated_at` devient « Updated At ». Donnez un autre intitulé avec `label()` :

```php
Column::make('is_featured')->label('Une'),
Column::make('created_at')->label('Créé'),
```

### La colonne du titre

La colonne qui porte le nom du champ titre du module (`$titleField`, `title` par défaut) est un lien vers le formulaire du contenu. Elle montre son titre dans la langue par défaut, ou dans une autre langue remplie s’il n’est pas traduit. Le cadenas et le nom d’une personne s’y affichent quand quelqu’un d’autre est en train de modifier ce contenu (voir [Verrous d’édition](/docs/locks)).

```php
class ArchitectModule extends Module
{
    protected string $titleField = 'name';

    public function columns(): array
    {
        return [
            Column::make('name')->sortable(), // Le lien vers le formulaire
            Column::make('city'),
        ];
    }
}
```

> [!WARNING]
> Sans la colonne du titre, les lignes de la liste ne mènent plus au formulaire. Gardez-la dans `columns()`.

### La colonne de statut

`Column::status()` montre où en est la publication de chaque contenu : « En ligne », « Programmé », « Expiré » ou « Hors ligne », et le badge « À publier » quand des modifications attendent dans un brouillon (voir [Publication](/docs/publishing) et [Brouillons et versions](/docs/drafts-and-revisions)). Dans la corbeille, elle affiche « À la corbeille ».

```php
Column::status(),
```

La colonne s’intitule « Statut » et ne se trie pas : `sortable()` n’a pas d’effet sur elle. Sur un module sans `HasPublication`, elle reste vide.

### Format selon le champ

Une colonne montre la valeur dans le format de son champ :

| Champ | Ce que montre la colonne |
| --- | --- |
| `Text`, `Slug` | Le texte, dans la langue par défaut pour un champ traduit |
| `Select` | L’intitulé de l’option, ou des options séparées par des virgules pour un choix multiple |
| `Toggle` | Une coche, ou un tiret |
| `Date` | La date, ou la date et l’heure avec `withTime()` |
| `Image` | Une vignette de l’image |

Les champs `RichText`, `Blocks`, `Repeater` et `Browser` n’ont pas de format de liste : une colonne à leur nom lève une `LogicException` (« cannot be shown as a listing column »). Une cellule vide affiche un tiret.

### Colonnes hors formulaire

Une colonne qui ne correspond à aucun champ montre l’attribut du modèle. Son format vient des casts du modèle : `created_at` et `updated_at`, ou un cast `datetime`, donnent une date et une heure ; un cast `date` une date ; un cast `boolean` une coche ; le reste du texte. Un enum adossé montre sa valeur.

```php
// Dans le modèle Project : 'visited_at' => 'datetime', 'is_archived' => 'boolean'

Column::make('visited_at')->label('Visite')->sortable(),
Column::make('is_archived')->label('Archivé'),
Column::make('reference')->label('Référence'),
```

### Images

Une colonne sur un champ `Image` montre une petite vignette de l’image choisie, et rien quand aucune image n’est choisie. Son intitulé n’est pas affiché en tête de colonne, pour garder la colonne étroite. Les images d’une page de la liste sont chargées en une seule requête.

```php
Column::make('cover'),
```

## Tri

### Colonnes triables

Une colonne avec `sortable()` se trie d’un clic sur son en-tête : un premier clic trie par ordre croissant, le suivant par ordre décroissant. Le tri choisi reste dans l’adresse de la page.

```php
Column::make('title')->sortable(),
Column::make('category')->sortable(),
```

Une colonne sur un champ traduit se trie selon sa valeur dans la langue par défaut. À valeur égale, les contenus sont départagés par leur clé primaire.

### Tri par défaut

`$defaultSort` donne l’ordre de la liste tant que personne n’a cliqué sur une colonne : le nom d’une colonne ou d’un attribut, précédé de « - » pour l’ordre décroissant. Il vaut `-updated_at` par défaut, les derniers contenus modifiés en tête :

```php
protected string $defaultSort = 'title';           // De A à Z
protected string $defaultSort = '-completed_on';   // Les livraisons les plus récentes en tête
```

Le tri par défaut n’a pas besoin d’une colonne déclarée ni triable. Un tri demandé sur une colonne non triable est ignoré au profit du tri par défaut.

## Filtres

Les filtres s’affichent en listes déroulantes au-dessus de la liste, à côté de la recherche. Un filtre se fait à partir d’un champ `Select` ou `Toggle` du formulaire, du même nom :

```php
use AdminPhp\Modules\Filter;

public function filters(): array
{
    return [
        Filter::make('category'),
        Filter::make('is_featured')->label('Mis en avant'),
    ];
}
```

Le filtre prend l’intitulé du champ, ou celui donné à `label()`. Chaque liste commence par « Catégorie : tous », qui retire le filtre. Les filtres choisis restent dans l’adresse de la page, et une valeur qui n’est pas une option est ignorée.

> [!WARNING]
> Un filtre sur un autre type de champ, ou sur un nom qui n’est pas un champ, lève une `LogicException` (« needs a Select or Toggle field of the same name »).

### Filtrer sur une liste de choix

Les options du filtre sont celles du `Select` : un tableau, un enum adossé ou une closure. Sur un choix multiple (`multiple()`), le filtre garde les contenus dont la liste contient l’option choisie :

```php
Select::make('tags')->label('Étiquettes')->options([1 => 'Bois', 2 => 'Pierre', 3 => 'Béton'])->multiple(),

// ...

Filter::make('tags'),
```

### Filtrer sur un interrupteur

Un filtre sur un `Toggle` propose « Oui » et « Non ».

```php
Toggle::make('is_featured')->label('À la une'),

// ...

Filter::make('is_featured'),
```

## Recherche

Le champ « Rechercher » de la liste cherche le texte tapé dans le titre des contenus (le champ `$titleField`), sans tenir compte des majuscules, et dans toutes les langues pour un titre traduit. La liste se met à jour pendant la frappe. La recherche reste dans l’adresse de la page, et se combine avec les filtres et les vues.

### Rechercher dans d’autres colonnes

Surchargez `search()` pour chercher ailleurs. Elle reçoit la requête Eloquent des contenus du module et le texte tapé, et restreint la requête :

```php
use Illuminate\Database\Eloquent\Builder;

public function search(Builder $query, string $term): void
{
    $pattern = '%'.addcslashes($term, '%_\\').'%';

    $query->where(function (Builder $query) use ($pattern): void {
        $query->whereLike('title', $pattern)
            ->orWhereLike('reference', $pattern)
            ->orWhereLike('city', $pattern);
    });
}
```

> [!WARNING]
> Groupez vos conditions dans un `where(function ...)` comme ci-dessus. Un `orWhere()` laissé seul s’ajouterait aux filtres et aux vues, et ferait revenir des contenus qu’ils excluent.

## Vues de publication

Au-dessus de la liste d’un module publiable, des onglets séparent les contenus selon leur publication, avec le nombre de contenus de chacun, recherche et filtres compris :

| Onglet | Contenus | Présent quand le modèle utilise |
| --- | --- | --- |
| Tous | Tous les contenus, hors corbeille | `HasPublication` ou `SoftDeletes` |
| Publiés | Les contenus publiés, programmés et expirés compris | `HasPublication` |
| Hors ligne | Les contenus jamais publiés ou dépubliés | `HasPublication` |
| À publier | Les contenus publiés dont des modifications attendent | `HasRevisions` |
| Corbeille | Les contenus mis à la corbeille | `SoftDeletes` |

Voir [Publication](/docs/publishing) et [Brouillons et versions](/docs/drafts-and-revisions).

## Corbeille

Avec le trait `SoftDeletes` de Laravel sur le modèle, un contenu supprimé passe d’abord par une corbeille. Ajoutez la colonne avec `$table->softDeletes()` dans la migration :

```php
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;
}
```

Dans le formulaire, le menu « Plus d’actions » propose « Mettre à la corbeille », après confirmation. Le contenu quitte alors la liste et le site : les requêtes Eloquent l’excluent.

> [!NOTE]
> Sans `SoftDeletes`, l’admin ne propose aucune suppression : un contenu ne peut être que dépublié. Une [page unique](/docs/singletons) n’a jamais de corbeille.

### Restaurer ou supprimer définitivement

Dans l’onglet « Corbeille », sélectionnez des contenus pour les « Restaurer » ou les « Supprimer définitivement ». Un contenu restauré revient tel qu’il était, avec son adresse : un contenu à la corbeille garde son slug, qu’aucun autre contenu ne peut prendre.

La suppression définitive, demandée après confirmation, efface le contenu avec tout ce qu’AdminPHP garde pour lui : ses blocs, ses versions, ses liens vers d’autres contenus, les liens des autres contenus vers lui, et l’usage de ses images dans la médiathèque. Elle est irréversible.

## Actions groupées

Sur un module publiable ou avec une corbeille, une case à cocher précède chaque ligne, et « Tout sélectionner » coche toute la page. Une fois des contenus sélectionnés, les actions remplacent les filtres :

| Action | Disponible avec | Effet |
| --- | --- | --- |
| Publier | `HasPublication` | Publie chaque contenu, avec son brouillon |
| Dépublier | `HasPublication` | Retire chaque contenu du site, après confirmation |
| Mettre à la corbeille | `SoftDeletes` | Met chaque contenu à la corbeille |
| Restaurer | `SoftDeletes`, dans la corbeille | Fait revenir chaque contenu |
| Supprimer définitivement | `SoftDeletes`, dans la corbeille | Efface chaque contenu, après confirmation |

Une action porte sur 100 contenus au plus. Un contenu qui ne peut pas la recevoir est laissé de côté, et reste sélectionné : un contenu qu’une autre personne est en train de modifier, ou un contenu à publier dont un champ n’est plus valide. Le message indique combien de contenus ont été traités et combien restent « à compléter avant publication ».

> [!WARNING]
> « Publier » depuis la liste met chaque contenu en ligne tout de suite, sans dates de début ni de fin : la programmation d’un contenu publié ainsi est retirée. Programmez depuis le formulaire (voir [Publication](/docs/publishing#programmer-une-publication)).

## Duplication

Dans le formulaire d’un contenu enregistré, le menu « Plus d’actions » propose « Dupliquer ». La copie est créée hors ligne et ouverte aussitôt :

- elle reprend le contenu tel qu’il est édité, brouillon en attente compris ;
- son titre finit par « (copie) » en français, « (copy) » en anglais : chaque langue a le sien ;
- son adresse est refaite à partir de ce nouveau titre (`charpente-copie`) ;
- ses blocs sont copiés, et ses liens vers d’autres contenus aussi.

Les modifications non enregistrées ne sont pas copiées : l’admin le rappelle avant de dupliquer. Une page unique ne se duplique pas.

## Pagination

La liste montre 30 contenus par page. Sous la liste, « Précédente » et « Suivante » changent de page, avec « Page 2 sur 5 ». La page reste dans l’adresse ; changer de recherche, de filtre, de vue ou de tri revient à la première page.

## Listes ordonnées à la main

Un module dont le modèle utilise `HasPosition` montre ses contenus dans leur ordre, que l’on change par glisser-déposer, et sous leur parent avec `HasNesting`. Cette liste n’a ni colonnes, ni cases à cocher, ni pages : elle montre tout. Dès qu’une recherche, un filtre, un onglet autre que « Tous » ou un tri la restreint, la liste redevient un tableau, trié selon `$defaultSort`. Voir [Ordre et arborescences](/docs/trees).
