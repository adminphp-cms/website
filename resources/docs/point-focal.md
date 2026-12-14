# Point focal

- [Introduction](#introduction)
- [Choisir le point focal](#choisir-le-point-focal)
    - [À la souris](#a-la-souris)
    - [Au clavier](#au-clavier)
    - [Revenir au centre](#revenir-au-centre)
- [Sur le site](#sur-le-site)
    - [Avec le composant image](#avec-le-composant-image)
    - [Dans votre propre balisage](#dans-votre-propre-balisage)
- [Mettre à jour un site existant](#mettre-a-jour-un-site-existant)

## Introduction

Une même photo s’affiche en carré dans la liste des projets, en bandeau large en haut de sa page, en portrait sur un téléphone. Recadrée au centre, elle peut perdre l’essentiel : la façade, un visage, l’entrée d’un bâtiment. Le point focal dit quelle partie de l’image garder visible quand le site la recadre.

L’éditeur choisit le point une fois, dans la médiathèque. Il vaut ensuite partout où l’image est utilisée, sur le site comme dans les vignettes de l’admin.

## Choisir le point focal

### À la souris

Dans la page « Médiathèque », cliquez sur une image pour ouvrir ses détails. Puis cliquez sur la partie de l’image à garder visible : un repère rond s’y place, et le point est enregistré aussitôt (« Point focal enregistré »).

Sous l’image, deux aperçus, « Recadrage carré » et « Recadrage large », montrent l’effet du point sur deux formes de cadre.

Le point focal n’existe que pour les images. Un document n’en a pas : sa fiche n’affiche pas le sélecteur, et le serveur refuse un point focal pour lui (« Seule une image a un point focal. »).

### Au clavier

L’image se sélectionne aussi avec la touche Tab. Les flèches déplacent alors le point de 5 % ; avec Maj, de 1 %. Le point est enregistré quand vous relâchez les flèches un court instant.

| Touche | Effet |
| --- | --- |
| ← → ↑ ↓ | Déplace le point de 5 % |
| Maj + ← → ↑ ↓ | Déplace le point de 1 % |

### Revenir au centre

Une image sans point focal est recadrée au centre : son repère s’affiche à demi transparent au milieu de l’image. Une fois un point choisi, le bouton « Revenir au centre » l’efface (« Point focal remis au centre »).

## Sur le site

### Avec le composant image

Le composant `<x-adminphp::image>` écrit le point focal en `object-position` sur la balise `<img>`. Une image affichée avec `object-fit: cover` dans un cadre d’une autre forme que la sienne garde alors cette partie visible :

```blade
<x-adminphp::image :media="$cover" class="aspect-square w-full object-cover" />
```

```html
<img src="…" … class="aspect-square w-full object-cover" style="object-position: 30% 75%;">
```

Le point ne change rien à une image affichée entière, sans `object-fit: cover`. Il n’y a rien à ajouter dans vos vues : sans point focal, le composant n’écrit pas d’`object-position`, et le navigateur centre l’image.

Un `style` donné au composant est gardé, après la position :

```blade
<x-adminphp::image :media="$cover" class="w-full object-cover" style="aspect-ratio: 21 / 9" />
```

```html
<img … class="w-full object-cover" style="object-position: 30% 75%; aspect-ratio: 21 / 9">
```

Voir [Images responsives](/docs/images) pour les autres attributs du composant.

### Dans votre propre balisage

Le modèle `AdminPhp\Models\Media` donne le point focal sous trois formes :

| Méthode | Retourne |
| --- | --- |
| `objectPosition()` | La position CSS, `"30% 75%"`, ou `"50% 50%"` sans point focal |
| `focalPoint()` | Les deux valeurs en pourcentage, `['x' => 30, 'y' => 75]`, ou le centre `['x' => 50, 'y' => 50]` |
| `hasFocalPoint()` | `true` quand l’éditeur a choisi un point |

`objectPosition()` convient à toute propriété CSS de position, comme `background-position` pour une image de fond :

```blade
<section
    class="hero bg-cover"
    style="background-image: url('{{ $cover->url('xl') }}'); background-position: {{ $cover->objectPosition() }}"
>
    <h1>{{ $project->title }}</h1>
</section>
```

`focalPoint()` donne les valeurs pour un calcul ou un script, et `hasFocalPoint()` permet de ne rien écrire quand l’éditeur n’a rien choisi :

```blade
<img
    src="{{ $photo->url('md') }}"
    alt=""
    @if ($photo->hasFocalPoint())
        data-focus-x="{{ $photo->focalPoint()['x'] }}"
        data-focus-y="{{ $photo->focalPoint()['y'] }}"
    @endif
>
```

Les valeurs sont rangées dans les colonnes `focal_x` et `focal_y` de la table des médias : deux entiers de 0 à 100, en pourcentage de la largeur et de la hauteur de l’image, `null` tant qu’aucun point n’est choisi.

## Mettre à jour un site existant

Le point focal demande deux colonnes de plus dans la table des médias. Une médiathèque installée avant leur arrivée les reçoit par la migration `add_focal_point_to_adminphp_medias_table`. Après avoir mis à jour AdminPHP, relancez l’installeur :

```bash
php artisan adminphp:install --migrate
```

L’installeur ne publie que les migrations qui manquent à votre projet, puis lance les migrations sans rien demander. Il garde votre `config/adminphp.php` tel quel.

> [!NOTE]
> La migration ne fait rien sur une table qui a déjà les colonnes : un site installé avec le point focal peut la lancer sans risque.
