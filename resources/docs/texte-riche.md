# Texte riche

- [Introduction](#introduction)
- [Le champ RichText](#le-champ-richtext)
    - [Barre d’outils](#barre-doutils)
    - [Colonne et cast](#colonne-et-cast)
- [Afficher un texte riche](#afficher-un-texte-riche)
    - [Le composant rich-text](#le-composant-rich-text)
    - [Dans un bloc](#dans-un-bloc)
    - [Depuis le code](#depuis-le-code)
- [Le HTML produit](#le-html-produit)
- [Sécurité](#securite)
- [Mise en forme](#mise-en-forme)

## Introduction

Un texte riche est un texte mis en forme par l’éditeur : titres, gras, listes, citations, liens. AdminPHP l’enregistre en JSON, le document de l’éditeur (Tiptap), et non en HTML. Le site le transforme en HTML au moment de l’afficher, avec un rendu qui échappe chaque texte et ne garde que ce que l’éditeur sait produire.

## Le champ RichText

```php
use AdminPhp\Fields\RichText;

RichText::make('body')->label('Texte')->translatable(),
```

### Barre d’outils

Par défaut, la barre offre tous les outils. `toolbar()` la réduit, par exemple pour une introduction courte :

```php
RichText::make('intro')->toolbar(['bold', 'italic', 'link']),
```

Les outils : `history`, `heading`, `bold`, `italic`, `underline`, `strike`, `code`, `bulletList`, `orderedList`, `blockquote`, `link` et `horizontalRule`. Un nom inconnu lève une exception.

### Colonne et cast

Sur un module, la colonne est un `json`. Castez-la en `array`, ou listez-la dans `$translatable` si le champ est traduit :

```php
$table->json('body')->nullable();
```

```php
protected function casts(): array
{
    return ['body' => 'array'];
}
```

## Afficher un texte riche

### Le composant rich-text

`<x-adminphp::rich-text>` prend le document enregistré, déjà dans la bonne langue, et rend son HTML dans une `div` qui reçoit vos attributs. Il n’affiche rien pour un texte vide.

```blade
<x-adminphp::rich-text :content="$article->body" class="prose" />
```

### Dans un bloc

Un bloc donne le HTML d’un de ses textes riches, traduit, avec `richText()` :

```blade
{{-- resources/views/blocks/text.blade.php --}}
<div class="prose">{{ $block->richText('body') }}</div>
```

Ou, pour passer par le composant :

```blade
<x-adminphp::rich-text :content="$block->translated('body')" class="prose" />
```

### Depuis le code

Le rendu est fait par `AdminPhp\RichTextRenderer`, qui rend un `HtmlString` :

```php
use AdminPhp\RichTextRenderer;

$html = app(RichTextRenderer::class)->render($article->body);
```

Utile pour un flux RSS, un e-mail ou un extrait.

## Le HTML produit

| Dans l’éditeur | HTML |
| --- | --- |
| Paragraphe | `<p>` |
| Titres | `<h2>`, `<h3>` (les niveaux sont ramenés entre 2 et 3) |
| Listes | `<ul>`, `<ol>`, `<li>` |
| Citation | `<blockquote>` |
| Séparateur | `<hr>` |
| Retour à la ligne | `<br>` |
| Gras, italique, souligné, barré | `<strong>`, `<em>`, `<u>`, `<s>` |
| Code | `<code>` |
| Lien | `<a href="…">`, avec `rel="noopener"` vers un autre site |

Les titres commencent au niveau 2 : le niveau 1 reste celui de la page.

## Sécurité

- Chaque texte est échappé : un éditeur ne peut pas injecter de HTML.
- Seuls les liens `http`, `https`, `mailto:`, `tel:`, relatifs (`/…`) ou d’ancre (`#…`) sont rendus. Un lien `javascript:` ou `data:` ne garde que son texte.
- Un élément inconnu garde son contenu, une mise en forme inconnue est ignorée.

## Mise en forme

Le HTML produit n’a pas de classe : stylez-le depuis son conteneur. Avec le plugin Typography de Tailwind, la classe `prose` suffit. Sans lui, ciblez les éléments :

```blade
<x-adminphp::rich-text
    :content="$article->body"
    class="space-y-4 [&_a]:underline [&_h2]:text-2xl [&_h2]:font-semibold [&_ul]:list-disc [&_ul]:pl-6"
/>
```
