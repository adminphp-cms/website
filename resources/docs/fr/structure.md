# Structure du projet

- [Introduction](#introduction)
- [Vue d’ensemble](#vue-densemble)
- [Le code de l’admin](#le-code-de-ladmin)
    - [Modules](#modules)
    - [Modèles](#modeles)
    - [Blocs](#blocs)
    - [Réglages](#reglages)
    - [Le fichier des modules](#le-fichier-des-modules)
- [Les vues du site](#les-vues-du-site)
    - [Vues des blocs](#vues-des-blocs)
    - [Vues d’aperçu](#vues-dapercu)
- [Les fichiers publiés](#les-fichiers-publies)
    - [Configuration](#configuration)
    - [Migrations](#migrations)
    - [Traductions](#traductions)
    - [Fichiers de l’admin](#fichiers-de-ladmin)
- [Les fichiers de la médiathèque](#les-fichiers-de-la-mediatheque)
- [Ce que créent les générateurs](#ce-que-creent-les-generateurs)
    - [adminphp:make:module](#adminphpmakemodule)
    - [adminphp:make:block](#adminphpmakeblock)

## Introduction

AdminPHP ne vous impose pas de structure particulière : vos modèles restent dans `app/Models`, vos contrôleurs et vos vues là où vous les mettez d’habitude. Il ajoute quelques dossiers à votre application, créés par l’installateur et les générateurs. Cette page dit où vit chaque chose, et ce que chaque commande crée.

## Vue d’ensemble

Une application avec un module `Project`, un bloc `Quote` et des réglages :

```
app/
├── AdminPhp/
│   ├── Blocks/
│   │   └── QuoteBlock.php
│   ├── Modules/
│   │   └── ProjectModule.php
│   └── Settings/
│       └── SiteSettings.php
├── Http/Controllers/
│   └── ProjectController.php
└── Models/
    └── Project.php
config/
└── adminphp.php
database/migrations/
├── 2026_12_14_090000_create_adminphp_blocks_table.php
├── …
└── 2026_12_14_091500_create_projects_table.php
lang/vendor/adminphp/           (si vous publiez les traductions)
public/vendor/adminphp/
resources/views/
├── blocks/
│   └── quote.blade.php
└── projects/
    └── show.blade.php
routes/
├── adminphp.php
└── web.php
storage/app/public/adminphp/    (les fichiers de la médiathèque)
```

## Le code de l’admin

### Modules

Un module décrit un type de contenu dans l’admin : son modèle, son formulaire, sa liste. Les modules vivent dans `app/AdminPhp/Modules`, sous l’espace de noms `App\AdminPhp\Modules`, et leur classe se termine par `Module` :

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    // …
}
```

Le nom de la classe donne l’identifiant du module, utilisé dans les adresses de l’admin : `ProjectModule` devient `project`, `MenuLinkModule` devient `menu-link`. Voir [Modules](/docs/modules).

### Modèles

Les modèles des contenus sont des modèles Eloquent ordinaires, dans `app/Models`. AdminPHP leur ajoute des comportements par des traits (`HasPublication`, `HasBlocks`, `HasRevisions`…), sans classe de base à étendre.

### Blocs

Les blocs des champs `Blocks` vivent dans `app/AdminPhp/Blocks`, sous l’espace de noms `App\AdminPhp\Blocks`, et leur classe se termine par `Block`. Le nom de la classe donne le type du bloc, enregistré en base et utilisé pour trouver sa vue : `QuoteBlock` est de type `quote`, `ImageGalleryBlock` de type `image-gallery`. Voir [Blocs](/docs/blocks).

### Réglages

La classe des réglages du site se range dans `app/AdminPhp/Settings`, à côté des modules et des blocs, et s’enregistre au démarrage avec `registerSettings()` :

```php
use AdminPhp\AdminPhp;
use App\AdminPhp\Settings\SiteSettings;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->registerSettings(SiteSettings::class);
}
```

Aucun générateur ne crée cette classe. Voir [Réglages](/docs/settings).

### Le fichier des modules

`routes/adminphp.php` déclare les modules de l’admin. Il est créé par `php artisan adminphp:install`, et `adminphp:make:module` y ajoute chaque module qu’il génère :

```php
<?php

use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\PageModule;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(PageModule::class);

AdminPhpRoutes::module(ProjectModule::class);
```

Les modules apparaissent dans le menu de l’admin dans l’ordre de ce fichier. Il est lu à chaque démarrage de l’application, aussi quand les routes sont en cache. Son chemin se change avec la clé `routes` de la [configuration](/docs/configuration#modules).

> [!NOTE]
> Ce fichier ne contient pas les routes de votre site. Les pages qui affichent vos contenus restent dans `routes/web.php`, avec vos contrôleurs.

## Les vues du site

AdminPHP n’affiche rien sur votre site : vos contrôleurs et vos vues Blade s’en chargent. Deux sortes de vues ont cependant une place attendue.

### Vues des blocs

`$item->renderBlocks()` rend chaque bloc avec la vue nommée d’après son type, dans `resources/views/blocks` : `resources/views/blocks/quote.blade.php` pour un bloc `quote`. Le dossier se change avec la clé `blocks.views` de la [configuration](/docs/configuration#blocs).

```blade
{{-- resources/views/blocks/quote.blade.php --}}
<blockquote>{{ $block->translated('text') }}</blockquote>
```

### Vues d’aperçu

L’aperçu d’un module est rendu par la vue Blade nommée dans sa propriété `$previewView`, en général la vue de votre site qui affiche un contenu :

```php
protected ?string $previewView = 'projects.show';
```

Ici `resources/views/projects/show.blade.php`. Voir [Aperçu](/docs/preview).

## Les fichiers publiés

### Configuration

`config/adminphp.php` est publié par `adminphp:install` et n’est plus remplacé ensuite, sauf avec `--force`. Toutes ses clés sont dans [Configuration](/docs/configuration).

### Migrations

Les migrations d’AdminPHP sont copiées dans `database/migrations` par `adminphp:install`, avec la date du jour devant leur nom. Elles créent les tables du package, toutes préfixées par `adminphp_` (clé `table_prefix`) :

| Table | Contenu |
| --- | --- |
| `adminphp_users` | Les comptes de l’admin, à part des utilisateurs du site |
| `adminphp_password_reset_tokens` | Les liens de réinitialisation et d’invitation |
| `adminphp_medias` | Les fichiers de la médiathèque, leurs dimensions, leurs copies et leur point focal |
| `adminphp_media_usages` | Quels contenus utilisent quel fichier |
| `adminphp_blocks` | Les blocs des champs `Blocks` |
| `adminphp_related` | Les liens entre contenus des champs `Browser` |
| `adminphp_revisions` | Les brouillons et les versions publiées |
| `adminphp_locks` | Les verrous d’édition |
| `adminphp_settings` | Les valeurs des réglages |

Les migrations de vos modules, créées par `adminphp:make:module`, sont à côté et créent les tables de vos contenus (`projects`), sans préfixe. Versionnez les unes et les autres avec votre code.

### Traductions

Si vous publiez les traductions pour changer une phrase de l’admin, elles sont copiées dans `lang/vendor/adminphp`, un dossier par langue :

```bash
php artisan vendor:publish --tag=adminphp-lang
```

```
lang/vendor/adminphp/
├── en/
│   ├── common.php
│   ├── form.php
│   └── …
└── fr/
    └── …
```

Gardez seulement les fichiers et les lignes que vous changez : les autres viennent du package. Voir [Langue de l’admin](/docs/admin-language).

### Fichiers de l’admin

L’application Vue de l’admin, compilée, est publiée dans `public/vendor/adminphp` : un dossier `assets` et le manifeste `.vite/manifest.json`, d’où l’admin lit les fichiers à charger. Ne les modifiez pas : ils sont remplacés à chaque `adminphp:install` et à chaque publication de l’étiquette `adminphp-assets`.

## Les fichiers de la médiathèque

Avec la configuration par défaut, les fichiers envoyés dans la médiathèque sont sur le disque `public`, dans `storage/app/public/adminphp`, sous un nom aléatoire. Leurs copies responsives sont dans `storage/app/public/adminphp/variants/{id}`. Ils sont servis par le lien `public/storage` que crée `php artisan storage:link`.

Le disque et le dossier se changent avec `media.disk` et `media.directory` (voir [Configuration](/docs/configuration#mediatheque)).

## Ce que créent les générateurs

### adminphp:make:module

```bash
php artisan adminphp:make:module Project
```

| Fichier | Contenu |
| --- | --- |
| `app/Models/Project.php` | Le modèle, avec `HasUlids` et les traits des fonctionnalités choisies |
| `database/migrations/{date}_create_projects_table.php` | La table : identifiant ULID, `title`, et les colonnes des fonctionnalités |
| `app/AdminPhp/Modules/ProjectModule.php` | Le module, avec un champ `title` et les champs des fonctionnalités |
| `routes/adminphp.php` | La ligne `AdminPhpRoutes::module(ProjectModule::class);` et ses `use` |

Le nom de la table est le pluriel du modèle en snake case : `MenuLink` donne `menu_links`. Si une migration crée déjà cette table, elle n’est pas réécrite. Avec le module de base (publication et adresse), le modèle généré est :

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublication, HasUlids;
}
```

Et le module :

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $description = '';

    protected string $icon = 'file-text';

    public function form(): array
    {
        return [
            Text::make('title')->label('Titre')->required(),
            Slug::make('slug')->label('Adresse')->from('title')->prefix('/projects/'),
        ];
    }
}
```

Les libellés sont écrits dans la langue de l’admin (`Titre`, `Adresse` en français ; `Title`, `Address` en anglais). Les options de la commande sont détaillées dans [Commandes Artisan](/docs/artisan-commands#adminphpmakemodule).

### adminphp:make:block

```bash
php artisan adminphp:make:block Quote
```

La commande crée la classe `app/AdminPhp/Blocks/QuoteBlock.php`, avec un champ `text`, et sa vue, `resources/views/blocks/quote.blade.php`, qui l’affiche :

```php
namespace App\AdminPhp\Blocks;

use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Text;

class QuoteBlock extends Block
{
    protected string $title = 'Quote';

    protected string $description = '';

    protected string $icon = 'square';

    public function form(): array
    {
        return [
            Text::make('text')->label('Texte')->translatable()->required(),
        ];
    }
}
```

Le champ est `translatable()` quand le site a plusieurs langues de contenu. Il vous reste à autoriser le bloc dans un champ `Blocks` : `->allow([...Blocks::DEFAULTS, QuoteBlock::class])`.
