# Déploiement

- [Introduction](#introduction)
- [Liste de contrôle](#liste-de-controle)
- [Variables d’environnement](#variables-denvironnement)
- [Fichiers de l’admin](#fichiers-de-ladmin)
- [Migrations](#migrations)
- [Médiathèque](#mediatheque)
    - [Disque public](#disque-public)
    - [Stockage dans le cloud](#stockage-dans-le-cloud)
    - [Traitement des images](#traitement-des-images)
- [File d’attente](#file-dattente)
- [E-mails](#e-mails)
- [Premier compte](#premier-compte)
- [Optimisation](#optimisation)

## Introduction

Un site AdminPHP se déploie comme toute application Laravel, sur Laravel Cloud, Forge, un VPS ou un hébergement mutualisé avec PHP. Cette page rassemble ce que l’admin ajoute à un déploiement ordinaire.

## Liste de contrôle

- Les variables d’environnement sont réglées, `APP_URL` comprise.
- Les fichiers de l’admin sont publiés à chaque mise à jour.
- Les migrations sont lancées.
- Le lien de stockage existe, ou la médiathèque est sur un disque dans le cloud.
- GD ou Imagick est installé.
- Un worker traite la file d’attente.
- Les e-mails partent (invitations, mots de passe oubliés).
- Un premier compte administrateur existe.

## Variables d’environnement

Toutes sont facultatives ; voici celles qui comptent le plus en production :

```dotenv
APP_URL=https://www.exemple.ch

ADMINPHP_PATH=admin
ADMINPHP_DOMAIN=
ADMINPHP_SITE_URL=
ADMINPHP_LOCALE=fr

ADMINPHP_MEDIA_DISK=public
ADMINPHP_IMAGE_DRIVER=gd
ADMINPHP_MEDIA_QUEUE=

ADMINPHP_2FA_REQUIRED=false
```

| Variable | Rôle |
| --- | --- |
| `ADMINPHP_PATH` | L’adresse de l’admin, `admin` par défaut |
| `ADMINPHP_DOMAIN` | Un domaine propre à l’admin (`admin.exemple.ch`) |
| `ADMINPHP_SITE_URL` | L’adresse du site, pour le lien « Voir le site », si elle n’est pas `APP_URL` |
| `ADMINPHP_LOCALE` | La langue de l’admin |
| `ADMINPHP_MEDIA_DISK` | Le disque de la médiathèque |
| `ADMINPHP_IMAGE_DRIVER` | `gd` ou `imagick` |
| `ADMINPHP_MEDIA_QUEUE` | La connexion de file d’attente des copies d’images |
| `ADMINPHP_2FA_REQUIRED` | Qui doit utiliser la [double authentification](/docs/two-factor) : `false`, `admin` ou `true` |

Voir [Configuration](/docs/configuration).

## Fichiers de l’admin

L’admin est livrée compilée : ses fichiers sont publiés dans `public/vendor/adminphp`. Republiez-les à chaque mise à jour du package. Le tag `laravel-assets` les inclut, et le `composer.json` d’une application Laravel le publie déjà après chaque `composer update` :

```json
"post-update-cmd": [
    "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
]
```

Si votre déploiement lance `composer install` (sans `update`), publiez-les dans le script de déploiement :

```bash
php artisan vendor:publish --tag=adminphp-assets --force
```

> [!WARNING]
> Des fichiers de l’admin d’une ancienne version avec le code d’une nouvelle donnent une admin cassée. Si vous ne versionnez pas `public/vendor`, publiez-les à chaque déploiement.

## Migrations

```bash
php artisan migrate --force
```

Après une mise à jour d’AdminPHP, `adminphp:install` publie d’abord les migrations nouvelles du package. Faites-le en local et versionnez-les, plutôt qu’en production. Voir [Mise à jour](/docs/upgrade).

## Médiathèque

### Disque public

Par défaut, les fichiers vont sur le disque `public`, dans `storage/app/public/adminphp`. Créez le lien vers `public/storage` une fois par serveur :

```bash
php artisan storage:link
```

Ce dossier doit survivre aux déploiements : sur un déploiement par versions (Envoyer, Deployer), partagez `storage` entre les versions.

### Stockage dans le cloud

Sur une plateforme sans disque persistant, ou avec plusieurs serveurs, utilisez Amazon S3 ou un service compatible. Installez d’abord son adaptateur :

```bash
composer require league/flysystem-aws-s3-v3
```

Ajoutez ensuite `visibility` au disque `s3` de `config/filesystems.php`. Le site montre les fichiers à leur propre adresse : sans cette clé, ils sont envoyés en privé et les images ne se chargent pas.

```php
's3' => [
    // …
    'visibility' => 'public',
    'throw' => true, // La raison d’un échec va dans les logs
],
```

Le bucket doit accepter les ACL publiques. Par exemple, pour [Exoscale](https://www.exoscale.com/object-storage/), avec un bucket `mon-site` dans la zone `ch-gva-2` :

```dotenv
ADMINPHP_MEDIA_DISK=s3
AWS_ACCESS_KEY_ID=…
AWS_SECRET_ACCESS_KEY=…
AWS_DEFAULT_REGION=ch-gva-2
AWS_BUCKET=mon-site
AWS_ENDPOINT=https://sos-ch-gva-2.exo.io
AWS_URL=https://mon-site.sos-ch-gva-2.exo.io
```

Quand le disque refuse un fichier, l’éditeur voit une erreur et rien n’est ajouté à la médiathèque. Quand il refuse une copie responsive, le site montre l’original : une fois le disque réparé, lancez `php artisan adminphp:media:regenerate`.

> [!NOTE]
> Si un service compatible refuse les sommes de contrôle que les SDK AWS récents ajoutent à chaque envoi, réglez aussi `'request_checksum_calculation' => 'when_required'` et `'response_checksum_validation' => 'when_required'` sur le disque.

### Traitement des images

Les copies responsives sont faites par GD ou Imagick : installez l’extension de PHP correspondante, avec la prise en charge du WebP. Après un changement de `adminphp.media.sizes`, du format ou de la qualité, refaites les copies :

```bash
php artisan adminphp:media:regenerate
```

## File d’attente

Les copies d’une image envoyée sont faites en file d’attente, pour que l’envoi reste rapide. En production, faites tourner un worker :

```bash
php artisan queue:work
```

Avec Supervisor, Forge ou les workers de Laravel Cloud, il redémarre tout seul. Relancez-le après un déploiement :

```bash
php artisan queue:restart
```

> [!NOTE]
> Avec `QUEUE_CONNECTION=sync`, les copies sont faites pendant l’envoi : pratique en local, plus lent pour les grandes images. En attendant leurs copies, les images s’affichent en taille originale.

## E-mails

Les invitations et les liens de réinitialisation du mot de passe partent par e-mail. Réglez un service d’envoi (`MAIL_MAILER`, `MAIL_FROM_ADDRESS`…) : sans lui, un nouvel éditeur ne peut pas activer son compte.

## Premier compte

Sur un nouveau serveur, créez le premier administrateur en ligne de commande. Les suivants s’invitent depuis l’admin.

```bash
php artisan adminphp:user
```

## Optimisation

Comme pour toute application Laravel :

```bash
php artisan optimize
```

Cette commande met en cache la configuration, les routes, les événements et les vues, admin comprise. Après un changement de configuration en production, relancez-la.
