# Ordre et arborescences

- [Introduction](#introduction)
- [Ordre manuel](#ordre-manuel)
    - [Préparer le modèle](#preparer-le-modele)
    - [Ordonner dans l’admin](#ordonner-dans-ladmin)
    - [Lire dans l’ordre](#lire-dans-lordre)
- [Arborescences](#arborescences)
    - [Préparer le modèle](#preparer-le-modele-1)
    - [Profondeur](#profondeur)
    - [Imbriquer dans l’admin](#imbriquer-dans-ladmin)
    - [Corbeille et restauration](#corbeille-et-restauration)
- [Afficher un menu](#afficher-un-menu)

## Introduction

Certains contenus ne se trient pas par date : les liens d’un menu, les membres d’une équipe, les pages d’un site. Les éditeurs les ordonnent à la main, par glisser-déposer, et peuvent les imbriquer les uns sous les autres.

## Ordre manuel

### Préparer le modèle

Le modèle utilise le trait `HasPosition`, et sa table la colonne `position`, ajoutée par la macro `position()` :

```php
use AdminPhp\Concerns\HasPosition;

class TeamMember extends Model
{
    use HasPosition;
}
```

```php
Schema::create('team_members', function (Blueprint $table) {
    $table->ulid('id')->primary();
    $table->string('name');
    $table->position();
    $table->timestamps();
});
```

Ou avec le générateur :

```bash
php artisan adminphp:make:module TeamMember --sortable
```

Un nouveau contenu se place en dernier parmi ses voisins.

### Ordonner dans l’admin

La liste d’un module triable montre ses contenus dans leur ordre, avec une poignée « Glisser pour déplacer ». Le nouvel ordre est enregistré dès que l’élément est déposé (« Ordre enregistré »).

### Lire dans l’ordre

Le scope `ordered()` trie par position :

```php
$members = TeamMember::query()->ordered()->get();
```

## Arborescences

### Préparer le modèle

Pour imbriquer des contenus, le modèle utilise aussi `HasNesting`, et sa table la colonne `parent_id` de la macro `nesting()` (une clé étrangère vers la même table, mise à `null` si le parent est supprimé) :

```php
use AdminPhp\Concerns\HasNesting;
use AdminPhp\Concerns\HasPosition;

class MenuLink extends Model
{
    use HasNesting, HasPosition;
}
```

```php
Schema::create('menu_links', function (Blueprint $table) {
    $table->ulid('id')->primary();
    $table->json('title');
    $table->nesting();
    $table->position();
    $table->timestamps();
});
```

```bash
php artisan adminphp:make:module MenuLink --nested
```

`HasNesting` donne :

| Membre | Rend |
| --- | --- |
| `parent()` | La relation vers le parent |
| `children()` | La relation vers les enfants, dans leur ordre |
| `roots()` | Un scope : les contenus du premier niveau |

### Profondeur

La profondeur se règle sur le module, en niveaux sous le premier : `1` permet un niveau d’enfants.

```php
class MenuLinkModule extends Module
{
    protected string $model = MenuLink::class;

    protected int $nestingDepth = 1;
}
```

> [!WARNING]
> Un module avec `$nestingDepth` dont le modèle n’utilise pas `HasPosition` et `HasNesting` lève une exception.

### Imbriquer dans l’admin

La liste montre l’arbre. Un contenu se place sous celui qui le précède avec « Sous « … » », et en ressort avec « Sortir de « … » » ; il peut aussi être glissé. Le serveur refuse un ordre où un enfant précède son parent, ou qui dépasse la profondeur permise.

### Corbeille et restauration

Avec `SoftDeletes`, un contenu part à la corbeille avec ses descendants, et revient avec ceux qui y sont partis avec lui. Un contenu restauré sans son parent (toujours à la corbeille, ou supprimé) remonte au premier niveau : il n’est jamais rattaché à un contenu absent.

## Afficher un menu

```php
$links = MenuLink::query()
    ->roots()
    ->ordered()
    ->with('children')
    ->get();
```

```blade
<nav>
    <ul>
        @foreach ($links as $link)
            <li>
                <a href="{{ $link->url }}">{{ $link->title }}</a>

                @if ($link->children->isNotEmpty())
                    <ul>
                        @foreach ($link->children as $child)
                            <li><a href="{{ $child->url }}">{{ $child->title }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
```

Partagez le menu avec toutes les vues de votre mise en page grâce à un view composer :

```php
use Illuminate\Support\Facades\View;

View::composer('components.layouts.site', function ($view): void {
    $view->with('menuLinks', MenuLink::query()->roots()->ordered()->with('children')->get());
});
```
