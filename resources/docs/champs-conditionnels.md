# Champs conditionnels

- [Introduction](#introduction)
- [Selon une valeur](#selon-une-valeur)
    - [Plusieurs valeurs](#plusieurs-valeurs)
    - [Choix multiple](#choix-multiple)
- [Selon un interrupteur](#selon-un-interrupteur)
- [Selon qu’un champ est rempli ou vide](#selon-quun-champ-est-rempli-ou-vide)
- [Dans les blocs, les répéteurs et les réglages](#dans-les-blocs-les-repeteurs-et-les-reglages)
- [Validation et valeurs gardées](#validation-et-valeurs-gardees)
- [Sur le site](#sur-le-site)

## Introduction

Un champ peut ne s’afficher que selon la valeur d’un autre champ. Le formulaire reste court, l’éditeur ne voit que ce qui compte, et un champ obligatoire ne l’est que lorsqu’il a un sens.

Trois méthodes, disponibles sur tous les champs :

| Méthode | Le champ s’affiche quand l’autre champ… |
| --- | --- |
| `visibleWhen(string $field, mixed $values)` | vaut l’une des valeurs données |
| `visibleWhenFilled(string $field)` | est rempli |
| `visibleWhenEmpty(string $field)` | est vide |

Le champ dont il dépend est cherché dans le même formulaire, le même bloc ou la même ligne de répéteur. La condition est vérifiée dans l’admin, à chaque frappe, et sur le serveur.

## Selon une valeur

Un lien de menu mène soit à une page du site, soit à une adresse : seul le champ utile s’affiche.

```php
use AdminPhp\Fields\Browser;
use AdminPhp\Fields\Select;
use AdminPhp\Fields\Text;

Select::make('kind')->label('Le lien mène à')->options([
    'internal' => 'Une page du site',
    'external' => 'Une adresse',
])->default('internal')->required(),

Browser::make('page')->modules([PageModule::class])->max(1)->required()
    ->visibleWhen('kind', 'internal'),

Text::make('url')->url()->required()
    ->visibleWhen('kind', 'external'),
```

Les valeurs sont comparées comme du texte : `'2'` correspond à `2`, et `true` à `'1'`.

### Plusieurs valeurs

Donnez une liste pour afficher le champ avec l’une ou l’autre :

```php
Date::make('event_on')->visibleWhen('category', ['event', 'workshop']),
```

### Choix multiple

Quand le champ dont il dépend est un `Select` à choix multiple, il suffit que l’une des valeurs choisies corresponde :

```php
Select::make('services')->options([...])->multiple(),
Text::make('catering_notes')->visibleWhen('services', 'catering'),
```

## Selon un interrupteur

```php
use AdminPhp\Fields\Date;
use AdminPhp\Fields\Toggle;

Toggle::make('is_event')->label('Événement'),
Date::make('event_on')->label('Date')->required()->visibleWhen('is_event', true),
Text::make('summary')->visibleWhen('is_event', false),
```

Un interrupteur jamais touché compte comme désactivé : `visibleWhen('is_event', false)` affiche le champ dès la création.

## Selon qu’un champ est rempli ou vide

```php
Text::make('website')->url(),
Text::make('website_label')->label('Texte du lien')->required()->visibleWhenFilled('website'),
Text::make('website_missing_reason')->visibleWhenEmpty('website'),
```

Une valeur compte comme remplie dès qu’elle contient autre chose que des espaces ou `false` : un texte, un élément d’une liste, ou le texte d’une seule langue pour un champ traduit.

## Dans les blocs, les répéteurs et les réglages

Les conditions marchent partout où il y a des champs. Dans un bloc, elles portent sur les champs du même bloc ; dans un répéteur, sur les champs de la même ligne :

```php
Repeater::make('hours')->fields([
    Text::make('day')->required(),
    Toggle::make('is_closed')->label('Fermé'),
    Text::make('opening')->label('Horaires')->required()->visibleWhen('is_closed', false),
]),
```

Ici, chaque jour fermé n’a pas besoin d’horaires, et les autres en exigent.

## Validation et valeurs gardées

Un champ caché n’est pas validé : son `required()` et ses `rules()` ne s’appliquent que tant qu’il est affiché.

Sa valeur enregistrée est gardée telle quelle, sans être effacée ni remplacée : si l’éditeur revient au choix précédent, le champ réapparaît avec sa valeur.

Lors d’un enregistrement partiel qui n’envoie pas le champ dont dépend la condition, sa valeur est lue sur le contenu enregistré (ou dans les réglages enregistrés).

## Sur le site

Comme la valeur d’un champ caché est gardée, lisez toujours le champ dont il dépend avant de l’utiliser :

```php
public function href(): ?string
{
    return $this->kind === 'external'
        ? $this->url
        : $this->related('page')->first()?->url();
}
```
