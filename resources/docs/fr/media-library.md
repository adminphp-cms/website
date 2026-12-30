# Médiathèque

- [Introduction](#introduction)
- [Fichiers acceptés](#fichiers-acceptes)
- [Envoyer des fichiers](#envoyer-des-fichiers)
    - [Depuis la médiathèque](#depuis-la-mediatheque)
    - [Depuis un champ](#depuis-un-champ)
    - [Ce qui est enregistré](#ce-qui-est-enregistre)
- [Rechercher un fichier](#rechercher-un-fichier)
- [Les détails d’un fichier](#les-details-dun-fichier)
- [Suivi des utilisations](#suivi-des-utilisations)
    - [Ce qui compte comme une utilisation](#ce-qui-compte-comme-une-utilisation)
    - [Supprimer un fichier](#supprimer-un-fichier)
    - [Le modèle MediaUsage](#le-modele-mediausage)
    - [Reconstruire le suivi](#reconstruire-le-suivi)
- [Le modèle Media](#le-modele-media)
- [Stockage](#stockage)

## Introduction

La médiathèque rassemble les images et les documents de vos contenus. Un fichier envoyé une fois se réutilise partout : dans un champ `Image` ou `Files` d’un module, d’un bloc, d’un répéteur ou des réglages. Elle a sa page dans l’admin, « Médiathèque », et s’ouvre aussi depuis chaque champ qui choisit un fichier.

La médiathèque sait quels contenus utilisent chaque fichier : elle le montre, et refuse de supprimer un fichier encore utilisé.

## Fichiers acceptés

Les types acceptés se règlent dans `config/adminphp.php`, par extension. Les images viennent de `media.mimes`, les documents de `media.document_mimes` :

```php
'media' => [
    'max_size' => 10240,
    'mimes' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'],
    'document_mimes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp', 'txt', 'csv', 'zip'],
],
```

| Clé | Par défaut | Rôle |
| --- | --- | --- |
| `media.mimes` | `jpg`, `jpeg`, `png`, `webp`, `gif`, `avif` | Les images acceptées |
| `media.document_mimes` | PDF, Word, Excel, PowerPoint, OpenDocument, texte, CSV, ZIP | Les autres fichiers acceptés, pour les champs `Files` |
| `media.max_size` | `10240` | Le poids maximal d’un fichier, en kilo-octets (10 Mo) |

Le type d’un fichier est vérifié sur son contenu, pas seulement sur son nom. Un fichier refusé affiche son erreur sous la zone d’envoi, précédée de son nom.

> [!WARNING]
> Le SVG n’est pas accepté, et c’est voulu : un fichier SVG peut contenir des scripts. Ne l’ajoutez à `media.mimes` que si vous faites entièrement confiance à vos éditeurs.

Pour envoyer de plus gros fichiers, pensez aussi aux limites de PHP (`upload_max_filesize`, `post_max_size`) et de votre serveur web.

## Envoyer des fichiers

### Depuis la médiathèque

En haut de la page « Médiathèque », la zone « Glissez des fichiers ici ou parcourez vos fichiers » accepte plusieurs fichiers à la fois, images et documents. Ils sont envoyés l’un après l’autre, dans l’ordre où ils ont été déposés ; chaque nouveau fichier s’ajoute en tête de la liste et s’ouvre dans les détails.

### Depuis un champ

Un champ `Image` offre sa propre zone d’envoi, « Glissez une image ici ou parcourez vos fichiers », et le bouton « Choisir dans la médiathèque ». Le sélecteur qui s’ouvre ne montre que les images, avec un champ « Rechercher une image ». L’image envoyée ou choisie remplit le champ ; « Remplacer » et « Retirer » la changent ensuite.

Un champ `Files` accepte plusieurs fichiers de tous types : « Glissez des fichiers ici ou parcourez vos fichiers », ou « Choisir dans la médiathèque », qui montre alors tous les fichiers. Voir [Documents](/docs/documents).

Retirer un fichier d’un champ ne le supprime pas de la médiathèque : il reste disponible pour d’autres contenus.

### Ce qui est enregistré

Un fichier envoyé reçoit un nom aléatoire sur le disque, avec l’extension qu’il avait. Son nom d’origine n’est gardé que pour l’affichage, dans l’attribut `name` : deux fichiers du même nom ne se remplacent donc jamais.

AdminPHP enregistre aussi son type MIME, son poids, les dimensions d’une image et l’utilisateur de l’admin qui l’a envoyé. Pour une image, une tâche en file d’attente prépare ensuite ses copies responsives (voir [Images responsives](/docs/images)).

## Rechercher un fichier

Le champ de recherche de la médiathèque filtre les fichiers sur leur nom d’origine, sans tenir compte des majuscules. Les fichiers sont classés du plus récent au plus ancien.

> [!NOTE]
> La page montre d’abord les 48 fichiers les plus récents qui correspondent à la recherche, et leur nombre total en titre. « Afficher plus » charge les suivants.

## Les détails d’un fichier

Cliquer sur un fichier ouvre la carte « Détails » à côté de la liste :

- pour une image, l’image avec son point focal et deux aperçus recadrés (voir [Point focal](/docs/focal-point)) ; pour un document, une vignette avec son extension (« PDF ») ;
- son nom, ses dimensions pour une image, son poids et sa date d’ajout ;
- le bouton « Copier l’adresse », qui copie l’adresse publique du fichier ;
- la liste des contenus qui l’utilisent, « Dans 2 contenus », chacun avec un lien vers son formulaire ;
- le bouton « Supprimer l’image » ou « Supprimer le fichier ».

Un contenu à la corbeille apparaît dans la liste avec la mention « À la corbeille », et son lien mène à la corbeille de son module. Une image des réglages mène à la page des réglages.

## Suivi des utilisations

### Ce qui compte comme une utilisation

À chaque enregistrement, AdminPHP note quels fichiers de la médiathèque utilise le contenu : ceux de ses champs `Image` et `Files`, y compris dans ses blocs et dans les lignes de ses répéteurs. Le suivi couvre :

- les valeurs en ligne d’un contenu ;
- son brouillon en attente, pour un module avec versions (voir [Brouillons et versions](/docs/drafts-and-revisions)), puisqu’il sera publié un jour ;
- les valeurs des [réglages](/docs/settings).

Le suivi est mis à jour quand un contenu est enregistré, publié, quand son brouillon est enregistré ou abandonné, et quand les réglages sont enregistrés. Un contenu mis à la corbeille utilise toujours ses fichiers ; un contenu supprimé définitivement les libère.

### Supprimer un fichier

Un fichier qu’aucun contenu n’utilise se supprime depuis ses détails. L’admin demande confirmation, « Supprimer définitivement « plan-masse.pdf » ? Cette action est irréversible. », puis efface le fichier d’origine et toutes ses copies du disque.

Tant qu’un contenu utilise le fichier, le bouton est désactivé : « Retirez-la de ces contenus pour pouvoir la supprimer. » Retirez le fichier des contenus listés, ou supprimez ces contenus définitivement, pour pouvoir le supprimer. Le serveur applique la même règle : une demande de suppression d’un fichier utilisé est refusée.

> [!WARNING]
> Un fichier utilisé ailleurs que dans les champs d’AdminPHP, par exemple dont l’adresse a été copiée dans une vue Blade ou dans un texte, n’est pas suivi. Rien n’empêche de le supprimer.

### Le modèle MediaUsage

Chaque utilisation est une ligne du modèle `AdminPhp\Models\MediaUsage`, dans la table `adminphp_media_usages` :

| Colonne | Contenu |
| --- | --- |
| `media_id` | L’identifiant du média |
| `usable_type` | Le nom du module, ou `settings` pour les réglages |
| `usable_id` | L’identifiant du contenu, ou `settings` pour les réglages |

La relation `usages()` d’un média donne ses utilisations, et la relation `media()` d’une utilisation mène à son média. Vous pouvez par exemple lister les fichiers que rien n’utilise :

```php
use AdminPhp\Models\Media;

$unusedMedias = Media::query()->doesntHave('usages')->get();
```

### Reconstruire le suivi

Le suivi ne connaît que les enregistrements faits dans l’admin. Après un import en base, un script qui modifie les contenus, ou l’ajout d’un champ `Image` à des contenus existants, reconstruisez-le :

```bash
php artisan adminphp:media:sync-usages
```

La commande parcourt chaque contenu de chaque module, corbeille comprise, puis les réglages, et réécrit leurs utilisations.

## Le modèle Media

Chaque fichier de la médiathèque est un modèle `AdminPhp\Models\Media`, avec une clé ULID :

| Attribut | Contenu |
| --- | --- |
| `name` | Le nom d’origine du fichier, pour l’affichage |
| `disk` | Le disque où il est rangé |
| `path` | Son chemin sur le disque |
| `mime_type` | Son type MIME (`image/jpeg`, `application/pdf`…) |
| `size` | Son poids, en octets |
| `width`, `height` | Ses dimensions en pixels, `null` pour un document |
| `focal_x`, `focal_y` | Son point focal en pourcentage, `null` par défaut |
| `variants` | Ses copies responsives, par nom de taille |
| `user_id` | L’utilisateur de l’admin qui l’a envoyé |
| `created_at` | Sa date d’ajout |

Ses méthodes :

| Méthode | Retourne |
| --- | --- |
| `url($size = null)` | L’adresse publique du fichier, ou d’une de ses copies |
| `srcset()` | Toutes les largeurs disponibles d’une image, pour `srcset` |
| `isImage()` | `true` pour une image |
| `extension()` | L’extension du fichier, en minuscules (`pdf`) |
| `focalPoint()`, `hasFocalPoint()`, `objectPosition()` | Son point focal (voir [Point focal](/docs/focal-point)) |
| `user()` | La relation vers l’utilisateur qui l’a envoyé |
| `usages()` | La relation vers ses utilisations |
| `deleteWithFiles()` | Supprime le média, son fichier et ses copies |

Les portées `images()` et `documents()` séparent les images des autres fichiers :

```php
use AdminPhp\Models\Media;

$latestImages = Media::query()->images()->latest()->take(12)->get();

$documents = Media::query()->documents()->orderBy('name')->get();
```

`Media::findInOrder()` lit les fichiers d’un champ `Files` dans leur ordre (voir [Documents](/docs/documents)).

## Stockage

Les fichiers sont rangés sur un disque du système de fichiers de Laravel, dans un dossier de ce disque :

| Clé | Par défaut | Rôle |
| --- | --- | --- |
| `media.disk` | `public` (`ADMINPHP_MEDIA_DISK`) | Le disque des fichiers |
| `media.directory` | `adminphp` | Le dossier des fichiers sur ce disque |

Le disque doit être public pour que le site affiche les fichiers. Avec le disque `public` de Laravel, créez le lien symbolique de `public/storage` :

```bash
php artisan storage:link
```

Pour ranger les fichiers sur un stockage objet, comme Amazon S3, déclarez le disque dans `config/filesystems.php` et nommez-le dans votre `.env`. [Déploiement](/docs/deployment#stockage-dans-le-cloud) donne un exemple complet :

```dotenv
ADMINPHP_MEDIA_DISK=s3
```

Les originaux sont rangés à la racine du dossier, les copies d’une image dans `adminphp/variants/{identifiant du média}/`.

> [!NOTE]
> Chaque média retient son disque. Changer `media.disk` ne vaut que pour les fichiers envoyés ensuite : les anciens restent lus sur leur disque d’origine.
