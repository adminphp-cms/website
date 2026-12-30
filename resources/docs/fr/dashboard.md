# Tableau de bord

- [Introduction](#introduction)
- [Les cartes des modules](#les-cartes-des-modules)
    - [Titre, icône et description](#titre-icone-et-description)
    - [Les compteurs](#les-compteurs)
    - [Les pages uniques](#les-pages-uniques)
- [Activité récente](#activite-recente)
    - [Ce qui est enregistré](#ce-qui-est-enregistre)
    - [Ce qui ne l’est pas](#ce-qui-ne-lest-pas)
- [Les données du tableau de bord](#les-donnees-du-tableau-de-bord)

## Introduction

Le tableau de bord est la première page de l’admin, à l’adresse de l’admin (`/admin` par défaut). Il salue l’utilisateur (« Bonjour, Claire », « Bonsoir » à partir de 18 heures), rappelle la date, puis montre où en sont les contenus : une carte par module, et les derniers enregistrements et publications de l’équipe.

Il est le même pour tous les utilisateurs, éditeurs comme administrateurs. Il se construit à partir de vos modules, sans rien à configurer.

## Les cartes des modules

Chaque module déclaré dans `routes/adminphp.php` a sa carte, dans l’ordre de déclaration, comme dans le menu. Cliquer sur la carte ouvre la liste du module ; le bouton « + » (« Créer dans Projets ») ouvre directement le formulaire d’un nouveau contenu.

Sans aucun module, le tableau de bord affiche « Aucun module pour l’instant ». Voir [Premier module](/docs/first-module) pour en créer un.

### Titre, icône et description

La carte reprend le titre et l’icône du module. Un module sans publication affiche aussi sa description, ou « Contenus » s’il n’en a pas :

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

### Les compteurs

Le grand nombre de la carte est le nombre de contenus du module. Les contenus à la corbeille ne comptent pas. Un module vide affiche « Rien encore, lancez-vous ».

Un module publiable (dont le modèle utilise `HasPublication`) ajoute des pastilles, chacune affichée seulement si elle n’est pas à zéro :

| Pastille | Contenus comptés |
| --- | --- |
| « 3 en ligne » | Les contenus publiés |
| « 2 hors ligne » | Les contenus jamais publiés ou dépubliés |
| « 1 à publier » | Les contenus publiés dont des modifications attendent dans un brouillon (modules avec `HasRevisions`) |

> [!NOTE]
> « En ligne » compte les contenus au statut publié, y compris ceux dont la [fenêtre de publication](/docs/publishing) n’a pas encore commencé ou est terminée. Le site, lui, ne montre que ceux de la portée `published()`.

### Les pages uniques

La carte d’une [page unique](/docs/singletons) n’a ni compteur ni bouton « + » : elle affiche la description du module, et son lien ouvre directement le formulaire. Ses pastilles disent où en est le contenu : « En ligne », « Hors ligne », « Modifications à publier », ou « Pas encore créé » tant qu’il n’a jamais été enregistré.

## Activité récente

Sous les cartes, le bloc « Activité récente » liste les huit derniers enregistrements et publications, tous modules confondus, du plus récent au plus ancien. Chaque ligne dit qui a fait quoi, sur quel contenu, dans quel module, et quand :

> **Claire** a publié Maison sur le bassin · Projets · il y a 2 heures
>
> **Paul** a enregistré des modifications sur Rénover une grange · Articles · il y a 3 jours

Un changement fait par un assistant IA avec [MCP](/docs/mcp) se termine par « via » et le nom de sa clé d’accès, par exemple « · via Claude ».

Le titre du contenu mène à son formulaire. Il est affiché dans la langue par défaut des contenus, avec sa valeur en ligne. Tant que rien n’est enregistré, le bloc affiche « Pas encore d’activité ».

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

Quand un contenu est mis à la corbeille ou supprimé, ses lignes disparaissent de l’activité. Le bloc peut alors en montrer moins de huit.

## Les données du tableau de bord

L’admin lit deux routes de son API, réservées aux utilisateurs AdminPHP connectés :

| Requête | Contenu |
| --- | --- |
| `GET /admin/api/modules` | Les modules, avec `count`, et `counts` (`published`, `unpublished`, `pendingChanges`) pour les modules publiables |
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
