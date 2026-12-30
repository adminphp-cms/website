# Configuration

- [Introduction](#introduction)
- [Récapitulatif](#recapitulatif)
- [Adresse de l’admin](#adresse-de-ladmin)
    - [Chemin](#chemin)
    - [Domaine](#domaine)
    - [Lien vers le site](#lien-vers-le-site)
    - [Middleware](#middleware)
- [Langues](#langues)
    - [Langue de l’interface](#langue-de-linterface)
    - [Langues des contenus](#langues-des-contenus)
- [Modules](#modules)
- [Authentification](#authentification)
    - [Guard](#guard)
    - [Mots de passe et invitations](#mots-de-passe-et-invitations)
    - [Double authentification](#double-authentification)
    - [Restreindre l’accès](#restreindre-lacces)
- [Tables](#tables)
- [Médiathèque](#mediatheque)
    - [Disque et dossier](#disque-et-dossier)
    - [Fichiers acceptés](#fichiers-acceptes)
    - [Copies responsives](#copies-responsives)
    - [Moteur d’images](#moteur-dimages)
    - [File d’attente](#file-dattente)
- [Verrous d’édition](#verrous-dedition)
- [Blocs](#blocs)
- [Assistants IA](#assistants-ia)

## Introduction

La configuration d’AdminPHP est dans `config/adminphp.php`, publié par `php artisan adminphp:install`. Quelques clés se règlent par variable d’environnement, dans votre `.env` ; les autres se changent dans le fichier.

Le fichier du package est fusionné avec le vôtre : une clé absente de votre fichier garde sa valeur par défaut. Vous pouvez donc ne garder que les clés que vous changez.

## Récapitulatif

| Clé | Variable d’environnement | Valeur par défaut |
| --- | --- | --- |
| `path` | `ADMINPHP_PATH` | `'admin'` |
| `domain` | `ADMINPHP_DOMAIN` | `null` |
| `site_url` | `ADMINPHP_SITE_URL` | `null` (l’adresse de l’application) |
| `locale` | `ADMINPHP_LOCALE` | `null` (la langue de l’application) |
| `middleware` | | `['web']` |
| `routes` | | `base_path('routes/adminphp.php')` |
| `guard` | | `'adminphp'` |
| `passwords.reset_expire` | | `60` (minutes) |
| `passwords.invitation_expire` | | `60 * 24 * 7` (minutes, 7 jours) |
| `two_factor.required` | `ADMINPHP_2FA_REQUIRED` | `false` |
| `locales` | | `['fr', 'en']` |
| `table_prefix` | | `'adminphp_'` |
| `media.disk` | `ADMINPHP_MEDIA_DISK` | `'public'` |
| `media.directory` | | `'adminphp'` |
| `media.max_size` | | `10240` (Ko) |
| `media.mimes` | | `['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif']` |
| `media.document_mimes` | | `['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'zip']` |
| `media.sizes` | | `['sm' => 480, 'md' => 960, 'lg' => 1600, 'xl' => 2400]` |
| `media.variant_format` | | `'webp'` |
| `media.variant_quality` | | `80` |
| `media.driver` | `ADMINPHP_IMAGE_DRIVER` | `'gd'` |
| `media.queue` | `ADMINPHP_MEDIA_QUEUE` | `null` (la connexion par défaut) |
| `locks.ttl` | | `120` (secondes) |
| `blocks.views` | | `'blocks'` |
| `mcp.enabled` | `ADMINPHP_MCP` | `true` |
| `mcp.path` | | `'mcp'` |
| `mcp.middleware` | | `['throttle:60,1']` |
| `mcp.dev_server` | `ADMINPHP_MCP_DEV` | `true` quand l’environnement est `local` |

## Adresse de l’admin

### Chemin

`path` est le préfixe des adresses de l’admin : `admin` la place sur `/admin`. Son API est servie sous `/admin/api`.

```dotenv
ADMINPHP_PATH=gestion
```

L’admin est alors sur `https://atelier-lumen.ch/gestion`.

### Domaine

`domain` sert l’admin sur un domaine ou un sous-domaine à part. Par défaut (`null`), elle répond sur tous les domaines de l’application.

```dotenv
ADMINPHP_DOMAIN=admin.atelier-lumen.ch
```

Le chemin `path` s’ajoute toujours au domaine : l’admin est ici sur `https://admin.atelier-lumen.ch/admin`.

### Lien vers le site

Le lien « Voir le site » de l’admin mène à `site_url`, ou à l’adresse de l’application (`APP_URL`) quand il est vide. Réglez-le quand l’admin est sur un autre domaine que le site :

```dotenv
ADMINPHP_SITE_URL=https://atelier-lumen.ch
```

### Middleware

`middleware` liste les middleware appliqués à toutes les routes de l’admin. Le groupe `web` est nécessaire : il apporte la session, les cookies et la protection CSRF dont l’admin a besoin. Ajoutez-y les vôtres :

```php
'middleware' => ['web', 'throttle:120,1'],
```

L’admin applique en plus sa propre authentification à son API : un middleware n’a pas besoin de vérifier la connexion.

## Langues

### Langue de l’interface

`locale` est la langue des écrans, des messages et des emails de l’admin. Vide, l’admin suit la langue de l’application (`app.locale`). Le package fournit `fr` et `en` ; une ligne qui manque dans une langue s’affiche en anglais.

```dotenv
ADMINPHP_LOCALE=fr
```

Voir [Langue de l’admin](/docs/admin-language) pour changer une phrase ou ajouter une langue.

### Langues des contenus

`locales` liste les langues dans lesquelles les champs `translatable()` se saisissent. La première est la langue par défaut : un champ traduit et obligatoire doit au moins y être rempli, et elle sert de repli quand une traduction manque.

```php
'locales' => ['fr', 'en', 'de'],
```

Pour un site dans une seule langue, n’en gardez qu’une : les générateurs ne proposent alors plus les traductions.

```php
'locales' => ['fr'],
```

Voir [Traductions](/docs/translations).

## Modules

`routes` est le chemin du fichier qui déclare les modules de l’admin, créé par `adminphp:install` :

```php
'routes' => base_path('routes/adminphp.php'),
```

```php
use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(ProjectModule::class);
```

`php artisan adminphp:make:module` y ajoute chaque module qu’il crée. Le fichier est lu à chaque démarrage de l’application, aussi quand les routes sont en cache. Voir [Modules](/docs/modules).

## Authentification

### Guard

Les comptes de l’admin sont dans leur propre table (`adminphp_users`) et se connectent par un guard de session à part, nommé par `guard`. Un utilisateur connecté à votre site n’est donc pas connecté à l’admin, et inversement.

```php
'guard' => 'adminphp',
```

AdminPHP ajoute lui-même ce guard à la configuration `auth`, avec le provider `adminphp_users`, sauf si votre `config/auth.php` définit déjà un guard de ce nom.

### Mots de passe et invitations

`passwords.reset_expire` est la durée de validité, en minutes, d’un lien « Mot de passe oublié ». `passwords.invitation_expire` est celle du lien envoyé à un compte invité pour choisir son mot de passe.

```php
'passwords' => [
    'reset_expire' => 60,
    'invitation_expire' => 60 * 24 * 7,
],
```

Les deux liens utilisent la table `adminphp_password_reset_tokens`. Voir [Utilisateurs et rôles](/docs/users).

### Double authentification

`two_factor.required` dit qui doit activer la double authentification : personne (`false`), les administrateurs (`'admin'`) ou tout le monde (`true`). Ceux qui ne l’ont pas encore fait n’accèdent qu’à la page pour l’activer.

```dotenv
ADMINPHP_2FA_REQUIRED=admin
```

Lancez les migrations avant de la rendre obligatoire. Voir [Double authentification](/docs/two-factor).

### Restreindre l’accès

Pour aller plus loin que « connecté avec un compte de l’admin », donnez une fonction à `auth()` de la classe `AdminPhp`, par exemple dans le `boot()` de votre `AppServiceProvider`. Elle reçoit la requête et renvoie `true` pour laisser passer :

```php
use AdminPhp\AdminPhp;
use Illuminate\Http\Request;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->auth(fn (Request $request): bool => in_array($request->ip(), ['203.0.113.10', '203.0.113.11'], true));
}
```

La fonction est appelée à chaque requête de l’API de l’admin, une fois le compte connecté. Si elle renvoie `false`, la requête est refusée avec une erreur 403. Le compte connecté est disponible dans la fonction avec `$adminPhp->user()` :

```php
$adminPhp->auth(fn (Request $request): bool => str_ends_with($adminPhp->user()?->email ?? '', '@atelier-lumen.ch'));
```

> [!NOTE]
> Un compte désactivé depuis l’admin est déconnecté à sa requête suivante, avant même l’appel de cette fonction.

## Tables

`table_prefix` précède le nom de toutes les tables d’AdminPHP (`adminphp_users`, `adminphp_medias`, `adminphp_blocks`…), pour ne pas croiser celles de votre application.

```php
'table_prefix' => 'adminphp_',
```

> [!WARNING]
> Le préfixe est lu par les migrations et par les modèles. Changez-le avant de lancer les migrations : après, les modèles chercheraient des tables qui n’existent pas.

## Médiathèque

### Disque et dossier

`media.disk` est le disque Laravel (`config/filesystems.php`) où sont enregistrés les fichiers de la médiathèque, et `media.directory` le dossier dans ce disque. Les copies responsives d’une image vont dans `{directory}/variants/{id de l’image}`.

```dotenv
ADMINPHP_MEDIA_DISK=s3
```

```php
'media' => [
    'disk' => env('ADMINPHP_MEDIA_DISK', 'public'),
    'directory' => 'adminphp',
    // …
],
```

Le disque doit être public pour que les images s’affichent sur le site. Avec le disque `public`, lancez `php artisan storage:link`.

### Fichiers acceptés

`media.max_size` est la taille maximale d’un fichier, en kilo-octets (10 Mo par défaut). `media.mimes` liste les extensions des images acceptées, `media.document_mimes` celles des documents, pour les champs `Files`.

```php
'max_size' => 20480,
'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'],
'document_mimes' => ['pdf', 'docx', 'xlsx'],
```

> [!WARNING]
> Le SVG n’est pas accepté, volontairement : un fichier SVG peut contenir des scripts. Ne l’ajoutez pas aux extensions.

N’oubliez pas les limites de PHP (`upload_max_filesize`, `post_max_size`) : elles doivent être au moins égales à `max_size`.

### Copies responsives

`media.sizes` donne les copies plus petites faites de chaque image, par nom et largeur en pixels. Elles servent aux images responsives du site : `$media->url('md')`, `$media->srcset()` et le composant `<x-adminphp::image>`.

```php
'sizes' => [
    'sm' => 480,
    'md' => 960,
    'lg' => 1600,
    'xl' => 2400,
],

'variant_format' => 'webp',
'variant_quality' => 80,
```

Une image n’est jamais agrandie : les tailles plus larges que l’original sont sautées. Les GIF, peut-être animés, ne gardent que leur original. `media.variant_format` est le format des copies et `media.variant_quality` leur qualité, de 1 à 100.

Après un changement de ces réglages, refaites les copies des images existantes :

```bash
php artisan adminphp:media:regenerate
```

Voir [Images responsives](/docs/images).

### Moteur d’images

`media.driver` choisit l’extension PHP qui fabrique les copies : `gd` ou `imagick`.

```dotenv
ADMINPHP_IMAGE_DRIVER=imagick
```

Si une image ne peut pas être lue, l’erreur est écrite dans le journal de Laravel et l’image garde son original seul.

### File d’attente

Les copies sont faites par le job `AdminPhp\Jobs\GenerateMediaVariantsJob`, mis dans la file d’attente après l’enregistrement de l’image. `media.queue` est la connexion de file d’attente utilisée ; vide, c’est la connexion par défaut (`QUEUE_CONNECTION`).

```dotenv
ADMINPHP_MEDIA_QUEUE=redis
```

Avec une connexion autre que `sync`, un worker doit tourner (`php artisan queue:work`). Voir [Déploiement](/docs/deployment).

## Verrous d’édition

Pendant qu’une personne modifie un contenu, les autres le voient en lecture seule. L’admin renouvelle le verrou toutes les 30 secondes ; `locks.ttl` est le délai, en secondes, après lequel un verrou non renouvelé (onglet fermé, connexion perdue) est libéré.

```php
'locks' => [
    'ttl' => 120,
],
```

Voir [Verrous d’édition](/docs/locks).

## Blocs

`blocks.views` est le dossier de `resources/views` où `renderBlocks()` cherche la vue de chaque bloc, nommée d’après son type : `blocks.text` pour un bloc `text`.

```php
'blocks' => [
    'views' => 'blocks',
],
```

Avec `'views' => 'site.blocks'`, la vue d’un bloc `quote` est `resources/views/site/blocks/quote.blade.php`. Voir [Blocs](/docs/blocks).

## Assistants IA

Avec `laravel/mcp` installé, `mcp` règle les serveurs auxquels se connectent les assistants IA :

```php
'mcp' => [
    'enabled' => env('ADMINPHP_MCP', true),
    'path' => 'mcp',
    'middleware' => ['throttle:60,1'],
    'dev_server' => env('ADMINPHP_MCP_DEV', env('APP_ENV') === 'local'),
],
```

- `enabled` active les deux serveurs. Avec `ADMINPHP_MCP=false`, ils n’existent plus, et la carte « Assistants IA » disparaît de « Mon compte ».
- `path` est l’adresse du serveur de contenu, sous celle de l’admin : `/admin/mcp`.
- `middleware` s’applique à ce serveur avant la vérification de la clé. Par défaut, il accepte 60 requêtes par minute.
- `dev_server` active le serveur de développement, par défaut dans l’environnement `local` seulement.

Voir [Assistants IA (MCP)](/docs/mcp).
