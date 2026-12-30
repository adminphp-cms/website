# Brouillons et versions

- [Introduction](#introduction)
- [Activer les brouillons](#activer-les-brouillons)
- [Le brouillon d’un contenu publié](#le-brouillon-dun-contenu-publie)
    - [Enregistrer des modifications](#enregistrer-des-modifications)
    - [Ce que le brouillon contient](#ce-que-le-brouillon-contient)
    - [Publier les modifications](#publier-les-modifications)
    - [Abandonner les modifications](#abandonner-les-modifications)
    - [Dépublier un contenu avec un brouillon](#depublier-un-contenu-avec-un-brouillon)
- [Les versions publiées](#les-versions-publiees)
    - [Restaurer une version](#restaurer-une-version)
- [Suivre les brouillons](#suivre-les-brouillons)
- [Lire les brouillons et les versions dans le code](#lire-les-brouillons-et-les-versions-dans-le-code)
- [Sans HasRevisions](#sans-hasrevisions)

## Introduction

Sur un site en ligne, corriger un contenu publié ne doit pas changer la page sous les yeux des visiteurs avant que la correction soit prête. Avec le trait `HasRevisions`, les modifications enregistrées sur un contenu publié attendent dans un brouillon, à part de la version en ligne, jusqu’à ce qu’un éditeur les publie. Chaque publication est gardée comme une version, que l’on peut restaurer.

Le site n’a rien à changer : vos requêtes lisent toujours la version publiée, puisque le brouillon est rangé ailleurs.

## Activer les brouillons

Ajoutez `HasRevisions` à un modèle qui utilise déjà `HasPublication`, ou générez le module avec `--revisions`, qui ajoute les deux :

```bash
php artisan adminphp:make:module Article --revisions
```

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use AdminPhp\Concerns\HasRevisions;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    use HasPublication;
    use HasRevisions;
    use HasUlids;
}
```

Aucune colonne n’est à ajouter au modèle : brouillons et versions sont rangés dans la table `adminphp_revisions`, créée par `php artisan adminphp:install`.

> [!WARNING]
> `HasRevisions` sans `HasPublication` lève une `LogicException` (« add HasPublication »). Un brouillon n’a de sens que pour un contenu publié.

## Le brouillon d’un contenu publié

### Enregistrer des modifications

Les modifications [s’enregistrent toutes seules](/docs/forms#quand-les-modifications-sont-enregistrees) peu après que vous arrêtez d’écrire. Tant qu’un contenu n’est pas publié, elles sont écrites sur le contenu : personne ne le voit encore, il n’y a rien à protéger.

Une fois le contenu publié, elles vont dans son brouillon, et le site garde la version en ligne. L’en-tête du formulaire indique « Enregistré, non publié », et la carte « Publication » rappelle « Des modifications enregistrées attendent d’être publiées », avec la date et l’auteur du dernier enregistrement.

Un contenu a un seul brouillon : chaque enregistrement le complète, quelle que soit la personne qui enregistre. En rouvrant le formulaire, les éditeurs retrouvent le brouillon, pas la version en ligne.

### Ce que le brouillon contient

Le brouillon garde tout le formulaire : les champs du modèle, mais aussi les [blocs](/docs/blocks), les lignes d’un répéteur et les [liens vers d’autres contenus](/docs/relations). Tant qu’il n’est pas publié, le site garde les blocs et les liens de la version en ligne.

Chaque enregistrement valide les champs envoyés. La validation complète du contenu a lieu à la publication.

> [!NOTE]
> L’[aperçu](/docs/preview) montre le formulaire tel qu’il est édité : brouillon et modifications non enregistrées compris.

### Publier les modifications

Sur un contenu publié qui a un brouillon, le bouton « Publier » devient « Publier les modifications ». Il valide le contenu en entier, brouillon et modifications non enregistrées compris, l’écrit sur le contenu, supprime le brouillon et garde la nouvelle version dans l’historique. Si un champ n’est pas valide, rien n’est publié et le brouillon reste.

Les dates de programmation s’appliquent à cette publication comme aux autres (voir [Publication](/docs/publishing#programmer-une-publication)).

### Abandonner les modifications

Le bouton « Abandonner les modifications » de la carte « Publication » supprime le brouillon, après confirmation : le formulaire revient à la version en ligne. Le message « Modifications abandonnées » le confirme.

### Dépublier un contenu avec un brouillon

« Dépublier » un contenu qui a un brouillon applique le brouillon au contenu : une fois hors ligne, ses modifications n’ont plus besoin d’être tenues à part. Le formulaire ne perd rien de ce qui a été enregistré.

## Les versions publiées

Chaque publication d’un contenu qui utilise `HasRevisions` est gardée. La carte « Versions publiées », dans la colonne de côté du formulaire, liste les 50 plus récentes, de la plus récente à la plus ancienne : la date de publication, la personne qui a publié, et « dernière publiée » sur la première. Avant la première publication, elle indique « Aucune version publiée pour l’instant ».

### Restaurer une version

Le lien « Restaurer » d’une version, après confirmation, la reprend comme brouillon :

- sur un contenu publié, la version restaurée attend dans le brouillon, et le site ne change qu’à « Publier les modifications » ;
- sur un contenu hors ligne, elle est enregistrée sur le contenu, comme tout enregistrement d’un contenu hors ligne.

Le message « Version restaurée, à publier » le confirme. Si le formulaire a des modifications non enregistrées, l’admin prévient qu’elles seront perdues.

> [!WARNING]
> Une version est restaurée à travers le formulaire actuel du module, et validée comme un enregistrement. Une version gardée avant un changement du formulaire, un champ devenu obligatoire par exemple, peut ne plus être valide : l’admin montre alors les champs à corriger, et rien n’est restauré.

## Suivre les brouillons

Les contenus qui attendent une publication se retrouvent à plusieurs endroits de l’admin :

- dans la liste du module, l’onglet « À publier » les regroupe, et le badge « À publier » les signale dans la colonne de statut (voir [Listes](/docs/listings)) ;
- sur le [tableau de bord](/docs/dashboard), vos propres brouillons viennent en premier, chaque module compte les contenus « à publier », et « Activité récente » montre qui a enregistré des modifications ou publié, et quand.

## Lire les brouillons et les versions dans le code

Le trait ajoute deux relations au modèle. `draftRevision` donne le brouillon en attente, ou `null` ; `revisions` donne le brouillon et les versions publiées, des plus récents aux plus anciens. Ce sont des modèles `AdminPhp\Models\Revision` :

| Attribut | Contenu |
| --- | --- |
| `status` | `RevisionStatus::Draft` pour le brouillon, `RevisionStatus::Published` pour une version publiée |
| `payload` | Le contenu, dans la forme du formulaire du module (un tableau par nom de champ) |
| `user` | La personne qui a enregistré le brouillon ou publié la version (relation vers `AdminPhp\Models\User`) |
| `created_at`, `updated_at` | Les dates de création et de dernière mise à jour |

```php
use AdminPhp\Enums\RevisionStatus;

$hasPendingChanges = $article->draftRevision()->exists();

$publications = $article->revisions()
    ->where('status', RevisionStatus::Published)
    ->with('user')
    ->get();

foreach ($publications as $revision) {
    echo $revision->created_at->format('d/m/Y H:i').' par '.($revision->user?->name ?? 'inconnu');
}
```

## Sans HasRevisions

Un modèle publiable sans `HasRevisions` n’a ni brouillon ni versions :

- enregistrer un contenu publié change le site tout de suite ;
- « Publier » sert à mettre un contenu hors ligne en ligne, ou à appliquer de nouvelles dates de programmation ;
- la liste n’a pas d’onglet « À publier », le formulaire pas de carte « Versions publiées », et le tableau de bord ne montre pas l’activité de ce module.

Gardez ce mode pour les contenus courts ou peu exposés, des liens de menu ou des étiquettes par exemple, et `HasRevisions` pour les pages et les articles relus avant publication.
