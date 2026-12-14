# Afficher les contenus

- [Introduction](#introduction)
- [Routes et contrôleurs](#routes-et-controleurs)
    - [Une liste de contenus](#une-liste-de-contenus)
    - [Un contenu par son adresse](#un-contenu-par-son-adresse)
- [Ne montrer que ce qui est en ligne](#ne-montrer-que-ce-qui-est-en-ligne)
- [Champs traduits](#champs-traduits)
- [Images](#images)
- [Blocs](#blocs)
- [Texte riche](#texte-riche)
- [Contenus liés](#contenus-lies)
- [Menus](#menus)
- [Réglages](#reglages)
- [Titre et description de la page](#titre-et-description-de-la-page)

## Introduction

AdminPHP ne génère pas votre site : il remplit vos tables. Le site reste une application Laravel ordinaire, avec vos routes, vos contrôleurs et vos vues Blade, qui lisent les contenus par leurs modèles Eloquent. Cette page rassemble les façons de les lire.

## Routes et contrôleurs

### Une liste de contenus

```php
// routes/web.php
Route::get('/projets', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projets/{slug}', [ProjectController::class, 'show'])->name('projects.show');
```

```php
class ProjectController extends Controller
{
    public function index(): View
    {
        return view('projects.index', [
            'projects' => Project::query()->published()->latest('published_at')->paginate(12),
        ]);
    }
}
```

### Un contenu par son adresse

```php
public function show(string $slug): View
{
    $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

    return view('projects.show', ['project' => $project]);
}
```

Avec une adresse traduite, cherchez dans la langue en cours :

```php
$project = Project::query()->published()
    ->where('slug->'.app()->getLocale(), $slug)
    ->firstOrFail();
```

> [!NOTE]
> Donnez à `$previewView` du module la vue de `show` : l’[aperçu](/docs/apercu) montrera le contenu exactement comme le site.

## Ne montrer que ce qui est en ligne

Pour un modèle publiable, `published()` ne garde que les contenus en ligne à cet instant : publiés, dans leur fenêtre de publication. N’oubliez jamais ce scope côté site. Voir [Publication](/docs/publication).

```php
Project::query()->published()->get();
$project->isPublished();
```

## Champs traduits

Un attribut traduit se lit dans la langue de l’application :

```blade
<h1>{{ $project->title }}</h1>
<p>{{ $project->getTranslation('lead', 'en') }}</p>
```

Voir [Traductions](/docs/traductions).

## Images

Un champ `Image` enregistre l’identifiant de son média. Ajoutez une méthode au modèle pour le charger :

```php
use AdminPhp\Models\Media;

public function coverMedia(): ?Media
{
    return $this->cover !== null ? Media::query()->find($this->cover) : null;
}
```

```blade
@if ($cover = $project->coverMedia())
    <x-adminphp::image :media="$cover" :alt="$project->title" sizes="(min-width: 1024px) 50vw, 100vw" class="aspect-[4/3] w-full object-cover" />
@endif
```

Voir [Images responsives](/docs/images) et [Point focal](/docs/point-focal).

## Blocs

```blade
{{ $project->renderBlocks() }}
```

Chaque bloc est rendu par sa vue, dans `resources/views/blocks`. Voir [Blocs](/docs/blocs).

## Texte riche

```blade
<x-adminphp::rich-text :content="$project->body" class="prose" />
```

Voir [Texte riche](/docs/texte-riche).

## Contenus liés

```blade
@foreach ($project->related('related_projects') as $relatedProject)
    <a href="{{ route('projects.show', $relatedProject->slug) }}">{{ $relatedProject->title }}</a>
@endforeach
```

Voir [Liens entre contenus](/docs/relations).

## Menus

Un menu est un module trié et imbriqué :

```php
$links = MenuLink::query()->roots()->ordered()->with('children')->get();
```

Voir [Ordre et arborescences](/docs/arborescences).

## Réglages

```blade
<footer>{{ app(AdminPhp\AdminPhp::class)->setting('site_name') }}</footer>
```

Voir [Réglages](/docs/reglages).

## Titre et description de la page

Les champs du contenu donnent naturellement le titre et la description de la page :

```blade
<x-layouts.site :title="$project->title" :description="$project->lead">
    {{-- … --}}
</x-layouts.site>
```

Pour des valeurs propres au référencement, ajoutez des champs dans la colonne de côté :

```php
Text::make('meta_title')->label('Titre pour les moteurs de recherche')->translatable()->maxLength(60)->inSidebar(),
Text::make('meta_description')->label('Description pour les moteurs de recherche')->multiline()->translatable()->inSidebar(),
```
