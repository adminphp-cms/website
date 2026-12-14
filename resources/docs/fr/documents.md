# Documents

- [Introduction](#introduction)
- [Le champ Files](#le-champ-files)
    - [Colonne et cast](#colonne-et-cast)
    - [Validation](#validation)
- [Afficher des documents](#afficher-des-documents)
    - [Dans l’ordre choisi](#dans-lordre-choisi)
    - [Dans un bloc](#dans-un-bloc)
- [Informations d’un fichier](#informations-dun-fichier)
- [Types de fichiers](#types-de-fichiers)

## Introduction

Un projet a sa plaquette en PDF, un appel d’offres ses pièces jointes, une page ses formulaires à télécharger. Le champ `Files` attache des documents de la [médiathèque](/docs/media-library) à un contenu, dans l’ordre choisi par l’éditeur.

## Le champ Files

```php
use AdminPhp\Fields\Files;

Files::make('documents')->label('Documents')->max(3),
```

L’éditeur choisit des fichiers de la médiathèque, ou en envoie de nouveaux, puis les ordonne. `max()` limite leur nombre.

### Colonne et cast

Le champ enregistre une liste d’identifiants de médias. Sur un module, la colonne est un `json`, castée en `array` :

```php
$table->json('documents')->nullable();
```

```php
protected function casts(): array
{
    return ['documents' => 'array'];
}
```

Dans un bloc ou dans les réglages, la liste est enregistrée avec le reste du contenu.

### Validation

Chaque identifiant doit être celui d’un fichier existant de la médiathèque, sans doublon, et la liste ne dépasse pas `max()`. `required()` exige au moins un fichier.

## Afficher des documents

### Dans l’ordre choisi

`Media::findInOrder()` charge les médias en une requête, dans l’ordre de la liste. Un fichier supprimé entre-temps est ignoré.

```blade
@php($documents = AdminPhp\Models\Media::findInOrder($project->documents))

@if ($documents->isNotEmpty())
    <ul>
        @foreach ($documents as $file)
            <li>
                <a href="{{ $file->url() }}" download>{{ $file->name }}</a>
                ({{ strtoupper($file->extension()) }}, {{ Number::fileSize($file->size) }})
            </li>
        @endforeach
    </ul>
@endif
```

### Dans un bloc

```php
class DownloadsBlock extends Block
{
    protected string $title = 'Téléchargements';

    protected string $icon = 'file-text';

    public function form(): array
    {
        return [
            Text::make('title')->translatable(),
            Files::make('files')->required(),
        ];
    }
}
```

```blade
{{-- resources/views/blocks/downloads.blade.php --}}
<ul>
    @foreach ($block->files('files') as $file)
        <li><a href="{{ $file->url() }}" download>{{ $file->name }}</a></li>
    @endforeach
</ul>
```

## Informations d’un fichier

| Membre | Rend |
| --- | --- |
| `$file->url()` | L’adresse publique du fichier |
| `$file->name` | Le nom du fichier envoyé, pour les personnes |
| `$file->extension()` | L’extension, en minuscules (`pdf`) |
| `$file->mime_type` | Le type MIME |
| `$file->size` | La taille en octets |
| `$file->isImage()` | Si c’est une image |

## Types de fichiers

Les documents acceptés sont ceux de `adminphp.media.document_mimes` : PDF, Word, Excel, PowerPoint, OpenDocument, texte, CSV et ZIP par défaut. La taille maximale est `adminphp.media.max_size`, en kilo-octets. Voir [Configuration](/docs/configuration).
