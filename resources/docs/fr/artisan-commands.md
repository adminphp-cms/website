# Commandes Artisan

- [Introduction](#introduction)
- [adminphp:install](#adminphpinstall)
- [adminphp:user](#adminphpuser)
- [adminphp:two-factor:reset](#adminphptwo-factorreset)
- [adminphp:token](#adminphptoken)
- [adminphp:make:module](#adminphpmakemodule)
    - [Module de base](#module-de-base)
    - [Options](#options)
    - [Ce que la commande crée](#ce-que-la-commande-cree)
- [adminphp:make:block](#adminphpmakeblock)
- [adminphp:media:regenerate](#adminphpmediaregenerate)
- [adminphp:media:sync-usages](#adminphpmediasync-usages)

## Introduction

AdminPHP ajoute ces commandes à Artisan :

| Commande | Rôle |
| --- | --- |
| `adminphp:install` | Publie la configuration, les migrations, `routes/adminphp.php` et les fichiers de l’admin, puis lance les migrations |
| `adminphp:user` | Crée un compte de l’admin, ou change le mot de passe et le rôle d’un compte existant |
| `adminphp:two-factor:reset` | Désactive la double authentification d’un utilisateur qui a perdu son téléphone |
| `adminphp:token` | Crée ou révoque les clés d’accès des assistants IA |
| `adminphp:make:module` | Crée un module avec son modèle et sa migration, déclaré dans `routes/adminphp.php` |
| `adminphp:make:block` | Crée un bloc avec sa vue |
| `adminphp:media:regenerate` | Refait les copies responsives des images |
| `adminphp:media:sync-usages` | Reconstruit le suivi des fichiers utilisés par les contenus |

## adminphp:install

```bash
php artisan adminphp:install
```

La commande publie :

- la configuration, `config/adminphp.php` ;
- les migrations du package, chacune datée du moment de la publication ;
- le fichier `routes/adminphp.php`, où se déclarent les modules ;
- les fichiers compilés de l’admin, dans `public/vendor/adminphp`.

Puis elle propose de lancer les migrations.

| Option | Effet |
| --- | --- |
| `--migrate` | Lance les migrations sans demander |
| `--force` | Remplace la configuration déjà publiée |

Elle peut être relancée sans risque, notamment après une [mise à jour](/docs/upgrade) : elle ne publie que les migrations qui manquent, et garde votre configuration et votre fichier de routes.

```bash
php artisan adminphp:install --migrate
```

## adminphp:user

```bash
php artisan adminphp:user
php artisan adminphp:user camille@exemple.ch --name="Camille Martin" --role=editor
```

| Argument ou option | Effet |
| --- | --- |
| `email` | L’adresse du compte à créer, ou dont changer le mot de passe |
| `--name=` | Le nom affiché dans l’admin |
| `--password=` | Le mot de passe, demandé s’il manque : 8 caractères ou plus, sauf dans l’environnement `local` |
| `--role=` | `admin` (par défaut pour un nouveau compte) ou `editor` |

Ce qui manque est demandé. Avec l’adresse d’un compte existant, la commande change son mot de passe, et son rôle si `--role` est donné. Voir [Utilisateurs et rôles](/docs/users).

## adminphp:two-factor:reset

```bash
php artisan adminphp:two-factor:reset camille@exemple.ch
```

Désactive la [double authentification](/docs/two-factor) d’un utilisateur qui a perdu à la fois son téléphone et ses codes de secours. Il reçoit un e-mail, se connecte de nouveau avec son seul mot de passe, et peut la réactiver.

## adminphp:token

```bash
php artisan adminphp:token camille@atelier-lumen.ch --name="Claude Code" --days=30 --write
```

Crée une clé d’accès avec laquelle un assistant IA agit au nom de cet utilisateur de l’admin, et l’affiche une seule fois.

| Option | Effet |
| --- | --- |
| `--name` | Le nom de la clé, `MCP` par défaut |
| `--days` | Sa durée de validité : 30, 90 (par défaut) ou 365 jours |
| `--write` | Laisse l’assistant modifier les contenus ; sans elle, la clé est en lecture seule |
| `--revoke` | Supprime les clés de l’utilisateur au lieu d’en créer une ; avec `--name`, seulement celles de ce nom |

Voir [Assistants IA (MCP)](/docs/mcp).

## adminphp:make:module

```bash
php artisan adminphp:make:module Project
```

`name` est le nom du modèle, au singulier : `Project` crée `Project`, `ProjectModule` et la table `projects`.

### Module de base

Sans option, la commande propose un module de base : des contenus publiables, avec une adresse. Si vous le refusez, elle demande chaque fonctionnalité. Avec `--no-interaction`, elle crée le module de base.

### Options

| Option | Trait du modèle | Effet |
| --- | --- | --- |
| `--publishable` | `HasPublication` | Contenus en ligne, hors ligne et programmés, avec une adresse et un aperçu |
| `--revisions` | `HasRevisions` | Les modifications d’un contenu publié attendent dans un brouillon (implique `--publishable`) |
| `--translatable` | `HasTranslations` | Contenus traduits dans les langues des contenus |
| `--trashable` | `SoftDeletes` | Une corbeille |
| `--sortable` | `HasPosition` | Ordre manuel |
| `--nested` | `HasNesting` | Contenus imbriqués (implique `--sortable`) |
| `--blocks` | `HasBlocks` | Un contenu fait de blocs |
| `--factory` | `HasFactory` | La [factory](/docs/content-from-code#les-factories) du modèle, pour les tests et les seeders |
| `--force` | | Remplace le modèle et le module existants |

```bash
php artisan adminphp:make:module Project --revisions --translatable --trashable --blocks
php artisan adminphp:make:module MenuLink --nested --translatable
```

### Ce que la commande crée

- `app/Models/Project.php`, avec les traits choisis ;
- une migration `create_projects_table`, avec les colonnes qu’ils demandent ;
- `app/AdminPhp/Modules/ProjectModule.php`, avec un premier formulaire ;
- la déclaration du module dans `routes/adminphp.php` ;
- `database/factories/ProjectFactory.php`, avec `--factory`.

Une migration déjà présente pour la même table n’est pas recréée. Lancez ensuite `php artisan migrate`. Voir [Premier module](/docs/first-module).

## adminphp:make:block

```bash
php artisan adminphp:make:block Gallery
```

Crée `app/AdminPhp/Blocks/GalleryBlock.php`, avec un premier champ de texte, et sa vue, `resources/views/blocks/gallery.blade.php`. Une vue déjà présente est gardée ; `--force` remplace les deux fichiers. Ajoutez ensuite le bloc à l’`allow()` d’un champ `Blocks`. Voir [Blocs](/docs/blocks).

## adminphp:media:regenerate

```bash
php artisan adminphp:media:regenerate
php artisan adminphp:media:regenerate 01JE5Q… 01JE5R…
```

Refait les copies responsives de toutes les images de la médiathèque, ou de celles dont les identifiants sont donnés, avec une barre de progression. Le travail est fait par la commande elle-même, sans passer par la file d’attente. À lancer après avoir changé `adminphp.media.sizes`, le format ou la qualité. Voir [Images responsives](/docs/images).

## adminphp:media:sync-usages

```bash
php artisan adminphp:media:sync-usages
```

Reconstruit la liste des contenus qui utilisent chaque fichier de la médiathèque, par exemple après un import de contenus directement en base. C’est cette liste qui empêche de supprimer un fichier utilisé. Voir [Médiathèque](/docs/media-library).
