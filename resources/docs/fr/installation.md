# Installation

- [Introduction](#introduction)
- [Prérequis](#prerequis)
- [Nouveau site : le starter](#nouveau-site-le-starter)
- [Application existante](#application-existante)
    - [Installer le package](#installer-le-package)
    - [Lancer l’installateur](#lancer-linstallateur)
    - [Créer le premier compte](#creer-le-premier-compte)
    - [Rendre les images publiques](#rendre-les-images-publiques)
- [Première connexion](#premiere-connexion)
- [La file d’attente des images](#la-file-dattente-des-images)
- [La langue de l’admin](#la-langue-de-ladmin)
- [Et ensuite](#et-ensuite)

## Introduction

AdminPHP s’ajoute à une application Laravel comme n’importe quel package. L’admin est une application Vue livrée compilée : il n’y a rien à construire de votre côté, ni Node, ni Vite. Vos contenus restent des modèles Eloquent, que votre site affiche avec ses propres contrôleurs et vues Blade.

Deux chemins : partir du starter pour un nouveau site, ou ajouter le package à une application existante.

## Prérequis

- PHP 8.3 ou plus, avec les extensions `gd` (ou `imagick`) et `exif`
- Laravel 12 ou 13
- SQLite, MySQL 8 ou PostgreSQL

L’extension `gd` ou `imagick` fabrique les copies responsives des images ; `exif` lit leur orientation. Le choix entre les deux se fait dans la [configuration](/docs/configuration) (`ADMINPHP_IMAGE_DRIVER`).

## Nouveau site : le starter

Pour démarrer un site, le [starter](https://github.com/adminphp-cms/starter) arrive avec AdminPHP déjà en place : articles, pages, menu, blocs, réglages et une démo.

```bash
git clone https://github.com/adminphp-cms/starter.git mon-site
```

Suivez ensuite le `README` du starter pour installer ses dépendances et sa base de données.

## Application existante

### Installer le package

Ajoutez le package avec Composer :

```bash
composer require adminphp-cms/core
```

Son service provider est découvert automatiquement par Laravel.

### Lancer l’installateur

```bash
php artisan adminphp:install
```

L’installateur :

1. publie la configuration dans `config/adminphp.php` ;
2. copie les migrations du package dans `database/migrations`, datées du jour ;
3. crée le fichier `routes/adminphp.php`, où vos modules seront déclarés ;
4. publie les fichiers de l’admin dans `public/vendor/adminphp` ;
5. propose de lancer les migrations (réponse par défaut : oui).

Pour lancer les migrations sans question, ajoutez `--migrate` :

```bash
php artisan adminphp:install --migrate
```

Les migrations créent les tables d’AdminPHP, toutes préfixées par `adminphp_` pour ne pas croiser les vôtres : `adminphp_users`, `adminphp_medias`, `adminphp_blocks`, `adminphp_revisions`… Les comptes de l’admin vivent dans `adminphp_users`, à part des utilisateurs de votre site.

La commande peut être relancée sans risque : elle garde votre configuration et votre fichier de routes, et ne copie que les migrations qui manquent. C’est ainsi qu’on [met à jour](/docs/upgrade) AdminPHP.

### Créer le premier compte

Créez le premier compte administrateur :

```bash
php artisan adminphp:user
```

La commande demande l’email, le nom et le mot de passe (8 caractères minimum, sauf dans l’environnement `local`). Ils peuvent aussi être donnés directement :

```bash
php artisan adminphp:user camille@atelier-lumen.ch --name="Camille Martin"
```

Un compte créé par cette commande est `admin` : il gère aussi les autres comptes et les réglages du site. Les comptes suivants s’invitent depuis l’admin, par email (voir [Utilisateurs et rôles](/docs/users)). Toutes les options sont dans [Commandes Artisan](/docs/artisan-commands).

### Rendre les images publiques

Par défaut, les fichiers de la médiathèque sont enregistrés sur le disque `public` de Laravel, dans `storage/app/public/adminphp`. Créez le lien qui les rend accessibles depuis le web :

```bash
php artisan storage:link
```

Sans ce lien, les images s’envoient bien dans l’admin, mais ne s’affichent ni dans l’admin ni sur le site.

## Première connexion

L’admin est disponible sur `/admin` de votre site, par exemple `https://atelier-lumen.test/admin`. Connectez-vous avec l’email et le mot de passe du compte créé : la case « Rester connecté » garde la session ouverte. Le lien « Mot de passe oublié ? » envoie un email de réinitialisation, ce qui demande un envoi d’emails configuré dans Laravel.

L’adresse de l’admin se change avec `ADMINPHP_PATH` :

```dotenv
ADMINPHP_PATH=gestion
```

Tant qu’aucun module n’est déclaré, la rubrique « Contenus » du menu est vide. Votre premier contenu s’ajoute dans [Premier module](/docs/first-module).

## La file d’attente des images

À chaque image envoyée, AdminPHP fabrique des copies plus petites au format WebP, pour les images responsives du site. Ce travail est confié à un job de la file d’attente de Laravel, lancé après l’enregistrement de l’image.

Avec `QUEUE_CONNECTION=sync`, les copies sont faites pendant l’envoi, sans rien d’autre à lancer. Avec une autre connexion (`database`, valeur par défaut d’une nouvelle application Laravel, ou `redis`), un worker doit tourner :

```bash
php artisan queue:work
```

> [!NOTE]
> Tant que les copies n’existent pas, le site affiche l’image d’origine : rien ne casse, les pages sont seulement plus lourdes. `php artisan adminphp:media:regenerate` refait les copies de toutes les images.

Pour utiliser une autre connexion que celle par défaut, réglez `ADMINPHP_MEDIA_QUEUE` (voir [Configuration](/docs/configuration#mediatheque)).

## La langue de l’admin

L’admin parle français et anglais. Elle suit la langue de l’application (`APP_LOCALE`), ou celle de `ADMINPHP_LOCALE` :

```dotenv
ADMINPHP_LOCALE=fr
```

Cette langue est celle de l’interface. Les langues de vos contenus se règlent à part, dans la clé `locales` de la configuration. Voir [Langue de l’admin](/docs/admin-language).

## Et ensuite

- [Configuration](/docs/configuration) : toutes les options de `config/adminphp.php`.
- [Structure du projet](/docs/structure) : où vivent vos modules, blocs et vues.
- [Premier module](/docs/first-module) : un contenu de bout en bout, de l’admin au site.
