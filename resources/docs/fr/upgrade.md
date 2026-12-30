# Guide de mise à jour

- [Introduction](#introduction)
- [Politique de versions](#politique-de-versions)
    - [Avant la 1.0](#avant-la-10)
    - [Notes de version](#notes-de-version)
- [Mettre à jour AdminPHP](#mettre-a-jour-adminphp)
    - [Mettre à jour le package](#mettre-a-jour-le-package)
    - [Publier et lancer les nouvelles migrations](#publier-et-lancer-les-nouvelles-migrations)
    - [Ce que la commande publie et ce qu’elle garde](#ce-que-la-commande-publie-et-ce-quelle-garde)
- [Les fichiers de l’admin](#les-fichiers-de-ladmin)
- [Les migrations](#les-migrations)
- [La configuration](#la-configuration)
- [Les traductions](#les-traductions)
- [Après la mise à jour](#apres-la-mise-a-jour)
- [Passer de la 0.3 à la 0.4](#passer-de-la-03-a-la-04)
- [Passer de la 0.2 à la 0.3](#passer-de-la-02-a-la-03)

## Introduction

Mettre à jour AdminPHP tient en deux commandes : `composer update` pour le code du package, puis `php artisan adminphp:install --migrate` pour publier ce que la nouvelle version apporte (nouvelles migrations, fichiers de l’admin) et lancer les migrations. Cette page explique la politique de versions, ce que fait chaque étape et les quelques fichiers à surveiller vous-même.

## Politique de versions

AdminPHP suit le [versionnage sémantique](https://semver.org/lang/fr/) : un numéro `MAJEURE.MINEURE.CORRECTIF`. Un correctif (0.4.1 → 0.4.2) ne fait que corriger, une version mineure ajoute des fonctionnalités, une version majeure peut changer l’API.

### Avant la 1.0

Jusqu’à la 1.0, une version mineure (0.3 → 0.4) peut changer l’API. Demandez donc `^0.4` dans votre `composer.json` : vous recevez les corrections et les ajouts de la 0.4, jamais la 0.5 sans l’avoir choisie.

```json
{
    "require": {
        "adminphp-cms/core": "^0.4"
    }
}
```

Pour passer à la version mineure suivante, changez la contrainte (`^0.5`) après avoir lu ses notes de version.

### Notes de version

Chaque [version publiée](https://github.com/adminphp-cms/core/releases) explique ce qui change et comment mettre à jour : nouvelles migrations, nouvelles clés de configuration, changements d’API. Lisez-les avant de changer de version mineure.

## Mettre à jour AdminPHP

### Mettre à jour le package

Mettez à jour le package seul, sans toucher aux autres dépendances :

```bash
composer update adminphp-cms/core
```

### Publier et lancer les nouvelles migrations

Relancez ensuite l’installateur avec l’option `--migrate` :

```bash
php artisan adminphp:install --migrate
```

La commande est faite pour être relancée : elle ne publie que les migrations qui manquent à votre application, republie les fichiers de l’admin, puis lance `php artisan migrate` sans poser de question.

> [!NOTE]
> En environnement `production`, `php artisan migrate` demande lui-même une confirmation, que `--migrate` ne passe pas. Mettez à jour en local, versionnez les nouvelles migrations, et laissez votre déploiement lancer `php artisan migrate --force` (voir [Déploiement](/docs/deployment)).

### Ce que la commande publie et ce qu’elle garde

| Élément | À la mise à jour |
| --- | --- |
| `config/adminphp.php` | Gardé tel quel. Remplacé seulement avec `--force` |
| Migrations du package | Seules les nouvelles sont copiées dans `database/migrations`, datées du jour. Celles déjà publiées sont signalées `ALREADY PUBLISHED` et ignorées |
| `routes/adminphp.php` | Gardé tel quel. Créé seulement s’il n’existe pas |
| Fichiers de l’admin (`public/vendor/adminphp`) | Toujours republiés et remplacés |
| Traductions (`lang/vendor/adminphp`) | Jamais touchées par la commande |

> [!WARNING]
> `--force` remplace votre `config/adminphp.php` par celui du package : vos réglages sont perdus. Ne l’utilisez pas pour une simple mise à jour.

## Les fichiers de l’admin

L’admin est une application Vue livrée compilée dans le package. Ses fichiers sont copiés dans `public/vendor/adminphp`, et ceux d’une ancienne version ne vont pas avec le code PHP d’une nouvelle. `adminphp:install` les republie à chaque passage.

Ils sont aussi publiés avec l’étiquette `laravel-assets`, que le `composer.json` d’une application Laravel republie après chaque `composer update` (script `post-update-cmd`). Si vous ne passez ni par l’un ni par l’autre, republiez-les vous-même :

```bash
php artisan vendor:publish --tag=adminphp-assets --force
```

> [!NOTE]
> Si les fichiers manquent, l’admin lève une erreur qui donne cette même commande : « AdminPhp assets are not published ».

## Les migrations

Les migrations d’AdminPHP ne sont pas chargées depuis le package : elles sont copiées dans `database/migrations` de votre application, avec la date du jour devant leur nom. Les tables sont publiées d’abord, puis les modifications que les versions suivantes leur apportent.

Pour savoir si une migration est déjà publiée, la commande cherche un fichier qui finit par son nom (`*_create_adminphp_medias_table.php`). Une migration d’une nouvelle version, comme `add_focal_point_to_adminphp_medias_table.php` qui ajoute le point focal à une médiathèque existante, est donc la seule copiée.

> [!WARNING]
> Ne publiez pas les migrations avec `vendor:publish` : l’étiquette `adminphp-migrations` n’existe plus. Passez toujours par `php artisan adminphp:install`, qui ne recopie pas sous de nouvelles dates les migrations déjà présentes.

Les migrations publiées font partie de votre application : versionnez-les avec votre code, pour que la production les lance avec les vôtres.

## La configuration

Votre `config/adminphp.php` n’est jamais remplacé. Une clé ajoutée par une nouvelle version prend sa valeur par défaut, car la configuration du package est fusionnée avec la vôtre. Les notes de version signalent les nouvelles clés : copiez-les dans votre fichier si vous voulez les changer. La liste complète est dans [Configuration](/docs/configuration).

## Les traductions

Si vous n’avez pas publié les traductions, il n’y a rien à faire : l’admin lit celles du package.

Si vous les avez publiées pour changer une phrase (`php artisan vendor:publish --tag=adminphp-lang`), vos fichiers de `lang/vendor/adminphp` ne remplacent que les lignes qu’ils contiennent : les lignes ajoutées par une nouvelle version viennent du package. Après une mise à jour, vérifiez seulement que les lignes que vous avez changées existent toujours sous la même clé, en comparant vos fichiers avec ceux du dossier `lang` du package.

Pour une langue que le package ne fournit pas, les nouvelles lignes manquent à vos fichiers : ajoutez-les, sinon l’admin les affiche en anglais. Relancer la publication ajoute seulement les fichiers qui n’existent pas encore chez vous ; avec `--force`, elle écraserait vos traductions.

```bash
# Ajoute les fichiers qui manquent, garde les vôtres
php artisan vendor:publish --tag=adminphp-lang
```

Voir [Langue de l’admin](/docs/admin-language).

## Après la mise à jour

Selon ce que la version change, ses notes peuvent demander une de ces commandes :

```bash
# Les tailles des copies d’images ont changé (adminphp.media.sizes)
php artisan adminphp:media:regenerate

# Le suivi des fichiers utilisés est nouveau ou a changé
php artisan adminphp:media:sync-usages
```

Si vous mettez en cache les routes ou la configuration, refaites les caches après la mise à jour. Voir [Commandes Artisan](/docs/artisan-commands) et [Déploiement](/docs/deployment).

## Passer de la 0.3 à la 0.4

```bash
composer require adminphp-cms/core:^0.4
php artisan adminphp:install --migrate
```

- **Migration** : quatre nouvelles colonnes dans la table des utilisateurs, pour la [double authentification](/docs/two-factor). Tant qu’elle n’a pas été lancée, tout le monde se connecte avec son seul mot de passe.
- **Messages de connexion** : ils viennent maintenant des traductions du package. Si vous aviez changé `auth.failed` ou `auth.throttle` pour l’admin, déplacez vos textes vers `session` dans `lang/vendor/adminphp/{langue}/messages.php`.
- **`related()`** lit `relatedItems` quand elle est déjà chargée. Rechargez-la si votre code change les liens entre-temps (voir [Liens entre contenus](/docs/relations)).
- **`adminphp:make:block --force`** écrase maintenant aussi la vue du bloc.

## Passer de la 0.2 à la 0.3

```bash
composer require adminphp-cms/core:^0.3
php artisan adminphp:install --migrate
```

- **Migrations** : la table des clés d’accès, et une colonne sur les versions.
- **Photos de téléphone** : des photos en portrait envoyées avec GD pouvaient être tournées de travers. `php artisan adminphp:media:regenerate` les répare.
- **Vos propres blocs** : `Block` reçoit `viewData()`, `view()` et `$view`. Renommez les vôtres si un bloc utilise déjà un de ces noms pour autre chose.
- **Les champs `Blocks` sans `allow()`** ne proposaient rien, et proposent maintenant les [blocs par défaut](/docs/blocks#les-blocs-par-defaut).
