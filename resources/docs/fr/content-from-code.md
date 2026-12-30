# Créer des contenus par le code

- [Introduction](#introduction)
- [Les contenus de départ](#les-contenus-de-depart)
    - [Créer et publier](#creer-et-publier)
    - [Écrire les valeurs](#ecrire-les-valeurs)
    - [Relancer un seeder](#relancer-un-seeder)
    - [Les pages uniques](#les-pages-uniques)
    - [Quand le contenu est refusé](#quand-le-contenu-est-refuse)
- [Les factories](#les-factories)
    - [Générer une factory](#generer-une-factory)
    - [Les états](#les-etats)
- [Lequel choisir](#lequel-choisir)

## Introduction

Un nouveau site commence souvent avec quelques pages et un menu, et les tests ont eux aussi besoin de contenus. Écrire à la main les blocs, les liens entre contenus et les colonnes de publication est long, et dépend de la façon dont AdminPHP les range. Deux outils s’en chargent :

- `AdminPhp\Content` crée de vrais contenus, validés comme dans l’admin, depuis un seeder ou une commande ;
- le trait `BuildsContent` donne à vos factories ce qu’il faut aux tests.

Les deux travaillent avec les modules déclarés dans `routes/adminphp.php`.

## Les contenus de départ

### Créer et publier

Nommez le module, puis créez le contenu avec les valeurs de son formulaire :

```php
use AdminPhp\Content;
use App\AdminPhp\Modules\MenuLinkModule;
use App\AdminPhp\Modules\PageModule;

$about = Content::in(PageModule::class)->publish([
    'title' => 'À propos',
    'slug' => 'a-propos',
    'content' => [
        ['type' => 'text', 'content' => ['body' => "## Qui nous sommes\n\nUn **petit** atelier."]],
    ],
]);

Content::in(MenuLinkModule::class)->publish(['title' => 'À propos', 'target' => $about]);
```

Les deux méthodes rendent le modèle Eloquent :

| Méthode | Effet |
| --- | --- |
| `create($values)` | Enregistre le contenu. Dans un module publiable, il reste hors ligne |
| `publish($values, $startAt, $endAt)` | Enregistre le contenu et le met en ligne, dans la [période](/docs/publishing) donnée s’il y en a une |

```php
Content::in(PageModule::class)->publish($values, startAt: now()->addWeek());
```

Dans un module [trié à la main](/docs/trees), les nouveaux contenus vont à la fin, y compris dans un seeder qui utilise `WithoutModelEvents`.

### Écrire les valeurs

Les valeurs sont celles du formulaire, avec trois raccourcis :

| Champ | Ce que vous pouvez écrire |
| --- | --- |
| `RichText` | Du Markdown, qui devient le document de l’éditeur |
| `Browser` | Un modèle, ou plusieurs |
| Un champ traduisible | Une valeur par langue, ou une seule pour la langue par défaut |

Ils valent aussi dans les [blocs](/docs/blocks) et les répéteurs :

```php
Content::in(ProjectModule::class)->create([
    'title' => ['fr' => 'Maison du lac', 'en' => 'Lake House'],
    'related_projects' => [$barn, $library],
    'content' => [
        ['type' => 'quote', 'content' => ['quote' => 'La lumière d’abord.', 'author' => 'Camille']],
    ],
]);
```

### Relancer un seeder

`once()` nomme le champ qui reconnaît un contenu. Quand un contenu a déjà cette valeur, il est rendu tel quel, et rien n’est écrit :

```php
Content::in(PageModule::class)->once('slug')->publish([
    'title' => 'À propos',
    'slug' => 'a-propos',
]);
```

Le seeder peut donc être relancé sur un site en ligne sans défaire le travail des éditeurs. Les contenus à la corbeille comptent aussi : une page supprimée par un éditeur ne revient pas.

### Les pages uniques

Une [page unique](/docs/singletons) n’a qu’un contenu : `once()` n’a donc pas besoin de champ :

```php
Content::in(HomePageModule::class)->once()->publish(['title' => 'Bienvenue']);
```

Sans `once()`, créer un contenu qui existe déjà lève une `LogicException`.

### Quand le contenu est refusé

Les valeurs passent par la [validation](/docs/validation) du module, comme dans l’admin. Une valeur non valide lève une `ValidationException`, et `publish()` n’enregistre rien quand le contenu ne peut pas être publié.

## Les factories

### Générer une factory

L’option `--factory` du générateur de modules crée aussi la factory du modèle :

```bash
php artisan adminphp:make:module Project --factory
```

Pour une factory existante, ajoutez le trait :

```php
namespace Database\Factories;

use AdminPhp\Factories\BuildsContent;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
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

### Les états

```php
Project::factory()
    ->published()
    ->withRelated('related_projects', $projects)
    ->withBlocks([
        ['type' => 'text', 'content' => ['body' => "## Le lieu\n\nUne vue **superbe**."]],
    ])
    ->create();
```

| État | Effet |
| --- | --- |
| `published()` | En ligne, depuis maintenant sauf si `published_at` est donné |
| `unpublished()` | Hors ligne, jamais publié |
| `scheduled($startAt)` | Publié, mais visible sur le site à partir de cette date seulement, dans une semaine par défaut |
| `withRelated($field, $contents)` | Choisit des contenus dans un champ `Browser` : un modèle, plusieurs, ou une factory qui les crée |
| `withBlocks($blocks, $field)` | Remplit un champ `Blocks`, le premier du module par défaut |

Un champ ou un type de bloc inconnu lève une `InvalidArgumentException`.

## Lequel choisir

| | `Content` | `BuildsContent` |
| --- | --- | --- |
| Pour | Seeders, commandes, imports | Tests, données de démonstration |
| Valide le formulaire | Oui | Non : un test peut créer un contenu incomplet |
| Remplit les valeurs manquantes | Non | Oui, avec la `definition()` de la factory |

Voir [Tester votre site](/docs/testing) pour les tests.
