# Tester votre site

- [Introduction](#introduction)
- [Se connecter comme un éditeur](#se-connecter-comme-un-editeur)
- [Tester un module](#tester-un-module)
    - [Créer un contenu](#creer-un-contenu)
    - [Modifier et publier](#modifier-et-publier)
    - [Validation](#validation)
    - [Aperçu](#apercu)
- [Tester le site](#tester-le-site)
    - [Factories](#factories)
    - [Pages publiques](#pages-publiques)
    - [Blocs](#blocs)
- [Conseils](#conseils)

## Introduction

Vos modules, vos blocs et vos vues sont du code de votre application : testez-les comme le reste, avec Pest ou PHPUnit. Deux sortes de tests se complètent :

- les tests de l’admin passent par son API, comme le fait l’interface, et vérifient que vos formulaires enregistrent ce qu’il faut ;
- les tests du site créent des contenus avec des factories et vérifient vos pages.

## Se connecter comme un éditeur

Les comptes de l’admin sont des `AdminPhp\Models\User`, connectés par leur propre garde. Le package fournit une factory :

```php
use AdminPhp\AdminPhp;
use AdminPhp\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create(), app(AdminPhp::class)->guardName());
});
```

La factory crée un administrateur ; ses états `editor()`, `invited()`, `deactivated()` et `withTwoFactor()` donnent les autres cas.

```php
$this->actingAs(User::factory()->editor()->create(), app(AdminPhp::class)->guardName());
```

## Tester un module

L’API de l’admin est sous `/admin/api`. Les contenus d’un module sont à `/admin/api/modules/{module}/items`, où `{module}` est le nom du module en kebab-case (`ProjectModule` → `project`).

### Créer un contenu

Envoyez les valeurs du formulaire, dans la forme qu’il édite : un tableau par langue pour un champ traduit, une liste de références pour un `Browser`.

```php
it('creates a project', function () {
    $id = $this->postJson('/admin/api/modules/project/items', [
        'title' => ['fr' => 'Maison du lac'],
        'category' => 'housing',
        'related_projects' => [],
    ])->assertCreated()->json('data.id');

    expect(Project::query()->findOrFail($id))
        ->title->toBe('Maison du lac')
        ->slug->toBe('maison-du-lac');
});
```

### Modifier et publier

```php
it('publishes a project', function () {
    $project = Project::factory()->create();

    $this->putJson("/admin/api/modules/project/items/{$project->id}", ['title' => ['fr' => 'Nouveau titre']])
        ->assertOk();

    $this->postJson("/admin/api/modules/project/items/{$project->id}/publish")
        ->assertOk();

    expect($project->fresh()->isPublished())->toBeTrue();
});
```

La publication accepte aussi `publishStartAt` et `publishEndAt` pour une publication programmée, et `values` pour publier des modifications en même temps.

| Requête | Effet |
| --- | --- |
| `GET  /admin/api/modules/{module}/items` | La liste |
| `POST /admin/api/modules/{module}/items` | Créer |
| `GET  /admin/api/modules/{module}/items/{id}` | Lire |
| `PUT  /admin/api/modules/{module}/items/{id}` | Enregistrer (en brouillon pour un contenu publié avec `HasRevisions`) |
| `DELETE /admin/api/modules/{module}/items/{id}` | Mettre à la corbeille |
| `POST /admin/api/modules/{module}/items/{id}/publish` | Publier |
| `POST /admin/api/modules/{module}/items/{id}/unpublish` | Dépublier |
| `POST /admin/api/modules/{module}/items/{id}/duplicate` | Dupliquer |
| `POST /admin/api/modules/{module}/preview` | Aperçu d’un nouveau contenu |
| `POST /admin/api/modules/{module}/items/{id}/preview` | Aperçu d’un contenu |

### Validation

```php
it('asks for the address of an external link', function () {
    $this->postJson('/admin/api/modules/menu-link/items', [
        'title' => ['fr' => 'Instagram'],
        'kind' => 'external',
        'url' => null,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['url']);
});
```

### Aperçu

L’aperçu reçoit les valeurs sous `values`, et la langue sous `locale` :

```php
it('previews a project before it is saved', function () {
    $this->postJson('/admin/api/modules/project/preview', [
        'values' => ['title' => ['fr' => 'Maison du lac']],
        'locale' => 'fr',
    ])
        ->assertOk()
        ->assertSee('Maison du lac');
});
```

## Tester le site

### Factories

Donnez à vos modèles des factories avec le trait `BuildsContent` : il ajoute l’état publié, les blocs et les contenus liés.

```php
use AdminPhp\Factories\BuildsContent;

class ProjectFactory extends Factory
{
    use BuildsContent;

    public function definition(): array
    {
        return [
            'title' => ['fr' => fake()->sentence(3)],
            'slug' => fake()->unique()->slug(),
        ];
    }
}
```

`adminphp:make:module Project --factory` en génère une. Tous les états sont dans [Créer des contenus par le code](/docs/content-from-code#les-factories).

### Pages publiques

```php
it('shows only the projects online', function () {
    Project::factory()->published()->create(['title' => ['fr' => 'En ligne']]);
    Project::factory()->create(['title' => ['fr' => 'Brouillon']]);

    $this->get('/projets')
        ->assertOk()
        ->assertSee('En ligne')
        ->assertDontSee('Brouillon');
});
```

Si vos vues chargent leurs fichiers avec `@vite`, appelez `$this->withoutVite()` dans les tests qui ne compilent pas les assets.

### Blocs

Pour tester une vue, créez les blocs avec la factory :

```php
it('renders the quote blocks of a project', function () {
    Project::factory()->published()
        ->withBlocks([['type' => 'quote', 'content' => ['quote' => 'La lumière d’abord.', 'author' => 'Camille']]])
        ->create(['slug' => 'maison-du-lac']);

    $this->get('/projets/maison-du-lac')->assertSee('La lumière d’abord.');
});
```

Pour tester aussi le formulaire, créez-les par l’API, comme le fait l’admin :

```php
it('saves and renders the quote blocks of a project', function () {
    $id = $this->postJson('/admin/api/modules/project/items', [
        'title' => ['fr' => 'Maison du lac'],
        'content' => [
            ['type' => 'quote', 'content' => ['quote' => ['fr' => 'La lumière d’abord.'], 'author' => 'Camille']],
        ],
    ])->json('data.id');

    $this->postJson("/admin/api/modules/project/items/{$id}/publish")->assertOk();

    $this->get('/projets/maison-du-lac')->assertSee('La lumière d’abord.');
});
```

## Conseils

- Utilisez `RefreshDatabase` : les tests de l’admin écrivent en base.
- Un test qui passe par l’API vérifie à la fois votre formulaire, la validation et l’enregistrement : préférez-le à un `Model::create()` pour tester un module.
- Testez au moins une fois chaque page publique avec un contenu en ligne et un contenu hors ligne.
