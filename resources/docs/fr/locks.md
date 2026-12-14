# Verrous d’édition

- [Introduction](#introduction)
- [Fonctionnement](#fonctionnement)
    - [Prendre le verrou](#prendre-le-verrou)
    - [Renouvellement et expiration](#renouvellement-et-expiration)
    - [Libérer le verrou](#liberer-le-verrou)
- [Ce que voient les autres](#ce-que-voient-les-autres)
    - [Lecture seule](#lecture-seule)
    - [Prendre la main](#prendre-la-main)
    - [Après avoir perdu la main](#apres-avoir-perdu-la-main)
    - [Dans la liste](#dans-la-liste)
- [Ce que refuse l’API](#ce-que-refuse-lapi)
- [Configuration](#configuration)
- [Le modèle Lock](#le-modele-lock)

## Introduction

Deux personnes qui modifient le même contenu en même temps finissent par écraser le travail l’une de l’autre. Les verrous d’édition l’évitent : un seul utilisateur à la fois modifie un contenu, les autres le voient en lecture seule et peuvent prendre la main.

Les verrous fonctionnent tout seuls, pour tous les modules, sans rien à déclarer. Cette page explique ce que vivent les éditeurs et comment régler la durée d’un verrou.

## Fonctionnement

### Prendre le verrou

Quand un utilisateur ouvre le formulaire d’un contenu existant, l’admin prend le verrou de ce contenu à son nom. Si personne d’autre ne le tient, il l’obtient et modifie le contenu normalement. Un nouveau contenu, pas encore enregistré, n’a pas de verrou.

Chaque contenu a au plus un verrou, qui retient qui le tient et depuis quand il modifie ce contenu.

### Renouvellement et expiration

Tant que le formulaire reste ouvert, l’admin renouvelle le verrou toutes les 30 secondes. Un verrou qui n’est plus renouvelé expire après `ttl` secondes, 120 par défaut : un onglet fermé brutalement, un ordinateur mis en veille ou une connexion perdue ne bloquent donc pas le contenu longtemps.

Renouveler le verrou ne change pas l’heure de début : les autres voient depuis combien de temps la personne modifie le contenu.

### Libérer le verrou

Le verrou est libéré dès que son détenteur quitte le formulaire : il ouvre une autre page de l’admin, ferme l’onglet ou recharge la page. L’admin envoie cette demande même pendant la fermeture de la page.

Seul le détenteur libère son verrou. Supprimer définitivement un contenu supprime aussi son verrou.

## Ce que voient les autres

### Lecture seule

Un utilisateur qui ouvre un contenu verrouillé par quelqu’un d’autre le voit en lecture seule : les champs ne répondent plus, et les boutons « Enregistrer », « Publier » et « Mettre à la corbeille » sont désactivés. Un bandeau en haut du formulaire indique qui modifie le contenu :

> **Claire** modifie ce contenu depuis 5 minutes. Vous le voyez en lecture seule.

L’admin continue de demander le verrou toutes les 30 secondes. Dès qu’il est libre, l’utilisateur l’obtient : le formulaire recharge la dernière version enregistrée et redevient modifiable.

### Prendre la main

Le bouton « Prendre la main » du bandeau retire le verrou à son détenteur, après une confirmation :

> Claire ne pourra plus enregistrer ses modifications. Prendre la main ?

C’est utile quand quelqu’un a laissé un contenu ouvert en partant, ou quand une correction ne peut pas attendre. Prévenez la personne si possible : ses modifications non enregistrées sont perdues.

### Après avoir perdu la main

L’utilisateur qui a perdu le verrou le découvre au renouvellement suivant, ou en essayant d’enregistrer. Son formulaire passe en lecture seule, avec ce bandeau :

> **Paul** a pris la main sur ce contenu. Vos modifications non enregistrées ne peuvent plus l’être.

Il reste en lecture seule même une fois le verrou libéré, car son formulaire peut être plus ancien que ce qui a été enregistré depuis. Deux boutons s’offrent à lui :

- « Recharger » recharge la page avec la dernière version enregistrée ;
- « Reprendre la main » reprend le verrou en gardant son propre formulaire, par exemple pour enregistrer un texte qu’il ne veut pas perdre. En enregistrant, il peut écraser les changements de l’autre personne.

### Dans la liste

Dans la liste d’un module, un cadenas et le nom de la personne s’affichent à côté du titre d’un contenu verrouillé, avec l’infobulle « Claire modifie ce contenu ». Le détenteur du verrou ne voit pas ce cadenas sur ses propres contenus.

Les actions groupées (publier, dépublier, mettre à la corbeille, restaurer, supprimer définitivement) laissent de côté les contenus verrouillés par quelqu’un d’autre : les autres sont traités, et l’admin signale ceux qui ne l’ont pas été.

## Ce que refuse l’API

Le verrou n’est pas qu’un affichage : l’API refuse de modifier un contenu dont le verrou actif est tenu par quelqu’un d’autre. Elle répond `423 Locked`, avec un message dans la [langue de l’admin](/docs/admin-language) :

```json
{
    "message": "Claire modifie ce contenu en ce moment : vos changements ne peuvent pas être enregistrés."
}
```

Sont refusés :

| Action | Requête |
| --- | --- |
| Enregistrer | `PUT modules/{module}/items/{id}` |
| Mettre à la corbeille | `DELETE modules/{module}/items/{id}` |
| Publier | `POST modules/{module}/items/{id}/publish` |
| Dépublier | `POST modules/{module}/items/{id}/unpublish` |
| Abandonner les modifications | `DELETE modules/{module}/items/{id}/draft` |
| Restaurer une version | `POST modules/{module}/items/{id}/revisions/{revision}/restore` |

Lire un contenu, le dupliquer, l’afficher en aperçu ou changer l’ordre de la liste restent possibles. Un contenu sans verrou, ou dont le verrou a expiré, peut être modifié par n’importe quel utilisateur.

Le verrou se prend et se libère avec deux routes, que l’admin appelle pour vous :

| Requête | Effet |
| --- | --- |
| `POST modules/{module}/items/{id}/lock` | Prend ou renouvelle le verrou ; avec `{"takeOver": true}`, le retire à son détenteur |
| `DELETE modules/{module}/items/{id}/lock` | Libère le verrou, s’il est à vous |

La première rend l’état du verrou après la demande :

```json
{
    "data": {
        "isMine": false,
        "userName": "Claire",
        "lockedAt": "2026-12-14T10:00:00+00:00"
    }
}
```

## Configuration

La durée de vie d’un verrou non renouvelé se règle en secondes dans `config/adminphp.php` :

```php
'locks' => [
    'ttl' => 120,
],
```

Une durée plus courte libère plus vite les contenus abandonnés ; une durée plus longue tolère mieux les connexions instables.

> [!WARNING]
> L’admin renouvelle les verrous toutes les 30 secondes, quelle que soit la configuration. Gardez un `ttl` nettement supérieur à 30 : sinon, un verrou expire entre deux renouvellements et un autre utilisateur peut le prendre pendant que son détenteur modifie le contenu.

## Le modèle Lock

Les verrous sont rangés dans la table `adminphp_locks`, modèle `AdminPhp\Models\Lock`. Vous pouvez les lire, par exemple pour afficher qui travaille sur quoi :

```php
use AdminPhp\Models\Lock;

$activeLocks = Lock::query()
    ->with('user', 'lockable')
    ->get()
    ->filter(fn (Lock $lock): bool => $lock->isActive());
```

| Membre | Description |
| --- | --- |
| `user` | L’utilisateur AdminPHP qui tient le verrou (`AdminPhp\Models\User`) |
| `lockable` | Le contenu verrouillé |
| `locked_at` | Depuis quand ce détenteur modifie le contenu |
| `renewed_at` | Dernier renouvellement |
| `isActive()` | Le verrou a été renouvelé depuis moins de `ttl` secondes |

Un verrou expiré reste dans la table jusqu’à ce que quelqu’un ouvre le contenu, mais il ne bloque plus rien.
