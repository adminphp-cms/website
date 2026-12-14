# Pages uniques

- [Introduction](#introduction)
- [Déclarer une page unique](#declarer-une-page-unique)
- [Dans l’admin](#dans-ladmin)
    - [Création au premier enregistrement](#creation-au-premier-enregistrement)
    - [Actions refusées](#actions-refusees)
    - [Tableau de bord](#tableau-de-bord)
- [Sur le site](#sur-le-site)
- [Pages uniques ou réglages ?](#pages-uniques-ou-reglages)

## Introduction

La page d’accueil, la page « À propos » ou les mentions légales sont des contenus qui n’existent qu’une fois. Une page unique (un *singleton*) est un module sans liste : le menu de l’admin ouvre directement son formulaire.

Elle garde tout ce qu’a un contenu : blocs, brouillons, versions, aperçu, traductions, publication programmée.

## Déclarer une page unique

Un module avec `$isSingleton` :

```php
namespace App\AdminPhp\Modules;

use AdminPhp\Fields\Blocks;
use AdminPhp\Fields\Browser;
use AdminPhp\Fields\Text;
use AdminPhp\Modules\Module;
use App\Models\HomePage;

class HomePageModule extends Module
{
    protected string $model = HomePage::class;

    protected string $title = 'Page d’accueil';

    protected string $description = 'Le titre de l’accueil et l’article mis en avant.';

    protected string $icon = 'house';

    protected ?string $previewView = 'home';

    protected bool $isSingleton = true;

    public function form(): array
    {
        return [
            Text::make('title')->label('Titre')->translatable()->required(),
            Text::make('lead')->label('Chapeau')->multiline()->translatable(),
            Browser::make('featured')->label('Article mis en avant')->modules([ArticleModule::class])->max(1),
            Blocks::make('content')->allow([TextBlock::class, ImageBlock::class]),
        ];
    }
}
```

Le modèle et la migration sont ceux d’un module ordinaire, sans adresse ni position :

```php
class HomePage extends Model
{
    use HasBlocks, HasPublication, HasRelated, HasRevisions, HasTranslations, HasUlids;

    public array $translatable = ['title', 'lead'];
}
```

Déclarez le module dans `routes/adminphp.php`, comme les autres.

## Dans l’admin

Le lien du menu et la carte du tableau de bord ouvrent le formulaire. Une adresse vers la liste du module (`/admin/home-page`) y mène aussi. Le fil d’Ariane montre seulement le titre du module, et le menu des actions (dupliquer, mettre à la corbeille) n’est pas proposé.

### Création au premier enregistrement

Tant que la page n’a jamais été enregistrée, le formulaire est celui d’une création. Le premier enregistrement crée le contenu ; ensuite, le menu ouvre ce contenu.

### Actions refusées

L’API refuse ce qui n’a pas de sens pour un contenu unique :

| Action | Réponse |
| --- | --- |
| Créer un deuxième contenu | `409`, « Ce contenu existe déjà » |
| Dupliquer | `404` |
| Mettre à la corbeille, supprimer | `404` (une page unique n’a pas de corbeille) |
| Actions groupées | `404` |

### Tableau de bord

La carte d’une page unique ne montre pas de compte, mais son état : « En ligne », « Hors ligne », « Modifications à publier », ou « Pas encore créé ».

## Sur le site

Lisez la page avec `first()`. Comme elle peut ne pas encore exister, ou ne pas être publiée, prévoyez des valeurs par défaut :

```php
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $homePage = HomePage::query()->published()->first();

        return view('home', [
            'homePage' => $homePage,
            'featured' => $homePage?->related('featured')->first(),
        ]);
    }
}
```

```blade
<h1>{{ $homePage?->title ?? 'Bienvenue' }}</h1>

{{ $homePage?->renderBlocks() }}
```

Depuis un module, `singletonItem()` rend le contenu, publié ou non, ou `null` :

```php
$homePage = (new HomePageModule)->singletonItem();
```

## Pages uniques ou réglages ?

Les [réglages](/docs/reglages) sont des valeurs globales (nom du site, logo, réseaux sociaux), enregistrées tout de suite, sans brouillon, sans historique ni aperçu, et réservées aux administrateurs.

Une page unique est un contenu éditorial : les éditeurs la rédigent, la prévisualisent et la publient comme un article. Choisissez-la dès que le contenu se lit comme une page.
