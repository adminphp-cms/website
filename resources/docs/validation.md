# Validation

- [Introduction](#introduction)
- [Ce que chaque champ vérifie](#ce-que-chaque-champ-verifie)
- [Champs obligatoires](#champs-obligatoires)
- [Ajouter des règles](#ajouter-des-regles)
    - [Règles selon le contenu édité](#regles-selon-le-contenu-edite)
    - [Messages personnalisés](#messages-personnalises)
- [Vérifier plusieurs champs ensemble](#verifier-plusieurs-champs-ensemble)
- [Brouillons et enregistrements partiels](#brouillons-et-enregistrements-partiels)
- [Champs cachés](#champs-caches)
- [Affichage des erreurs](#affichage-des-erreurs)

## Introduction

Chaque enregistrement passe par le validateur de Laravel. Les règles viennent des champs eux-mêmes : vous n’écrivez une règle que pour ce qu’un champ ne sait pas déjà vérifier. Si une valeur est refusée, rien n’est enregistré, et l’erreur s’affiche sous le champ concerné.

La même validation s’applique aux modules, aux blocs, aux lignes de répéteur et aux réglages.

## Ce que chaque champ vérifie

| Champ | Règles appliquées |
| --- | --- |
| `Text` | Un texte de `maxLength()` caractères au plus (255 par défaut) |
| `Text::email()` | Une adresse e-mail |
| `Text::url()` | Une adresse `http` ou `https` |
| `Text::number()` | Un nombre, entier si le pas est entier, entre `min` et `max` |
| `Select` | Une des valeurs des options (chacune pour un choix multiple) |
| `Toggle` | Un booléen ; activé avec `accepted()` |
| `Date` | Une date `Y-m-d`, ou une date et heure avec `withTime()` |
| `Image` | Une image existante de la médiathèque |
| `Files` | Des fichiers existants de la médiathèque, sans doublon, `max()` au plus |
| `Browser` | Des contenus existants des modules permis, `max()` au plus |
| `Repeater` | Entre `min()` et `max()` lignes, chaque ligne selon ses champs |
| `Blocks` | Des blocs permis par `allow()`, chacun selon ses champs |

## Champs obligatoires

`required()` refuse une valeur vide :

```php
Text::make('title')->required(),
Image::make('cover')->required(),
Browser::make('page')->modules([PageModule::class])->required(),
```

Un champ traduit n’est obligatoire que dans la langue par défaut des contenus, la première de `adminphp.locales`. Les autres langues peuvent rester vides en attendant leur traduction ; l’admin signale celles qui manquent.

## Ajouter des règles

`rules()` ajoute des règles Laravel à celles du champ. Elles s’appliquent à la valeur, et pour un champ traduit à la valeur de chaque langue :

```php
Text::make('reference')->rules(['alpha_dash', 'min:3']),
Text::make('vat_number')->rules(['regex:/^CHE-\d{3}\.\d{3}\.\d{3}$/']),
```

Toutes les règles de Laravel sont permises, objets de règle compris.

### Règles selon le contenu édité

Quand une règle dépend du contenu édité, donnez une fonction : elle reçoit le modèle, ou `null` à la création. C’est le cas d’une valeur unique, qui doit ignorer le contenu lui-même :

```php
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

Text::make('reference')
    ->required()
    ->rules(fn (?Model $item): array => [
        Rule::unique('projects', 'reference')->ignore($item),
    ]),
```

### Messages personnalisés

`messages()` donne un message par nom de règle. Il vaut pour la valeur du champ, pour chaque langue d’un champ traduit, et pour chaque élément d’une liste :

```php
Text::make('reference')
    ->rules(fn (?Model $item) => [Rule::unique('projects', 'reference')->ignore($item)])
    ->messages(['unique' => 'Un autre projet porte cette référence.']),
```

Sans message personnalisé, l’erreur est celle de Laravel, dans la langue de l’application, avec le libellé du champ. Pour un champ traduit, le libellé porte la langue : « Titre (EN) ».

## Vérifier plusieurs champs ensemble

Une vérification qui porte sur plusieurs champs va dans la méthode `validateTogether()` du module. Elle reçoit les valeurs envoyées et le contenu édité (`null` à la création), et rend les erreurs par nom de champ : chacune s’affiche sous son champ.

```php
use Illuminate\Database\Eloquent\Model;

class EventModule extends Module
{
    public function validateTogether(array $values, ?Model $item): array
    {
        if (isset($values['starts_on'], $values['ends_on']) && $values['ends_on'] < $values['starts_on']) {
            return ['ends_on' => 'La fin doit suivre le début.'];
        }

        return [];
    }
}
```

Elle ne s’exécute qu’une fois chaque champ valide seul : vous n’avez pas à revérifier le format des valeurs.

## Brouillons et enregistrements partiels

L’admin enregistre au fil de l’édition, et un enregistrement peut n’envoyer que les champs modifiés. Seuls ces champs sont alors validés, et `validateTogether()` ne reçoit qu’eux.

> [!WARNING]
> Dans `validateTogether()`, vérifiez qu’une valeur est présente avant de la comparer : `isset($values['ends_on'])`. Pour une comparaison complète, lisez la valeur manquante sur `$item`.

La publication, elle, valide le contenu entier.

## Champs cachés

Un champ caché par une [condition](/docs/champs-conditionnels) n’est pas validé : son `required()` ne s’applique que tant qu’il est affiché, et sa valeur enregistrée est gardée telle quelle.

## Affichage des erreurs

L’API de l’admin répond `422` avec les erreurs par chemin de valeur (`title.fr`, `faq.2.question`, `content.0.content.quote`…). L’admin affiche chaque erreur sous son champ, dans le bloc ou la ligne concernés.
