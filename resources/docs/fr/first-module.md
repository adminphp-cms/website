# Premier module

- [Introduction](#introduction)
- [Générer le module](#generer-le-module)
- [Ajouter les colonnes](#ajouter-les-colonnes)
- [Compléter le modèle](#completer-le-modele)
- [Décrire le formulaire](#decrire-le-formulaire)
    - [Le titre et la description du module](#le-titre-et-la-description-du-module)
- [Régler la liste](#regler-la-liste)
    - [Les colonnes](#les-colonnes)
    - [Les filtres](#les-filtres)
- [Lancer les migrations](#lancer-les-migrations)
- [Écrire dans l’admin](#ecrire-dans-ladmin)
- [Afficher les projets sur le site](#afficher-les-projets-sur-le-site)
    - [Les routes](#les-routes)
    - [Le contrôleur](#le-controleur)
    - [Les vues](#les-vues)
- [Prévisualiser avant de publier](#previsualiser-avant-de-publier)
- [Et ensuite](#et-ensuite)

## Introduction

Ce tutoriel construit un contenu de bout en bout : les projets d’un bureau d’architectes. Chaque projet a un titre, une adresse, un résumé, un lieu, une année, une catégorie et une image de couverture. Les architectes les écrivent et les publient dans l’admin ; le site les liste sur `/projets` et affiche chacun sur sa propre page.

Un module tient en trois fichiers : un modèle Eloquent, une migration et la classe du module. Le générateur les crée pour vous. Avant de commencer, AdminPHP doit être [installé](/docs/installation).

## Générer le module

```bash
php artisan adminphp:make:module Project
```

La commande propose d’abord un module de base, avec publication et adresse. Acceptez : c’est ce qu’il faut à un contenu qui a sa propre page sur le site. En refusant, vous choisiriez les fonctionnalités une à une (révisions, traductions, corbeille, ordre manuel, blocs), aussi disponibles en options : voir [Commandes Artisan](/docs/artisan-commands#adminphpmakemodule).

La commande crée quatre choses :

- le modèle `app/Models/Project.php` ;
- la migration `database/migrations/{date}_create_projects_table.php` ;
- le module `app/AdminPhp/Modules/ProjectModule.php` ;
- la déclaration du module dans `routes/adminphp.php` :

```php
use AdminPhp\Facades\AdminPhpRoutes;
use App\AdminPhp\Modules\ProjectModule;

AdminPhpRoutes::module(ProjectModule::class);
```

## Ajouter les colonnes

La migration générée contient déjà l’identifiant, le titre, l’adresse (`slug`) et les colonnes de la publication. Ajoutez celles de vos champs :

```php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('category', 50)->nullable();
            $table->ulid('cover')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->date('completed_on')->nullable();
            $table->publication();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
```

Deux points à noter :

- `$table->publication()` ajoute les colonnes de la publication : `status`, `published_at`, `publish_start_at` et `publish_end_at`, avec leur index.
- Un champ `Image` enregistre l’identifiant de l’image dans la médiathèque, un ULID : la colonne `cover` est donc un `ulid()`.

## Compléter le modèle

Le modèle généré utilise deux traits : `HasPublication` pour la publication, `HasUlids` pour l’identifiant. Ajoutez les casts des colonnes qui ne sont pas du texte :

```php
namespace App\Models;

use AdminPhp\Concerns\HasPublication;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasPublication, HasUlids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'completed_on' => 'date',
        ];
    }
}
```

## Décrire le formulaire

Le formulaire de l’admin est la méthode `form()` du module : une liste de champs, dans l’ordre où ils s’affichent. Chaque champ porte le nom de sa colonne.

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Date;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use AdminPhp\Fields\Toggle;
use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected string $title = 'Projets';

    protected string $description = 'Les réalisations du bureau.';

    protected string $icon = 'briefcase';

    public function form(): array
    {
        return [
            Text::make('title')->label('Titre')->required(),
            Slug::make('slug')->label('Adresse')->from('title')->prefix('/projets/'),
            Text::make('summary')->label('Résumé')->multiline()->maxLength(400)
                ->note('Affiché dans la liste des projets.'),
            Text::make('location')->label('Lieu')->placeholder('Lausanne'),
            Text::make('year')->label('Année')->number(min: 1950, max: 2100),
            Date::make('completed_on')->label('Livraison'),
            Select::make('category')->label('Catégorie')->options([
                'housing' => 'Logement',
                'public' => 'Équipement public',
                'renovation' => 'Rénovation',
            ])->inSidebar(),
            Image::make('cover')->label('Couverture')->inSidebar(),
            Toggle::make('is_featured')->label('À la une')->inSidebar(),
        ];
    }
}
```

Quelques méthodes utilisées ici :

| Méthode | Effet |
| --- | --- |
| `required()` | Le champ doit être rempli pour enregistrer |
| `from('title')` | L’adresse se remplit à partir du titre, tant qu’elle n’a pas été changée |
| `prefix('/projets/')` | Le début de l’adresse, affiché devant le champ |
| `multiline()` | Une zone de texte sur plusieurs lignes |
| `number(min: …, max: …)` | Un nombre, validé et enregistré comme tel |
| `note()` | Une aide affichée sous le champ |
| `placeholder()` | Un exemple affiché tant que le champ est vide |
| `inSidebar()` | Le champ va dans la colonne de côté, avec la publication et l’adresse |

L’adresse (`Slug`) va d’elle-même dans la colonne de côté. Tous les champs et leurs options sont dans [Champs](/docs/fields).

### Le titre et la description du module

Trois propriétés règlent l’apparence du module dans l’admin :

- `$title` est son nom dans le menu. Sans lui, c’est le pluriel du nom de la classe en anglais (« Projects »).
- `$description` est une phrase affichée sous ce titre.
- `$icon` est le nom d’une icône [Lucide](https://lucide.dev/icons), en kebab case : `briefcase`, `newspaper`, `calendar`…

## Régler la liste

### Les colonnes

Par défaut, la liste des projets montre le titre, le statut de publication et la date de dernière modification. La méthode `columns()` du module la change :

```php
use AdminPhp\Modules\Column;

public function columns(): array
{
    return [
        Column::make('cover'),
        Column::make('title')->sortable(),
        Column::status(),
        Column::make('category')->sortable(),
        Column::make('year')->label('Année')->sortable(),
        Column::make('updated_at')->label('Modifié')->sortable(),
    ];
}
```

Une colonne prend le libellé et le format de son champ : une vignette pour `cover`, le libellé de l’option pour `category`. `Column::status()` montre le statut de publication (en ligne, programmé, hors ligne). `sortable()` permet de trier la liste en cliquant sur l’en-tête.

### Les filtres

Les champs `Select` et `Toggle` peuvent servir de filtres au-dessus de la liste :

```php
use AdminPhp\Modules\Filter;

public function filters(): array
{
    return [
        Filter::make('category'),
        Filter::make('is_featured'),
    ];
}
```

Voir [Listes](/docs/listings) pour la recherche, le tri par défaut et les vues.

## Lancer les migrations

```bash
php artisan migrate
```

Rechargez l’admin : « Projets » apparaît dans la rubrique « Contenus » du menu.

## Écrire dans l’admin

1. Ouvrez « Projets », puis cliquez sur « Créer ».
2. Saisissez le titre, par exemple « Maison de la Rive ». L’adresse se remplit toute seule : `/projets/maison-de-la-rive`.
3. Remplissez les autres champs. Dans la colonne de côté, choisissez une catégorie et une couverture dans la médiathèque, ou envoyez une nouvelle image.
4. Cliquez sur « Enregistrer » (ou ⌘/Ctrl+S). Le projet est enregistré, mais pas encore visible sur le site : il est « Hors ligne ».
5. Cliquez sur « Publier ». Le projet est « En ligne ».

Dans le panneau de publication, « Programmer la publication » choisit une date de mise en ligne et une date de fin. Un projet programmé n’apparaît sur le site qu’entre ces deux dates.

> [!NOTE]
> Ce module n’a pas de révisions : une fois le projet en ligne, chaque enregistrement change le site tout de suite. Pour que les modifications d’un contenu publié attendent dans un brouillon, générez le module avec `--revisions` (voir [Brouillons et versions](/docs/drafts-and-revisions)).

## Afficher les projets sur le site

AdminPHP n’affiche rien sur votre site : vos projets sont des modèles Eloquent, lus par vos contrôleurs et rendus par vos vues.

### Les routes

Dans `routes/web.php` :

```php
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/projets', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projets/{slug}', [ProjectController::class, 'show'])->name('projects.show');
```

### Le contrôleur

```bash
php artisan make:controller ProjectController
```

Le scope `published()` de `HasPublication` ne garde que les projets en ligne et dans leur période de publication :

```php
namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Contracts\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->published()
            ->orderByDesc('year')
            ->get();

        return view('projects.index', ['projects' => $projects]);
    }

    public function show(string $slug): View
    {
        $project = Project::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('projects.show', ['project' => $project]);
    }
}
```

Un projet hors ligne, pas encore en ligne ou expiré renvoie ainsi une erreur 404.

### Les vues

La liste, dans `resources/views/projects/index.blade.php` :

```blade
<h1>Projets</h1>

@foreach ($projects as $project)
    <article>
        <h2><a href="{{ route('projects.show', $project->slug) }}">{{ $project->title }}</a></h2>
        <p>{{ $project->location }}, {{ $project->year }}</p>
        <p>{{ $project->summary }}</p>
    </article>
@endforeach
```

La page d’un projet, dans `resources/views/projects/show.blade.php`. Le champ `cover` contient l’identifiant de l’image : le modèle `Media` la retrouve, et le composant `<x-adminphp::image>` l’affiche avec ses copies responsives :

```blade
@php($cover = \AdminPhp\Models\Media::query()->find($project->cover))

<article>
    <h1>{{ $project->title }}</h1>

    <x-adminphp::image :media="$cover" :alt="$project->title" sizes="100vw" />

    <p>{{ $project->location }} · {{ $project->completed_on?->translatedFormat('F Y') }}</p>

    <p>{!! nl2br(e($project->summary)) !!}</p>
</article>
```

Le composant n’affiche rien quand le projet n’a pas de couverture. Voir [Images responsives](/docs/images) et [Afficher les contenus](/docs/displaying-content).

## Prévisualiser avant de publier

L’aperçu montre un projet tel qu’il sera sur le site, avec les modifications pas encore enregistrées. Il réutilise votre propre vue : donnez son nom au module.

```php
class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected ?string $previewView = 'projects.show';

    // …
}
```

Le bouton « Aperçu » apparaît dans le formulaire. La vue reçoit le projet sous deux noms : `$item`, et le nom du module en camel case, ici `$project`. C’est pour cela que la vue `projects.show` ci-dessus calcule elle-même la couverture : elle fonctionne aussi bien pour le site que pour l’aperçu, sans rien attendre du contrôleur.

> [!WARNING]
> Le projet de l’aperçu n’est jamais enregistré, et ses valeurs ne sont pas validées : un champ obligatoire peut être vide. Écrivez la vue pour qu’elle supporte un champ vide, comme `completed_on?->` ci-dessus.

Voir [Aperçu](/docs/preview).

## Et ensuite

- Traduire les projets : [Traductions](/docs/translations).
- Construire la page d’un projet avec des blocs : [Blocs](/docs/blocks).
- Garder les modifications dans un brouillon et restaurer d’anciennes versions : [Brouillons et versions](/docs/drafts-and-revisions).
- Ordonner les projets à la main : [Ordre et arborescences](/docs/trees).
- Toutes les options d’un module : [Modules](/docs/modules).
