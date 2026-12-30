# Formulaires

- [Introduction](#introduction)
- [Déclarer le formulaire](#declarer-le-formulaire)
    - [Nom et libellé](#nom-et-libelle)
    - [Ordre des champs](#ordre-des-champs)
- [Mise en page](#mise-en-page)
    - [Colonne du contenu](#colonne-du-contenu)
    - [Titre et chapeau](#titre-et-chapeau)
    - [Autres informations](#autres-informations)
    - [Colonne de côté](#colonne-de-cote)
    - [Réglages des blocs](#reglages-des-blocs)
- [Aider la saisie](#aider-la-saisie)
    - [Note](#note)
    - [Exemple de saisie](#exemple-de-saisie)
    - [Valeur par défaut](#valeur-par-defaut)
    - [Langues de saisie](#langues-de-saisie)
- [Enregistrer](#enregistrer)
    - [Quand les modifications sont enregistrées](#quand-les-modifications-sont-enregistrees)
    - [Comment les valeurs sont écrites](#comment-les-valeurs-sont-ecrites)
    - [Contenus publiés et brouillons](#contenus-publies-et-brouillons)
- [Lecture seule](#lecture-seule)

## Introduction

Le formulaire d’un module est la page où les éditeurs écrivent un contenu. Vous le décrivez dans la méthode `form()` du module, comme une liste de champs : AdminPHP en tire la page de l’admin, la validation et l’enregistrement dans votre modèle.

Les mêmes champs servent aux [blocs](/docs/blocks), aux lignes d’un [répéteur](/docs/fields#repeteur) et aux [réglages](/docs/settings). Cette page décrit le formulaire d’un module : sa mise en page, l’aide à la saisie, et ce qui se passe à l’enregistrement. Chaque type de champ est décrit dans [Champs](/docs/fields).

## Déclarer le formulaire

`form()` rend un tableau de champs, chacun créé avec `make()` et le nom de l’attribut du modèle qu’il remplit :

```php
use AdminPhp\Fields\Blocks;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Slug;
use AdminPhp\Fields\Text;
use App\AdminPhp\Blocks\ImageBlock;
use App\AdminPhp\Blocks\TextBlock;

public function form(): array
{
    return [
        Text::make('title')->label('Titre')->translatable()->required(),
        Text::make('lead')->label('Chapeau')->translatable()->multiline(),
        Blocks::make('content')->label('Contenu')->allow([TextBlock::class, ImageBlock::class]),
        Slug::make('slug')->label('Adresse')->from('title')->prefix('/projets/'),
        Select::make('category')->label('Catégorie')->options([
            'housing' => 'Logement',
            'public' => 'Équipement public',
        ])->inSidebar(),
        Image::make('cover')->label('Couverture')->inSidebar(),
    ];
}
```

### Nom et libellé

Le nom donné à `make()` est celui de l’attribut du modèle, donc de la colonne de la table (sauf pour `Blocks` et `Browser`, enregistrés à part). Il identifie aussi le champ dans les erreurs de validation et les conditions d’affichage.

`label()` donne le nom affiché aux éditeurs. Sans libellé, AdminPHP le tire du nom du champ (`event_on` devient « Event On ») : donnez-en un pour un admin en français.

```php
Text::make('event_on')->label('Date de l’événement'),
```

### Ordre des champs

Les champs s’affichent dans l’ordre du tableau. Ceux marqués `inSidebar()` vont dans la [colonne de côté](#colonne-de-cote), dans leur ordre eux aussi. Deux champs ne peuvent pas porter le même nom : le second remplacerait le premier.

## Mise en page

Le formulaire a deux colonnes : le contenu, au centre, présenté comme la page qu’il deviendra, et une colonne de côté pour la publication et les réglages du contenu. Sur un écran étroit, la colonne de côté passe sous le contenu.

### Colonne du contenu

Par défaut, un champ s’affiche dans la colonne du contenu, avec son libellé au-dessus, sa [note](#note) en dessous, et l’erreur de validation en rouge. Un astérisque suit le libellé d’un champ obligatoire, et la langue en cours celui d’un champ traduit.

### Titre et chapeau

Les deux premiers champs de la colonne du contenu prennent la forme de la page qu’ils font, quand ce sont des champs `Text` :

- le premier s’affiche comme un titre, en grands caractères, sur autant de lignes que nécessaire ;
- le deuxième s’affiche comme un chapeau, sous le titre.

Ces deux champs n’ont pas de libellé au-dessus : leur libellé, ou leur [exemple de saisie](#exemple-de-saisie), s’affiche dans le champ tant qu’il est vide.

```php
return [
    Text::make('title')->label('Titre du projet')->required(),       // Affiché comme un titre
    Text::make('lead')->label('En quelques mots')->multiline(),      // Affiché comme un chapeau
    Blocks::make('content')->label('Contenu')->allow([TextBlock::class]),
];
```

Un champ d’un autre type en première ou en deuxième position (un `Select`, une `Image`…) garde son affichage habituel.

### Autres informations

Les champs déclarés après le dernier champ `Blocks` ne font pas partie de la page qu’on écrit : une date, des documents, une liste de questions. Ils vont dans une carte à part, « Autres informations », sous la page. Les champs courts s’y rangent deux par deux.

### Colonne de côté

`inSidebar()` place un champ dans la colonne de côté, sous le panneau de publication. Elle convient aux réglages plutôt qu’au contenu : une catégorie, une image de couverture, une mise en avant.

```php
Select::make('category')->label('Catégorie')->options(ProjectCategory::class)->inSidebar(),
Toggle::make('is_featured')->label('À la une')->inSidebar(),
Image::make('cover')->label('Couverture')->inSidebar(),
```

Un champ `Slug` s’y place de lui-même. Pour le garder dans la colonne du contenu, passez `false` :

```php
Slug::make('slug')->from('title')->inSidebar(false),
```

La colonne de côté s’affiche quand elle a quelque chose à montrer : la publication d’un contenu publiable déjà enregistré, des champs placés là, ou les réglages d’un bloc. La page des réglages du site n’a qu’une colonne : `inSidebar()` y est sans effet.

### Réglages des blocs

Dans un bloc, un champ marqué `inSidebar()` s’affiche dans la colonne de côté tant que le bloc est sélectionné. Le texte alternatif d’une image y trouve sa place, sans encombrer le contenu :

```php
use AdminPhp\Blocks\Block;
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Text;

class ImageBlock extends Block
{
    public function form(): array
    {
        return [
            Image::make('image')->label('Image')->required(),
            Text::make('alt')->label('Texte alternatif')->translatable()->inSidebar(),
            Text::make('caption')->label('Légende')->translatable(),
        ];
    }
}
```

## Aider la saisie

### Note

`note()` affiche une aide sous le champ : à quoi sert la valeur, ou le format attendu.

```php
Text::make('reference')->label('Référence')->note('Le numéro du dossier, par exemple « 2026-014 ».'),
```

### Exemple de saisie

`placeholder()` affiche un exemple dans le champ tant qu’il est vide. Sans exemple, un champ texte affiche son libellé.

```php
Text::make('website')->label('Site de l’entreprise')->url()->placeholder('https://…'),
```

### Valeur par défaut

`default()` donne la valeur d’un champ dans un nouveau contenu. Elle vaut pour un nouveau contenu d’un module, un nouveau bloc, une nouvelle ligne de répéteur, et un réglage jamais enregistré :

```php
Text::make('rooms')->label('Pièces')->number(min: 1, step: 1)->default(1),
Toggle::make('show_map')->label('Afficher le plan')->default(true),
Select::make('category')->options(ProjectCategory::class)->default('housing'),
```

Pour un champ traduit, une chaîne est la valeur de la langue par défaut. Un tableau donne une valeur par langue :

```php
Text::make('cta')->translatable()->default('Nous contacter'),
Text::make('cta')->translatable()->default(['fr' => 'Nous contacter', 'en' => 'Contact us']),
```

> [!NOTE]
> Dans un module, la valeur par défaut remplit le formulaire d’un nouveau contenu, elle n’est pas une valeur de repli : un contenu existant dont le champ est vide reste vide. Pour une valeur par défaut en base, donnez-la aussi à la colonne dans la migration.

### Langues de saisie

Quand le site a plusieurs langues (`locales` dans `config/adminphp.php`), l’en-tête du formulaire propose de choisir la « Langue de saisie ». Les champs traduits montrent alors la valeur de cette langue ; les autres ne changent pas.

Un point signale une langue dont la traduction est incomplète, et un champ traduit dans la langue par défaut mais pas dans la langue choisie affiche « Pas encore traduit ». Voir [Traductions](/docs/translations).

## Enregistrer

### Quand les modifications sont enregistrées

Une fois un contenu enregistré une première fois, ses modifications s’enregistrent toutes seules peu après que l’éditeur s’arrête d’écrire, tant que le site ne change pas : le contenu est hors ligne, ou son modèle utilise `HasRevisions`. Le bouton « Enregistrer » disparaît alors de l’en-tête. Il reste pour :

- un nouveau contenu, jusqu’à son premier enregistrement ;
- un contenu publié sans `HasRevisions`, dont les modifications vont directement sur le site ;
- un module sans publication, et une page unique.

⌘S (Mac) ou Ctrl+S enregistre à tout moment. Quand un champ est refusé, l’enregistrement s’arrête jusqu’à sa correction, et le bouton revient. L’en-tête indique où en est le contenu :

| Indication | Signification |
| --- | --- |
| « Pas encore enregistré » | Un nouveau contenu, jamais enregistré |
| « Modifications non enregistrées » | Le formulaire a changé depuis le dernier enregistrement |
| « Enregistrement… » | Les modifications sont en cours d’enregistrement |
| « Non enregistré : un champ est à corriger » | Un champ a été refusé |
| « Enregistré, non publié » | Des modifications enregistrées attendent dans le brouillon d’un contenu publié |
| « Enregistré » | Tout est enregistré |

Quitter la page avec des modifications non enregistrées, en suivant un lien de l’admin ou en fermant l’onglet, demande une confirmation.

### Comment les valeurs sont écrites

À l’enregistrement, AdminPHP valide les valeurs reçues (voir [Validation](/docs/validation)), puis les écrit dans le modèle, dans une transaction :

| Étape | Méthode du champ | Ce qui se passe |
| --- | --- | --- |
| 1 | `dehydrate()` | La valeur est mise en forme : un texte est rogné, un texte vide devient `null`, un nombre devient un `int` ou un `float`, un interrupteur un booléen |
| 2 | `fillModel()` | La valeur est écrite dans l’attribut du modèle ; un champ traduit remplace toutes ses traductions |
| 3 | `beforeModelSave()` | Chaque champ complète le modèle, même s’il n’a pas été envoyé : un `Slug` vide est tiré de son champ source |
| 4 | | Le modèle est enregistré |
| 5 | `afterModelSaved()` | Ce qui vit hors des colonnes du modèle est enregistré : les blocs d’un champ `Blocks`, les liens d’un champ `Browser` |

Seuls les champs du formulaire sont écrits : une valeur envoyée pour un attribut qui n’est pas un champ est ignorée. Pour un contenu existant, les champs absents de la requête ne sont pas touchés. Un [champ caché](/docs/conditional-fields) garde la valeur qu’il avait.

Les traductions vides ne sont pas gardées : `['fr' => 'Maison Delorme', 'en' => '']` enregistre seulement la valeur française.

### Contenus publiés et brouillons

Pour un contenu hors ligne, ou un module sans publication, « Enregistrer » écrit les valeurs dans le modèle : personne ne voit encore le contenu.

Pour un contenu publié d’un module dont le modèle utilise `HasRevisions`, « Enregistrer » ne change pas le site. Les modifications sont gardées dans le brouillon du contenu, que chaque enregistrement complète, jusqu’à « Publier les modifications ». La publication valide alors le formulaire entier, version en ligne et brouillon réunis. Sans `HasRevisions`, enregistrer un contenu publié change le site tout de suite.

Voir [Brouillons et versions](/docs/drafts-and-revisions).

## Lecture seule

Un seul éditeur modifie un contenu à la fois. Tant qu’une autre personne l’édite, le formulaire s’ouvre en lecture seule : les champs sont grisés et inactifs, les boutons « Enregistrer », « Publier » et « Mettre à la corbeille » sont désactivés, et un bandeau indique qui modifie le contenu et depuis quand.

Le bouton « Prendre la main » donne le contenu à l’éditeur qui le demande. L’autre personne passe alors en lecture seule : ses modifications non enregistrées ne peuvent plus l’être, et « Recharger » lui montre la dernière version.

Le serveur applique la même règle : enregistrer, publier, dépublier, abandonner le brouillon, restaurer une version ou mettre à la corbeille un contenu qu’une autre personne édite est refusé. Voir [Verrous d’édition](/docs/locks).
