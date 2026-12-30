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
- [Lien de modification](#lien-de-modification)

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
> Donnez à `$previewView` du module la vue de `show` : l’[aperçu](/docs/preview) montrera le contenu exactement comme le site.

## Ne montrer que ce qui est en ligne

Pour un modèle publiable, `published()` ne garde que les contenus en ligne à cet instant : publiés, dans leur fenêtre de publication. N’oubliez jamais ce scope côté site. Voir [Publication](/docs/publishing).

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

Voir [Traductions](/docs/translations).

## Images

Un champ `Image` enregistre l’identifiant de son média dans sa colonne. Déclarez une relation ordinaire, sous un autre nom que la colonne :

```php
use AdminPhp\Models\Media;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

public function coverMedia(): BelongsTo
{
    return $this->belongsTo(Media::class, 'cover');
}
```

```blade
<x-adminphp::image :media="$project->coverMedia" :alt="$project->title" sizes="(min-width: 1024px) 50vw, 100vw" class="aspect-[4/3] w-full object-cover" />
```

Le composant n’affiche rien sans image. Dans une liste, chargez les couvertures avec les contenus : `Project::query()->published()->with('coverMedia')->get()`. La relation marche aussi dans l’[aperçu](/docs/preview), avec l’image choisie dans le formulaire.

Voir [Images responsives](/docs/images) et [Point focal](/docs/focal-point).

## Blocs

```blade
{{ $project->renderBlocks() }}
```

Chaque bloc est rendu par sa vue, dans `resources/views/blocks`. Voir [Blocs](/docs/blocks).

## Texte riche

```blade
<x-adminphp::rich-text :content="$project->body" class="prose" />
```

Voir [Texte riche](/docs/rich-text).

## Contenus liés

```blade
@foreach ($project->related('related_projects') as $relatedProject)
    <a href="{{ route('projects.show', $relatedProject->slug) }}">{{ $relatedProject->title }}</a>
@endforeach
```

Pour les charger avec une liste, déclarez-les comme une relation. Voir [Liens entre contenus](/docs/relations).

## Menus

Un menu est un module trié et imbriqué :

```php
$links = MenuLink::query()->roots()->ordered()->with('children')->get();
```

Voir [Ordre et arborescences](/docs/trees).

## Réglages

```blade
<footer>{{ app(AdminPhp\AdminPhp::class)->setting('site_name') }}</footer>
```

Voir [Réglages](/docs/settings).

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

## Lien de modification

`<x-adminphp::edit-link>` relie une page du site au formulaire de son contenu dans l’admin. Seuls les utilisateurs connectés à l’admin le voient. Il n’affiche rien aux visiteurs, ni pour un modèle sans module :

```blade
<x-adminphp::edit-link :item="$project" class="edit-button" target="_blank" />
```

Le lien vient sans style, et dit « Modifier dans l’admin », dans la [langue de l’admin](/docs/admin-language). Le contenu du composant remplace ce texte.

Pour votre propre balisage, `AdminPhp` donne l’adresse, `null` pour un modèle sans module, et dit s’il faut la montrer :

```blade
@inject('adminPhp', 'AdminPhp\AdminPhp')

@if ($adminPhp->canAccess(request()) && $url = $adminPhp->editUrl($project))
    <a href="{{ $url }}">Modifier ce projet</a>
@endif
```

> [!WARNING]
> N’incluez pas ce lien dans des pages mises en cache pour tous les visiteurs : tous recevraient la version de la personne qui a rempli le cache.
