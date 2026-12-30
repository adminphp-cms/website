# Tableau de bord

- [Introduction](#introduction)
- [Reprendre où vous en étiez](#reprendre-ou-vous-en-etiez)
- [Les contenus](#les-contenus)
    - [Titre, icône et description](#titre-icone-et-description)
    - [Où en est chaque module](#ou-en-est-chaque-module)
    - [Les pages uniques](#les-pages-uniques)
- [Activité récente](#activite-recente)
    - [Ce qui est enregistré](#ce-qui-est-enregistre)
    - [Ce qui ne l’est pas](#ce-qui-ne-lest-pas)
- [Derniers fichiers et utilisateurs](#derniers-fichiers-et-utilisateurs)
- [Les données du tableau de bord](#les-donnees-du-tableau-de-bord)

## Introduction

Le tableau de bord est la première page de l’admin, à l’adresse de l’admin (`/admin` par défaut). Il salue l’utilisateur (« Bonjour, Claire », « Bonsoir » à partir de 18 heures), rappelle la date, puis s’ouvre sur ce qui reste à finir. En dessous, des cartes montrent les contenus, les derniers fichiers, l’activité de l’équipe et les utilisateurs.

Il se construit à partir de vos modules, sans rien à configurer. La carte des utilisateurs n’apparaît qu’aux administrateurs.

## Reprendre où vous en étiez

Le haut de la page montre jusqu’à quatre contenus à finir, le plus récent d’abord et en grand, avec sa couverture :

- « À publier » : vos propres brouillons sur des contenus publiés, dans les modules avec `HasRevisions` ;
- « Jamais publié » : les contenus de toute l’équipe qui n’ont jamais été mis en ligne.

Quand rien n’attend, la page demande « Que voulez-vous écrire ? », avec un bouton pour chaque module.

## Les contenus

Chaque module déclaré dans `routes/adminphp.php` a sa ligne dans la carte « Contenus », dans l’ordre de déclaration, comme dans le menu. Cliquer dessus ouvre la liste du module ; le bouton « + » (« Créer dans Projets ») ouvre directement le formulaire d’un nouveau contenu.

Sans aucun module, le tableau de bord affiche « Aucun module pour l’instant ». Voir [Premier module](/docs/first-module) pour en créer un.

### Titre, icône et description

La ligne reprend le titre et l’icône du module. La description n’apparaît que pour une page unique sans publication :

```php
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $title = 'Projets';

    protected string $description = 'Nos réalisations, du croquis au chantier.';

    protected string $icon = 'briefcase';
}
```

`$icon` est un nom d’icône [Lucide](https://lucide.dev) en minuscules avec tirets (`file-text`, `newspaper`, `briefcase`, `calendar`…), `file-text` par défaut. Voir [Modules](/docs/modules).

### Où en est chaque module

Sous son titre, un module publiable (dont le modèle utilise `HasPublication`) dit où en sont ses contenus, par exemple « 24 en ligne, 2 à publier ». Chaque partie n’apparaît que si elle n’est pas à zéro :

| Texte | Contenus comptés |
| --- | --- |
| « 24 en ligne » | Les contenus publiés |
| « 2 hors ligne » | Les contenus jamais publiés ou dépubliés |
| « 2 à publier » | Les contenus publiés dont des modifications attendent dans un brouillon (modules avec `HasRevisions`) |

Les autres modules montrent leur nombre de contenus. Les contenus à la corbeille ne comptent pas. Un module vide affiche « Rien encore, lancez-vous ».

> [!NOTE]
> « En ligne » compte les contenus au statut publié, y compris ceux dont la [fenêtre de publication](/docs/publishing) n’a pas encore commencé ou est terminée. Le site, lui, ne montre que ceux de la portée `published()`.

### Les pages uniques

La ligne d’une [page unique](/docs/singletons) n’a ni compte ni bouton « + », et ouvre directement le formulaire. Elle dit où en est le contenu : « En ligne », « Hors ligne », « Modifications à publier », ou « Pas encore créé » tant qu’il n’a jamais été enregistré.

## Activité récente

La carte « Activité récente » liste les derniers enregistrements et publications, tous modules confondus, du plus récent au plus ancien. Chaque ligne dit qui a fait quoi, sur quel contenu, et quand :

> Claire Morel a publié **Maison sur le bassin**, il y a 2 heures
>
> Paul a enregistré des modifications sur **Rénover une grange**, il y a 3 jours

Un changement fait par un assistant IA avec [MCP](/docs/mcp) se termine par « via » et le nom de sa clé d’accès, par exemple « via Claude ».

Le titre du contenu mène à son formulaire. Il est affiché dans la langue par défaut des contenus, avec sa valeur en ligne. Tant que rien n’est enregistré, la carte dit que les enregistrements et publications de l’équipe y apparaîtront.

### Ce qui est enregistré

L’activité vient de l’historique des versions, tenu par les modules dont le modèle utilise `HasRevisions` (voir [Brouillons et versions](/docs/drafts-and-revisions)) :

- **« a publié »** : chaque publication d’un contenu, qui garde une version dans l’historique ;
- **« a enregistré des modifications sur »** : l’enregistrement d’un brouillon sur un contenu déjà publié, y compris la restauration d’une ancienne version.

Un contenu a un seul brouillon : des enregistrements successifs du même brouillon donnent une seule ligne, à l’heure du dernier et au nom de son auteur.

### Ce qui ne l’est pas

Le reste ne laisse pas de trace dans l’activité :

- les contenus des modules sans `HasRevisions`, dont les enregistrements changent le site tout de suite ;
- la création d’un contenu et ses enregistrements tant qu’il n’a jamais été publié ;
- la dépublication, la mise à la corbeille, la suppression et la duplication ;
- la médiathèque, les [réglages](/docs/settings) et les [utilisateurs](/docs/users).

Quand un contenu est mis à la corbeille ou supprimé, ses lignes disparaissent de l’activité.

## Derniers fichiers et utilisateurs

« Derniers fichiers » montre les derniers ajouts à la [médiathèque](/docs/media-library). Cliquer sur l’un d’eux ouvre ses détails.

Les administrateurs voient aussi la carte « Utilisateurs » : les dernières personnes connectées, avec leur rôle, et les invitations qui attendent encore. « Gérer les utilisateurs » mène à la [page « Utilisateurs »](/docs/users).

## Les données du tableau de bord

L’admin lit notamment ces routes de son API, réservées aux utilisateurs AdminPHP connectés :

| Requête | Contenu |
| --- | --- |
| `GET /admin/api/modules` | Les modules, avec `count`, et `counts` (`published`, `unpublished`, `pendingChanges`) pour les modules publiables |
| `GET /admin/api/resume` | Les contenus à finir, avec `title`, `coverUrl`, `state` (`pending` ou `unpublished`) et `at` |
| `GET /admin/api/activity` | Les huit dernières entrées d’activité |

Chaque entrée d’activité a cette forme :

```json
{
    "id": "01JF8Z3W6Q4N9V2B7T5K1M0XRC",
    "action": "published",
    "module": "project",
    "moduleTitle": "Projets",
    "icon": "briefcase",
    "itemId": "01JF8Z2K3H5D7C9B1N4M6P8QRS",
    "itemTitle": "Maison sur le bassin",
    "userName": "Claire Morel",
    "via": null,
    "at": "2026-12-14T09:30:00+00:00"
}
```

`action` vaut `published` ou `saved`. `userName` est `null` quand l’auteur n’existe plus ; l’admin affiche alors « Quelqu’un ». `via` est le nom de la clé d’accès d’un changement fait par MCP, `null` sinon.
