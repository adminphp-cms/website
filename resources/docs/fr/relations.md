# Liens entre contenus

- [Introduction](#introduction)
- [Le champ Browser](#le-champ-browser)
- [Préparer le modèle](#preparer-le-modele)
- [Lire les contenus liés](#lire-les-contenus-lies)
    - [En relation Eloquent](#en-relation-eloquent)
    - [Plusieurs modules dans un champ](#plusieurs-modules-dans-un-champ)
    - [Contenus hors ligne](#contenus-hors-ligne)
    - [Toutes les lignes de liens](#toutes-les-lignes-de-liens)
- [Dans les blocs, les répéteurs et les réglages](#dans-les-blocs-les-repeteurs-et-les-reglages)
- [Aperçu](#apercu)
- [Suppression d’un contenu lié](#suppression-dun-contenu-lie)

## Introduction

Un contenu en mentionne souvent d’autres : les projets liés d’un projet, la critique mise en avant sur l’accueil, la page vers laquelle mène un lien du menu. Le champ `Browser` permet aux éditeurs de les choisir, dans l’ordre voulu, parmi les contenus d’un ou plusieurs modules.

## Le champ Browser

```php
use AdminPhp\Fields\Browser;

Browser::make('related_projects')
    ->label('Projets liés')
    ->modules([ProjectModule::class])
    ->max(3),

Browser::make('target')
    ->label('Page ou article')
    ->modules([PageModule::class, ArticleModule::class])
    ->max(1)
    ->required(),
```

| Méthode | Effet |
| --- | --- |
| `modules(array $moduleClasses)` | Les modules dans lesquels choisir |
| `max(int $max)` | Le nombre de contenus permis |

Dans l’admin, l’éditeur cherche les contenus par leur titre, les ajoute, les réordonne et les retire. Seuls des contenus existants des modules permis sont acceptés, chacun une fois.

## Préparer le modèle

Sur un module, les liens ne sont pas une colonne du modèle : ils sont enregistrés dans la table `adminphp_related`, avec leur ordre. Le modèle utilise le trait `HasRelated` :

```php
use AdminPhp\Concerns\HasRelated;

class Project extends Model
{
    use HasRelated;
}
```

Aucune migration n’est nécessaire.

## Lire les contenus liés

`related()` rend les contenus choisis dans un champ, dans l’ordre choisi, avec une requête par type de contenu :

```php
$relatedProjects = $project->related('related_projects');
```

```blade
@foreach ($project->related('related_projects') as $relatedProject)
    <a href="{{ route('projects.show', $relatedProject->slug) }}">{{ $relatedProject->title }}</a>
@endforeach
```

Un seul contenu :

```php
$target = $menuLink->related('target')->first();
```

Les contenus de plusieurs modules arrivent mélangés, dans l’ordre choisi : distinguez-les par leur classe.

### En relation Eloquent

`related()` fait ses requêtes à chaque appel. Pour précharger les contenus d’une liste, ou filtrer dessus, déclarez le champ comme une relation avec `relatedTo()`, en donnant le modèle et le nom du champ :

```php
use AdminPhp\Concerns\HasRelated;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Project extends Model
{
    use HasRelated;

    public function relatedProjects(): MorphToMany
    {
        return $this->relatedTo(Project::class, 'related_projects');
    }
}
```

```php
Project::query()->published()->with('relatedProjects')->get();
Project::query()->whereHas('relatedProjects', fn ($query) => $query->whereKey($project))->get();
```

Elle garde l’ordre choisi et laisse de côté ce qui n’est pas en ligne, dans `whereHas()` aussi, sauf si vous la déclarez avec `onlyPublished: false`. Elle est en lecture seule : `attach()`, `sync()` et les autres lèvent une `LogicException`, puisque c’est l’admin qui écrit les choix.

### Plusieurs modules dans un champ

Une relation donne un seul modèle. Quand un champ propose plusieurs modules, comme la cible d’un lien de menu, préchargez `relatedItems.related` : `related()` ne fait alors plus aucune requête.

```php
$links = MenuLink::query()->published()->with('relatedItems.related')->get();

$links->first()->related('target')->first(); // Une page, un article…
```

> [!NOTE]
> Une fois `relatedItems` chargée, `related()` la lit. Si votre code change les liens ensuite, rechargez-la avec `$menuLink->load('relatedItems.related')`.

### Contenus hors ligne

Par défaut, `related()` ne rend que les contenus que le site peut montrer : ceux d’un modèle publiable doivent être en ligne. Les contenus supprimés sont ignorés. Pour tous les avoir :

```php
$project->related('related_projects', onlyPublished: false);
```

### Toutes les lignes de liens

`relatedItems()` est la relation Eloquent vers les lignes de tous les champs `Browser` du modèle, triées. Utile pour savoir si un contenu a des liens sans les charger :

```php
$menuLink->relatedItems()->where('browser_name', 'target')->exists();
```

## Dans les blocs, les répéteurs et les réglages

Dans un bloc, un répéteur ou les réglages, les liens sont enregistrés avec le reste du contenu, en liste de références `[['type' => 'project', 'id' => '01J…'], …]`, où le type est le nom du module.

Dans un bloc, lisez-les avec `related()` :

```php
class FeaturedProjectsBlock extends Block
{
    public function form(): array
    {
        return [
            Browser::make('projects')->modules([ProjectModule::class])->max(4),
        ];
    }
}
```

```blade
{{-- resources/views/blocks/featured-projects.blade.php --}}
@foreach ($block->related('projects') as $project)
    <x-project-card :project="$project" />
@endforeach
```

Ailleurs, résolvez les références avec `Related::resolve()`, qui suit les mêmes règles :

```php
use AdminPhp\AdminPhp;
use AdminPhp\Models\Related;

$featured = Related::resolve(app(AdminPhp::class)->setting('featured_projects') ?? []);
```

## Aperçu

Dans l’[aperçu](/docs/preview), `related()` et les relations déclarées avec `relatedTo()` rendent les contenus choisis dans le formulaire, même non enregistrés : la vue n’a rien de particulier à faire.

## Suppression d’un contenu lié

Un contenu mis à la corbeille disparaît des liens sur le site, puisqu’il n’est plus trouvé, et réapparaît s’il est restauré. Supprimé définitivement, ses liens sont effacés, dans les deux sens.
