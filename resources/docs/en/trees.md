# Order and Trees

- [Introduction](#introduction)
- [Manual Order](#manual-order)
    - [Preparing the Model](#preparing-the-model)
    - [Ordering in the Admin](#ordering-in-the-admin)
    - [Reading in Order](#reading-in-order)
- [Trees](#trees)
    - [Preparing the Model](#preparing-the-model-1)
    - [Depth](#depth)
    - [Nesting in the Admin](#nesting-in-the-admin)
    - [Trash and Restoration](#trash-and-restoration)
- [Displaying a Menu](#displaying-a-menu)

## Introduction

Some content is not sorted by date: menu links, team members, the pages of a site. Editors order them by hand, with drag and drop, and can nest them under one another.

## Manual Order

### Preparing the Model

The model uses the `HasPosition` trait, and its table has the `position` column, added by the `position()` macro:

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

Or with the generator:

```bash
php artisan adminphp:make:module TeamMember --sortable
```

A new item is placed last among its siblings.

### Ordering in the Admin

The listing of a sortable module shows its items in their order, with a "Drag to move" handle. The new order is saved as soon as the item is dropped ("Order saved").

### Reading in Order

The `ordered()` scope sorts by position:

```php
$members = TeamMember::query()->ordered()->get();
```

## Trees

### Preparing the Model

To nest items, the model also uses `HasNesting`, and its table has the `parent_id` column of the `nesting()` macro (a foreign key to the same table, set to `null` if the parent is deleted):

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

`HasNesting` provides:

| Member | Returns |
| --- | --- |
| `parent()` | The relationship to the parent |
| `children()` | The relationship to the children, in their order |
| `roots()` | A scope: the first-level items |

### Depth

The depth is set on the module, in levels below the first: `1` allows one level of children.

```php
class MenuLinkModule extends Module
{
    protected string $model = MenuLink::class;

    protected int $nestingDepth = 1;
}
```

> [!WARNING]
> A module with `$nestingDepth` whose model does not use `HasPosition` and `HasNesting` throws an exception.

### Nesting in the Admin

The listing shows the tree. An item is placed under the one that precedes it with "Under ...", and leaves it with "Out of ..."; it can also be dragged. The server refuses an order in which a child precedes its parent, or which exceeds the allowed depth.

### Trash and Restoration

With `SoftDeletes`, an item goes to the trash with its descendants, and comes back with those that went with it. An item restored without its parent (still in the trash, or deleted) moves up to the first level: it is never attached to a missing item.

## Displaying a Menu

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

Share the menu with all the views of your layout using a view composer:

```php
use Illuminate\Support\Facades\View;

View::composer('components.layouts.site', function ($view): void {
    $view->with('menuLinks', MenuLink::query()->roots()->ordered()->with('children')->get());
});
```
