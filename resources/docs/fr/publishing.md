# Publication

- [Introduction](#introduction)
- [Rendre un modèle publiable](#rendre-un-modele-publiable)
    - [Le trait HasPublication](#le-trait-haspublication)
    - [Les colonnes de la migration](#les-colonnes-de-la-migration)
- [Publier dans l’admin](#publier-dans-ladmin)
    - [Publier un contenu](#publier-un-contenu)
    - [Programmer une publication](#programmer-une-publication)
    - [Dépublier un contenu](#depublier-un-contenu)
    - [Enregistrer un contenu publié](#enregistrer-un-contenu-publie)
    - [Dans la liste et le tableau de bord](#dans-la-liste-et-le-tableau-de-bord)
- [Lire les contenus publiés](#lire-les-contenus-publies)
    - [Le scope published](#le-scope-published)
    - [Statut et date de publication](#statut-et-date-de-publication)
    - [Visibilité](#visibilite)

## Introduction

Un contenu publiable est en ligne ou hors ligne. Les éditeurs le rédigent hors ligne, le publient quand il est prêt, le dépublient au besoin, et peuvent programmer une date de mise en ligne et une date de retrait. Sur le site, vous ne lisez que les contenus en ligne à cet instant, avec le scope `published()`.

La publication vient du trait `HasPublication` du modèle. Ajoutez `HasRevisions` pour que les modifications d’un contenu publié attendent dans un brouillon au lieu de changer le site aussitôt : voir [Brouillons et versions](/docs/drafts-and-revisions).

## Rendre un modèle publiable

### Le trait HasPublication

Le générateur ajoute le trait avec l’option `--publishable` (ou `--revisions`, qui l’implique) :

```bash
php artisan adminphp:make:module Project --publishable
```

Vous pouvez aussi l’ajouter à un modèle existant :

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublication;
    use HasUlids;
}
```

Le module du modèle devient publiable de lui-même : le formulaire gagne le bouton « Publier » et la carte « Publication », la liste ses onglets et sa colonne de statut. Rien n’est à déclarer sur le module.

Un nouveau contenu est hors ligne. Le trait déclare les casts de ses colonnes : `status` en enum `PublicationStatus`, les trois dates en `datetime`.

### Les colonnes de la migration

La macro `$table->publication()` ajoute les colonnes dont le trait a besoin :

```php
Schema::create('projects', function (Blueprint $table) {
    $table->ulid('id')->primary();
    $table->string('title');
    $table->string('slug')->unique();
    $table->publication();
    $table->timestamps();
});
```

| Colonne | Type | Rôle |
| --- | --- | --- |
| `status` | Texte, `draft` par défaut | `draft` (hors ligne) ou `published` (publié) |
| `published_at` | Date, nullable | La date de la première publication |
| `publish_start_at` | Date, nullable | Le début de la publication programmée |
| `publish_end_at` | Date, nullable | La fin de la publication programmée |

La macro ajoute aussi un index sur `status`, `publish_start_at` et `publish_end_at`, celui dont se sert le scope `published()`.

## Publier dans l’admin

### Publier un contenu

Un contenu hors ligne s’enregistre tout seul pendant que vous écrivez (voir [Formulaires](/docs/forms#quand-les-modifications-sont-enregistrees)), et reste hors ligne. « Publier » le met en ligne avec les modifications du formulaire, enregistrées ou non. Sur un nouveau contenu, « Publier » l’enregistre puis le publie.

Avant de publier, AdminPHP valide le contenu en entier : un contenu dont un champ obligatoire est vide, ou dont une valeur n’est plus valide, n’est pas publié, et les champs à corriger s’affichent.

Une fois le contenu publié, le bouton devient « Publié » et reste inactif tant qu’il n’y a rien de nouveau à mettre en ligne. Il redevient « Publier les modifications » dès qu’un champ ou une date de programmation change. La carte « Publication » indique « Publié pour la première fois le … ».

### Programmer une publication

Dans la carte « Publication » de la colonne de côté, le lien « Programmer la publication » ouvre deux dates :

- « Visible à partir du » : le contenu est en ligne à partir de cette date et de cette heure ;
- « Jusqu’au » : il n’est plus en ligne à partir de celle-ci.

Les dates s’appliquent à la prochaine publication : choisissez-les, puis cliquez sur « Publier ». Laissées vides, le contenu est en ligne tout de suite, sans fin. La date de fin doit suivre la date de début, ou l’instant présent quand il n’y a pas de date de début.

Aucune tâche planifiée n’est nécessaire : un contenu programmé est publié dès qu’on clique sur « Publier », et c’est le scope `published()` qui le montre ou le cache selon l’heure de la requête. En attendant sa date de début, son badge indique « Programmé » ; après sa date de fin, « Expiré ».

> [!NOTE]
> La carte « Publication » apparaît une fois le contenu enregistré. Pour programmer un nouveau contenu, enregistrez-le d’abord.

> [!WARNING]
> L’action groupée « Publier » de la liste publie sans dates : elle retire la programmation des contenus sélectionnés. Programmez depuis le formulaire.

### Dépublier un contenu

Le bouton « Dépublier » de la carte « Publication », après confirmation, retire un contenu publié du site. Il repasse hors ligne et garde ses dates : `published_at` reste celle de la première publication.

### Enregistrer un contenu publié

Ce que fait « Enregistrer » (ou ⌘/Ctrl+S) sur un contenu publié dépend du modèle :

- sans `HasRevisions`, les modifications sont enregistrées sur le contenu, et le site les montre tout de suite ;
- avec `HasRevisions`, elles s’enregistrent pendant que vous écrivez et attendent dans un brouillon, et le site garde la version publiée jusqu’à « Publier les modifications ».

Voir [Brouillons et versions](/docs/drafts-and-revisions).

### Dans la liste et le tableau de bord

La liste d’un module publiable sépare ses contenus en onglets, « Tous », « Publiés » et « Hors ligne », et sa colonne de statut montre la visibilité de chacun : « En ligne », « Programmé », « Expiré » ou « Hors ligne ». Plusieurs contenus se publient ou se dépublient d’un coup avec les actions groupées. Voir [Listes](/docs/listings).

Sur le [tableau de bord](/docs/dashboard), la carte du module compte ses contenus en ligne et hors ligne.

## Lire les contenus publiés

### Le scope published

Le scope `published()` ne garde que les contenus que le site peut montrer à cet instant : publiés, et dans leur fenêtre de publication s’ils sont programmés.

```php
use App\Models\Project;

$project = Project::query()->published()->where('slug', $slug)->firstOrFail();

$latestProjects = Project::query()
    ->published()
    ->latest('published_at')
    ->limit(6)
    ->get();
```

> [!WARNING]
> Sans `published()`, une requête renvoie aussi les contenus hors ligne, programmés plus tard ou expirés. Ajoutez-le à chaque requête du site.

### Statut et date de publication

`isPublished()` dit si le contenu est publié, sans tenir compte des dates de programmation. `status` est un enum `AdminPhp\Enums\PublicationStatus`, `Draft` ou `Published`, et les dates sont des instances de Carbon :

```php
use AdminPhp\Enums\PublicationStatus;

$project->isPublished();                              // true pour un contenu publié, même programmé
$project->status === PublicationStatus::Published;   // La même chose
$project->published_at?->translatedFormat('j F Y');  // Pour un « Publié le … » sur la page du projet
```

`published_at` est la date de la première publication : elle ne change ni quand le contenu est publié à nouveau, ni quand il est dépublié.

### Visibilité

`visibility()` dit ce que le site montre maintenant, statut et dates compris. Elle renvoie un enum `AdminPhp\Enums\Visibility` :

| Cas | Contenu | Libellé dans l’admin |
| --- | --- | --- |
| `Visibility::Draft` | Pas publié | Hors ligne |
| `Visibility::Scheduled` | Publié, sa date de début n’est pas encore là | Programmé |
| `Visibility::Live` | Publié et visible | En ligne |
| `Visibility::Expired` | Publié, sa date de fin est passée | Expiré |

```php
use AdminPhp\Enums\Visibility;

if ($project->visibility() === Visibility::Scheduled) {
    // Annoncer le projet avant sa mise en ligne.
}
```
