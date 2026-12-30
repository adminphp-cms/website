# Aperçu

- [Introduction](#introduction)
- [Activer l’aperçu](#activer-lapercu)
- [La vue de l’aperçu](#la-vue-de-lapercu)
    - [Les variables passées à la vue](#les-variables-passees-a-la-vue)
    - [Passer d’autres variables](#passer-dautres-variables)
    - [Rendre autre chose qu’une vue](#rendre-autre-chose-quune-vue)
- [Le contenu prévisualisé](#le-contenu-previsualise)
    - [Un contenu jamais enregistré](#un-contenu-jamais-enregistre)
    - [Blocs et liens non enregistrés](#blocs-et-liens-non-enregistres)
    - [La langue de l’aperçu](#la-langue-de-lapercu)
- [Dans l’admin](#dans-ladmin)
- [Quand l’aperçu échoue](#quand-lapercu-echoue)

## Introduction

L’aperçu montre un contenu tel qu’il apparaîtra sur le site, avec les modifications en cours dans le formulaire, sans rien enregistrer. Il est rendu par une vue Blade de votre site, la même que celle de la vraie page : l’éditeur voit sa mise en page, ses polices et ses blocs, pas une imitation.

Rien n’est écrit en base : ni le contenu, ni ses blocs, ni ses liens. Un contenu publié reste tel qu’il est sur le site pendant que l’éditeur prévisualise ses changements.

## Activer l’aperçu

Donnez à la propriété `$previewView` du module le nom de la vue qui affiche un contenu sur le site :

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Modules\Module;
use App\Models\Project;

class ProjectModule extends Module
{
    protected string $model = Project::class;

    protected ?string $previewView = 'projects.show';
}
```

Le formulaire gagne alors le bouton « Aperçu ». Sans `$previewView` (`null` par défaut), le module n’a pas d’aperçu.

## La vue de l’aperçu

### Les variables passées à la vue

La vue reçoit le contenu deux fois : dans `$item`, et sous le nom du module en camelCase. `ProjectModule` donne `$project`, `MenuLinkModule` donne `$menuLink`, `HomePageModule` donne `$homePage`. Une vue écrite pour le contrôleur du site, qui attend `$project`, sert donc telle quelle :

```php
// routes/web.php
Route::get('/projets/{slug}', function (string $slug) {
    $project = Project::query()->published()->where('slug', $slug)->firstOrFail();

    return view('projects.show', ['project' => $project]);
});
```

```blade
{{-- resources/views/projects/show.blade.php --}}
<x-layouts.site :title="$project->title">
    <h1>{{ $project->title }}</h1>

    {{ $project->renderBlocks() }}
</x-layouts.site>
```

### Passer d’autres variables

Quand la vue attend d’autres variables, surchargez `previewData()`. Elle reçoit le contenu prévisualisé et renvoie les variables de la vue :

```php
use Illuminate\Database\Eloquent\Model;

protected function previewData(Model $item): array
{
    return [
        'project' => $item,
        'otherProjects' => Project::query()->published()->whereKeyNot($item->getKey())->limit(3)->get(),
    ];
}
```

Gardez le contenu sous le nom qu’attend la vue : les variables renvoyées remplacent celles par défaut.

### Rendre autre chose qu’une vue

Pour un rendu qui ne passe pas par `view()`, surchargez `preview()`. Elle reçoit le contenu et renvoie une vue (`Renderable`) ou directement le HTML :

```php
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Database\Eloquent\Model;

public function preview(Model $item): Renderable|string
{
    return view('projects.show', [
        'project' => $item,
        'isPreview' => true,
    ]);
}
```

Gardez `$previewView` renseigné : c’est lui qui fait apparaître le bouton « Aperçu ».

## Le contenu prévisualisé

Le contenu passé à la vue est une copie en mémoire du contenu enregistré, à laquelle s’ajoutent les valeurs du formulaire : brouillon en attente et modifications non enregistrées compris. Il n’est jamais enregistré. Les valeurs ne sont pas validées : un formulaire incomplet se prévisualise aussi.

Les champs se calculent comme à l’enregistrement : une adresse (`Slug`) laissée vide est générée à partir du titre, comme elle le serait. Les relations Eloquent que vous chargez dans la vue lisent la base, donc les valeurs enregistrées, sauf deux qui suivent le formulaire : un `belongsTo` sur la colonne d’un champ, comme le [média d’un champ `Image`](/docs/displaying-content#images), et celles déclarées avec [`relatedTo()`](/docs/relations#en-relation-eloquent).

### Un contenu jamais enregistré

L’aperçu marche aussi avant le premier enregistrement. Le contenu est alors un modèle neuf : `$item->exists` vaut `false`. Un modèle à clés ULID ou UUID reçoit une clé temporaire, qui ne correspond à rien dans la base ; sinon, sa clé est `null`.

> [!WARNING]
> Une vue qui construit une adresse à partir de la clé du contenu, `route('projects.edit', $project)` par exemple, échoue ou ne mène nulle part sur un contenu jamais enregistré. Testez `$project->exists` avant, ou construisez l’adresse avec le slug.

### Blocs et liens non enregistrés

Avec `HasBlocks`, `$item->blocks` et `$item->renderBlocks()` donnent les blocs du formulaire, dans leur ordre, même ceux qui viennent d’être ajoutés. Avec `HasRelated`, `$item->related('…')` donne les contenus choisis dans le formulaire, pas ceux qui sont enregistrés (voir [Liens entre contenus](/docs/relations)) :

```blade
{{ $project->renderBlocks() }}

@foreach ($project->related('related_projects') as $related)
    <a href="/projets/{{ $related->slug }}">{{ $related->title }}</a>
@endforeach
```

`related()` garde son comportement : sans `onlyPublished: false`, il ne donne que les contenus publiés, dans l’aperçu comme sur le site.

### La langue de l’aperçu

L’aperçu est rendu dans la langue de saisie choisie dans le formulaire : AdminPHP y règle la langue de l’application le temps du rendu. `$project->title`, `__()` et `$block->translated()` donnent donc le texte de cette langue. Voir [Traductions](/docs/translations).

## Dans l’admin

Le bouton « Aperçu » de l’en-tête du formulaire ouvre l’aperçu à côté du texte, ou en plein écran dans une fenêtre étroite :

- il suit le formulaire : chaque modification le met à jour après un court instant, avec « Mise à jour… » pendant le rendu ;
- l’en-tête rappelle « Modifications non enregistrées comprises » et la langue prévisualisée ;
- « Plein écran » et « Afficher à côté du texte » passent de l’un à l’autre ;
- trois boutons montrent la page à la largeur d’un « Ordinateur », d’une « Tablette » ou d’un « Mobile » ;
- « Actualiser » refait le rendu, « Fermer l’aperçu » ou la touche Échap le ferment.

Les liens de la page prévisualisée s’ouvrent dans un nouvel onglet, à condition que la vue rende une page complète, avec sa balise `<head>`.

## Quand l’aperçu échoue

Une erreur levée pendant le rendu ne casse pas l’admin. L’aperçu affiche « L’aperçu n’a pas pu être affiché : » suivi du message de l’erreur d’origine, sans le chemin du fichier de la vue, et l’erreur est rapportée comme les autres exceptions de l’application, dans vos logs.

Les erreurs les plus fréquentes viennent d’une valeur vide que la vue n’attendait pas, sur un contenu en cours de rédaction. Prévoyez ces cas avec l’opérateur `?->` ou `??` :

```blade
<p>Livré en {{ $project->completed_on?->format('Y') ?? '…' }}</p>

@if ($cover = \AdminPhp\Models\Media::query()->find($project->cover))
    <x-adminphp::image :media="$cover" sizes="100vw" />
@endif
```

Un module sans `$previewView` n’a pas de bouton « Aperçu », et sa route d’aperçu répond 404.
