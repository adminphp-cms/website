# Images responsives

- [Introduction](#introduction)
- [Les copies d’une image](#les-copies-dune-image)
    - [Les tailles](#les-tailles)
    - [Le format et la qualité](#le-format-et-la-qualite)
    - [Le moteur de traitement](#le-moteur-de-traitement)
    - [La file d’attente](#la-file-dattente)
- [Refaire les copies](#refaire-les-copies)
- [Afficher une image](#afficher-une-image)
    - [Le composant image](#le-composant-image)
    - [Les attributs du composant](#les-attributs-du-composant)
    - [Votre propre balisage](#votre-propre-balisage)
- [Les GIF et les images sans copies](#les-gif-et-les-images-sans-copies)
- [Les textes alternatifs](#les-textes-alternatifs)

## Introduction

Une photo envoyée par un éditeur pèse souvent plusieurs mégaoctets, pour quelques centaines de pixels à l’écran d’un téléphone. Pour chaque image de la médiathèque, AdminPHP prépare donc des copies plus petites, en WebP. Le composant `<x-adminphp::image>` les propose au navigateur avec `srcset`, et le navigateur télécharge la plus petite qui remplit la place de l’image.

Les copies se préparent seules, après l’envoi de l’image. Vous choisissez leurs largeurs, leur format et leur qualité dans `config/adminphp.php`.

## Les copies d’une image

Les réglages des copies se trouvent sous la clé `media` de `config/adminphp.php` :

```php
'media' => [
    'sizes' => [
        'sm' => 480,
        'md' => 960,
        'lg' => 1600,
        'xl' => 2400,
    ],

    'variant_format' => 'webp',
    'variant_quality' => 80,

    'driver' => env('ADMINPHP_IMAGE_DRIVER', 'gd'),

    'queue' => env('ADMINPHP_MEDIA_QUEUE'),
],
```

| Clé | Par défaut | Rôle |
| --- | --- | --- |
| `media.sizes` | `sm` 480, `md` 960, `lg` 1600, `xl` 2400 | Les copies à préparer, par nom et largeur en pixels |
| `media.variant_format` | `webp` | Le format des copies |
| `media.variant_quality` | `80` | La qualité des copies, de 0 à 100 |
| `media.driver` | `gd` (`ADMINPHP_IMAGE_DRIVER`) | Le moteur de traitement, `gd` ou `imagick` |
| `media.queue` | `null` (`ADMINPHP_MEDIA_QUEUE`) | La connexion de file d’attente qui prépare les copies |

### Les tailles

Chaque entrée de `media.sizes` associe un nom à une largeur en pixels. La hauteur suit, pour garder les proportions de l’image. Ajoutez, retirez ou renommez des tailles selon votre mise en page :

```php
'sizes' => [
    'thumb' => 320,
    'md' => 960,
    'wide' => 1920,
],
```

Une image n’est jamais agrandie : une taille aussi large ou plus large que l’original est sautée. Une image de 1200 pixels de large reçoit donc ici les copies `thumb` et `md`, pas `wide`. L’orientation enregistrée par l’appareil photo est appliquée aux copies.

Les copies sont rangées sur le disque du média, dans `adminphp/variants/{identifiant du média}/{taille}.webp`.

### Le format et la qualité

`media.variant_format` donne le format de toutes les copies, `webp` par défaut, que tous les navigateurs actuels affichent. `media.variant_quality` règle leur compression : plus la valeur est basse, plus les fichiers sont légers et la perte visible.

```php
'variant_format' => 'webp',
'variant_quality' => 75,
```

L’original n’est jamais modifié : il reste dans son format, à sa taille.

### Le moteur de traitement

Les copies sont faites avec l’extension PHP `gd` par défaut. Pour utiliser Imagick, installez l’extension `imagick` et changez le moteur dans votre `.env` :

```dotenv
ADMINPHP_IMAGE_DRIVER=imagick
```

### La file d’attente

Les copies sont préparées par la tâche `AdminPhp\Jobs\GenerateMediaVariantsJob`, mise en file d’attente à l’envoi de l’image, une fois l’envoi enregistré en base. L’éditeur n’attend donc pas la fin du traitement pour continuer.

La tâche part sur la connexion de file d’attente par défaut de votre application. Pour en choisir une autre, nommez-la dans `ADMINPHP_MEDIA_QUEUE` :

```dotenv
ADMINPHP_MEDIA_QUEUE=redis
```

Avec une connexion `sync`, les copies sont faites pendant l’envoi. Avec toute autre connexion, un worker doit tourner pour les préparer :

```bash
php artisan queue:work
```

Tant que les copies d’une image ne sont pas prêtes, le site affiche son original.

Vous pouvez aussi lancer la tâche vous-même, par exemple après avoir créé un média depuis un script d’import :

```php
use AdminPhp\Jobs\GenerateMediaVariantsJob;

GenerateMediaVariantsJob::dispatch($media);
```

La tâche remplace les copies faites auparavant, et efface celles d’une taille qui n’existe plus. Si l’image ne peut pas être lue, elle garde son seul original et un avertissement est écrit dans le journal : `AdminPhp could not resize media [...]`.

## Refaire les copies

Les copies d’une image sont faites une fois, avec les réglages du moment. Après avoir changé `media.sizes`, le format ou la qualité, refaites-les pour toute la médiathèque :

```bash
php artisan adminphp:media:regenerate
```

Pour quelques images seulement, donnez leurs identifiants :

```bash
php artisan adminphp:media:regenerate 01JF3Z8K2M4N6P8Q0R2S4T6V8W 01JF3Z9A1B3C5D7E9F1G3H5J7K
```

La commande traite les images une à une, sans passer par la file d’attente, et affiche sa progression.

## Afficher une image

### Le composant image

Le composant `<x-adminphp::image>` écrit une balise `<img>` complète : l’original en `src`, toutes les largeurs disponibles en `srcset`, les dimensions de l’image et le chargement différé.

```blade
<x-adminphp::image :media="$cover" alt="La maison des Vignes, côté jardin" sizes="(min-width: 1024px) 50vw, 100vw" />
```

```html
<img
    src="https://example.com/storage/adminphp/Yx3….jpg"
    srcset="…/sm.webp 480w, …/md.webp 960w, …/lg.webp 1600w, https://example.com/storage/adminphp/Yx3….jpg 2000w"
    sizes="(min-width: 1024px) 50vw, 100vw"
    alt="La maison des Vignes, côté jardin"
    width="2000" height="1333"
    loading="lazy"
    decoding="async"
>
```

Le composant attend un modèle `AdminPhp\Models\Media`. Un champ `Image` enregistre l’identifiant du média : retrouvez-le avec `Media::query()->find()`, ou avec `$block->media()` dans un bloc. Pour `null`, le composant n’affiche rien, ce qui évite un test autour de chaque image facultative :

```php
use AdminPhp\Models\Media;

$cover = Media::query()->find($project->cover);
```

Les attributs `width` et `height` réservent la place de l’image pendant son chargement, ce qui évite que la page saute. Donnez à l’image une largeur en CSS (`w-full`, `max-width: 100%`) pour qu’elle s’adapte à son cadre.

### Les attributs du composant

| Attribut | Par défaut | Rôle |
| --- | --- | --- |
| `media` | Obligatoire | Le média à afficher, ou `null` |
| `alt` | `''` | Le texte alternatif |
| `sizes` | `100vw` | La largeur de l’image à l’écran, pour que le navigateur choisisse sa copie |
| `loading` | `lazy` | `lazy` pour charger l’image à l’approche, `eager` pour la charger tout de suite |

`sizes` dit au navigateur quelle place occupera l’image, avant même de lire la feuille de style. Avec la valeur par défaut, `100vw`, il choisit une copie aussi large que l’écran. Pour une image dans une colonne, donnez sa vraie largeur :

```blade
<x-adminphp::image :media="$photo" sizes="(min-width: 768px) 33vw, 100vw" />
```

Pour l’image principale en haut de page, visible dès l’ouverture, chargez-la tout de suite :

```blade
<x-adminphp::image :media="$cover" loading="eager" fetchpriority="high" class="h-[70vh] w-full object-cover" />
```

Tout autre attribut, comme `class`, `style`, `id` ou `fetchpriority`, est recopié sur la balise `<img>`. Quand l’image a un point focal, le composant ajoute `object-position` au `style` donné (voir [Point focal](/docs/focal-point)).

### Votre propre balisage

Pour une balise `<picture>`, une image de fond ou une balise Open Graph, le modèle `Media` donne les adresses lui-même.

`url()` retourne l’adresse de l’original. Avec un nom de taille de `media.sizes`, elle retourne celle de la copie, ou celle de l’original tant que la copie n’existe pas, et pour une image plus petite que cette taille :

```blade
<meta property="og:image" content="{{ $cover?->url('lg') }}">

<div class="hero" style="background-image: url('{{ $cover->url('xl') }}')"></div>
```

`srcset()` retourne toutes les largeurs disponibles, des copies à l’original, au format de l’attribut `srcset` :

```blade
<img src="{{ $photo->url('md') }}" srcset="{{ $photo->srcset() }}" sizes="50vw" alt="">
```

```text
https://example.com/storage/adminphp/variants/01JF…/sm.webp 480w, https://example.com/storage/adminphp/variants/01JF…/md.webp 960w, https://example.com/storage/adminphp/Yx3….jpg 1200w
```

Les dimensions de l’original sont dans `$media->width` et `$media->height`, celles de chaque copie dans `$media->variants` :

```php
$media->variants;
// ['sm' => ['path' => 'adminphp/variants/01JF…/sm.webp', 'width' => 480, 'height' => 320], …]
```

## Les GIF et les images sans copies

Un GIF peut être animé, et ses copies perdraient l’animation. Il garde donc son seul original : `url('md')` retourne l’original, et `srcset()` ne contient que lui.

Une image plus petite que toutes les tailles, ou que le moteur de traitement n’a pas pu lire, garde aussi son seul original. Le composant l’affiche normalement, avec un `srcset` réduit à l’original.

## Les textes alternatifs

Un champ `Image` n’enregistre que l’identifiant du média, et le nom du fichier n’est pas un texte alternatif. Ajoutez un champ texte à côté de l’image, traduisible, pour que l’éditeur décrive l’image dans le contexte du contenu :

```php
use AdminPhp\Fields\Image;
use AdminPhp\Fields\Text;

Image::make('cover')->label('Couverture')->inSidebar(),
Text::make('cover_alt')->label('Texte alternatif de la couverture')->translatable()->inSidebar()
    ->note('Décrivez l’image pour les personnes qui ne la voient pas.'),
```

```blade
<x-adminphp::image :media="$cover" :alt="$project->cover_alt ?? ''" />
```

Sans `alt`, le composant écrit `alt=""` : les lecteurs d’écran ignorent alors l’image, ce qui convient à une image décorative. Dans un bloc, le même champ se lit avec `$block->translated('alt')` (voir [Blocs](/docs/blocks#les-images)).
