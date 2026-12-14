# Guide de contribution

- [Introduction](#introduction)
- [Les dépôts](#les-depots)
- [Le package core](#le-package-core)
    - [Installer le projet](#installer-le-projet)
    - [Lancer les tests](#lancer-les-tests)
    - [Tester sur MySQL et PostgreSQL](#tester-sur-mysql-et-postgresql)
    - [Écrire des tests](#ecrire-des-tests)
    - [Style du code](#style-du-code)
- [L’admin Vue](#ladmin-vue)
    - [Reconstruire les fichiers compilés](#reconstruire-les-fichiers-compiles)
    - [Essayer l’admin en local](#essayer-ladmin-en-local)
    - [Les traductions](#les-traductions)
- [La documentation et le site](#la-documentation-et-le-site)
- [Branches et pull requests](#branches-et-pull-requests)
    - [L’intégration continue](#lintegration-continue)

## Introduction

Merci de vouloir améliorer AdminPHP ! Corrections, nouvelles fonctionnalités, traductions ou documentation : toute contribution passe par une pull request sur GitHub. Cette page explique où se trouve chaque partie du projet, comment lancer les tests et ce qu’une pull request doit contenir pour être acceptée.

## Les dépôts

Le projet est réparti en trois dépôts de l’organisation [adminphp-cms](https://github.com/adminphp-cms) :

| Dépôt | Contenu |
| --- | --- |
| [adminphp-cms/core](https://github.com/adminphp-cms/core) | Le package Composer `adminphp-cms/core` : le code PHP, l’admin Vue, les migrations, les traductions et les générateurs |
| [adminphp-cms/website](https://github.com/adminphp-cms/website) | Le site du projet et cette documentation, lui-même édité avec AdminPHP |
| [adminphp-cms/starter](https://github.com/adminphp-cms/starter) | L’application de départ d’un nouveau site, avec AdminPHP déjà en place |

Un bug ou une fonctionnalité de l’admin concerne `core`. Une erreur dans la documentation concerne `website`.

## Le package core

### Installer le projet

Clonez le dépôt et installez ses dépendances PHP :

```bash
git clone git@github.com:adminphp-cms/core.git adminphp
cd adminphp
composer install
```

Le package demande PHP 8.3 ou plus, avec les extensions `gd`, `exif` et `fileinfo`. Il est testé avec Laravel 12 et 13, grâce à [Orchestra Testbench](https://packages.tools/testbench).

### Lancer les tests

Les tests utilisent [Pest](https://pestphp.com) :

```bash
vendor/bin/pest
```

Ou, avec le script Composer :

```bash
composer test
```

Ils tournent par défaut sur SQLite en mémoire : rien à configurer. Pour ne lancer qu’un fichier ou qu’un test :

```bash
vendor/bin/pest tests/Feature/PublicationTest.php
vendor/bin/pest --filter="publishes an item"
```

Les tests sont rangés par sujet :

| Dossier | Contenu |
| --- | --- |
| `tests/Feature` | L’API de l’admin, les champs, la publication, la médiathèque… |
| `tests/Console` | Les commandes Artisan et les générateurs |
| `tests/Routing` | La déclaration des modules dans `routes/adminphp.php` |
| `tests/Fixtures` | Les modules, modèles, blocs et réglages d’exemple utilisés par les tests |
| `tests/database/migrations` | Les tables des modèles d’exemple |

### Tester sur MySQL et PostgreSQL

AdminPHP fonctionne sur SQLite, MySQL 8 et PostgreSQL. Une requête ou une migration qui touche à la base doit passer sur les trois. Pour lancer les tests sur MySQL ou PostgreSQL, créez une base vide et donnez sa connexion par les variables d’environnement :

```bash
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=adminphp \
DB_USERNAME=root DB_PASSWORD=secret vendor/bin/pest
```

```bash
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5432 DB_DATABASE=adminphp \
DB_USERNAME=postgres DB_PASSWORD=secret vendor/bin/pest
```

> [!NOTE]
> Les colonnes JSON ne gardent pas l’ordre de leurs clés sur MySQL, et PostgreSQL est strict sur les types et l’ordre des clés étrangères. Ce sont les deux sources les plus courantes d’un test qui passe sur SQLite et échoue ailleurs.

### Écrire des tests

Toute correction ou fonctionnalité arrive avec ses tests Pest. Les tests de `tests/Feature` appellent l’API de l’admin comme le ferait l’application Vue, avec un administrateur connecté par `actingAsAdmin()` (défini dans `tests/Pest.php`) :

```php
use AdminPhp\Tests\Fixtures\Article;

it('publishes an article', function () {
    actingAsAdmin();

    $article = Article::query()->forceCreate(['title' => ['fr' => 'Une grange en pierre']]);

    $this->postJson("/admin/api/modules/article/items/{$article->id}/publish")->assertOk();

    expect($article->fresh()->isPublished())->toBeTrue();
});
```

Le module `ArticleModule` de `tests/Fixtures` est enregistré pour chaque test. Il utilise presque tous les champs : servez-vous-en avant d’ajouter un nouveau module d’exemple.

### Style du code

Le code PHP suit le style de [Laravel Pint](https://laravel.com/docs/pint). Formatez-le avant de proposer vos changements :

```bash
composer format
```

L’intégration continue vérifie le style avec `vendor/bin/pint --test`.

## L’admin Vue

L’admin est une application Vue 3 en TypeScript, dans `resources/js`. Elle est livrée compilée : les applications qui installent AdminPHP n’ont rien à construire. Les fichiers compilés sont donc versionnés dans le dossier `public` du dépôt, que les applications publient dans `public/vendor/adminphp`.

### Reconstruire les fichiers compilés

Après une modification de `resources/js`, installez les dépendances et reconstruisez l’admin :

```bash
npm install
npm run build
```

`npm run build` vérifie d’abord les types (`vue-tsc`), puis compile avec Vite dans `public`. Pour vérifier les types seuls :

```bash
npm run typecheck
```

Pendant le développement, `npm run dev` recompile l’admin à chaque modification.

> [!WARNING]
> Committez le dossier `public` reconstruit avec vos changements de `resources/js`. L’intégration continue relance `npm run build` et échoue si le résultat diffère des fichiers committés.

### Essayer l’admin en local

Le dépôt contient une petite application Testbench (dossier `workbench`) qui enregistre le module d’exemple `ArticleModule`. Ce script crée sa base SQLite, lance les migrations et démarre un serveur :

```bash
composer serve
```

L’admin s’ouvre sur `/admin`. Créez-y un compte avec la commande du package, lancée par Testbench :

```bash
vendor/bin/testbench adminphp:user
```

### Les traductions

Les textes de l’admin sont dans `lang/en` et `lang/fr`. Une nouvelle ligne s’ajoute dans les deux langues, sous la même clé. Les lignes lues par l’application Vue sont dans les fichiers listés par `SpaController::INTERFACE_GROUPS` (`common`, `listing`, `form`…) ; les questions des générateurs sont dans `console.php`, les emails dans `notifications.php`.

## La documentation et le site

La documentation est dans le dépôt `website`, un fichier Markdown par page dans `resources/docs`. Le menu, avec le titre de chaque page, est dans `config/docs.php`. Chaque page a un lien pour la modifier directement sur GitHub.

Pour faire tourner le site en local, clonez `core` à côté de lui, dans un dossier `adminphp` : le site l’utilise par un lien symbolique, et vos changements du package s’y voient tout de suite.

```bash
git clone git@github.com:adminphp-cms/core.git adminphp
git clone git@github.com:adminphp-cms/website.git adminphp-website
cd adminphp-website
composer run setup
php artisan storage:link
php artisan db:seed
```

## Branches et pull requests

1. Forkez le dépôt et créez une branche depuis `main`, nommée d’après le changement : `fix/slug-accents`, `feature/date-range-filter`.
2. Faites un changement par pull request : une correction, ou une fonctionnalité avec ses tests et sa documentation.
3. Avant d’ouvrir la pull request, lancez les tests (`vendor/bin/pest`), le formatage (`composer format`) et, si vous avez touché à l’admin, `npm run build`.
4. Décrivez ce que le changement corrige ou apporte, et comment le vérifier. Pour une modification visible dans l’admin, une capture d’écran aide la relecture.

Une nouvelle fonctionnalité qui change l’API publique (une méthode d’un champ, une clé de configuration, une commande) gagne à être discutée d’abord dans une issue.

### L’intégration continue

Chaque pull request lance trois vérifications sur GitHub Actions :

| Vérification | Ce qu’elle lance |
| --- | --- |
| Tests | `vendor/bin/pest --compact` avec PHP 8.3, 8.4 et 8.5, Laravel 12 et 13, sur SQLite ; puis PHP 8.5 et Laravel 13 sur MySQL 8.4 et PostgreSQL 16 |
| Code style | `vendor/bin/pint --test` |
| Admin front | `npm run build`, puis la vérification que `public` correspond aux fichiers committés |

Une pull request est fusionnée une fois les trois vérifications au vert et la relecture faite.
