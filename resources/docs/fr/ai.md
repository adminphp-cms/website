# Agents IA et MCP

- [Introduction](#introduction)
- [Installation](#installation)
- [Connecter un client IA](#connecter-un-client-ia)
    - [Créer un jeton d’accès](#creer-un-jeton-dacces)
    - [Configurer le client](#configurer-le-client)
    - [Révoquer un jeton](#revoquer-un-jeton)
- [Ce que peut faire un client IA](#ce-que-peut-faire-un-client-ia)
    - [Lire les contenus](#lire-les-contenus)
    - [Écrire les contenus](#ecrire-les-contenus)
    - [Le texte riche en Markdown](#le-texte-riche-en-markdown)
    - [Des images venues du web](#des-images-venues-du-web)
- [Garde-fous](#garde-fous)
- [Construire l’admin avec un agent IA](#construire-ladmin-avec-un-agent-ia)
    - [Le serveur de développement](#le-serveur-de-developpement)
    - [Laravel Boost](#laravel-boost)
- [Configuration](#configuration)

## Introduction

AdminPHP parle le [Model Context Protocol](https://modelcontextprotocol.io) (MCP), la façon standard pour les assistants IA d’utiliser les outils d’une application. Il fournit deux serveurs MCP :

- **Le serveur de contenus**, servi par votre site à l’adresse `/admin/mcp`. Les clients IA comme Claude, ChatGPT ou Cursor y lisent et y écrivent les contenus de l’admin, en tant qu’utilisateur de l’admin : « écris en brouillon la critique de ce restaurant », « traduis les trois derniers articles en anglais », « quelles pages utilisent cette image ? ».
- **Le serveur de développement**, lancé sur votre machine par Artisan. Votre agent de code s’en sert pour construire l’admin elle-même : lister les modules, connaître les types de champs et lancer les générateurs.

Les deux reposent sur [laravel/mcp](https://github.com/laravel/mcp), une dépendance facultative : sans elle, AdminPHP ne sert aucun serveur MCP.

## Installation

Ajoutez laravel/mcp à votre application :

```bash
composer require laravel/mcp
```

Publiez et lancez ensuite la migration des jetons d’accès, comme pour toute [mise à jour](/docs/upgrade) :

```bash
php artisan adminphp:install --migrate
```

Le serveur de contenus est alors servi à l’adresse `/admin/mcp`, sous l’adresse de votre admin.

## Connecter un client IA

### Créer un jeton d’accès

Un client IA s’authentifie avec un jeton d’accès, qui appartient à un utilisateur de l’admin : il agit en tant que cet utilisateur, avec le même rôle. Créez-le avec la commande `adminphp:token`, en donnant l’adresse e-mail de l’utilisateur et un nom pour le jeton :

```bash
php artisan adminphp:token redaction@example.com --name="Claude"
```

La commande affiche le jeton une seule fois, avec l’adresse du serveur. Copiez-le à ce moment-là : seule une empreinte du jeton est enregistrée, il ne peut donc pas être réaffiché. Un utilisateur peut avoir plusieurs jetons, un par client.

### Configurer le client

Le serveur parle MCP en HTTP : donnez à votre client son adresse et le jeton dans un en-tête `Authorization`. Avec [Claude Code](https://docs.claude.com/en/docs/claude-code/mcp) :

```bash
claude mcp add --transport http adminphp https://example.com/admin/mcp \
    --header "Authorization: Bearer adminphp_…"
```

Les clients configurés par un fichier JSON, comme Cursor, prennent les deux mêmes valeurs :

```json
{
    "mcpServers": {
        "adminphp": {
            "url": "https://example.com/admin/mcp",
            "headers": {
                "Authorization": "Bearer adminphp_…"
            }
        }
    }
}
```

Le client découvre ensuite seul les outils du serveur, avec leur description et les instructions du serveur : il n’y a rien à lui expliquer.

### Révoquer un jeton

Révoquez les jetons d’un utilisateur avec l’option `--revoke`, tous ou seulement celui qui est nommé :

```bash
php artisan adminphp:token redaction@example.com --revoke --name="Claude"
php artisan adminphp:token redaction@example.com --revoke
```

Un jeton cesse aussi de fonctionner dès que son utilisateur est [désactivé](/docs/users).

## Ce que peut faire un client IA

### Lire les contenus

| Outil | Rôle |
| --- | --- |
| `list-modules` | Les modules, leur nombre de contenus et les langues des contenus |
| `describe-module` | Les champs d’un module, avec leur type, leurs options, et s’ils sont obligatoires ou traduisibles |
| `list-items` | Les contenus d’un module, avec recherche, filtres, vues, tri et pages |
| `get-item` | Un contenu tel qu’il est édité dans l’admin, brouillon en attente compris |
| `search-media` | Les images et documents de la médiathèque |
| `get-media` | Un fichier de la médiathèque, avec les contenus qui l’utilisent |
| `get-settings` | Les [réglages](/docs/settings) du site, pour les administrateurs |

### Écrire les contenus

| Outil | Rôle |
| --- | --- |
| `create-item` | Crée un contenu, en brouillon dans un module publiable |
| `update-item` | Modifie des champs d’un contenu : un contenu publié garde ce que montre le site, et les changements attendent dans son brouillon |
| `publish-item` | Publie un contenu avec son brouillon, tout de suite ou sur une période de publication |
| `unpublish-item` | Retire un contenu du site |
| `trash-item` | Met un contenu à la corbeille, d’où il peut être restauré |
| `upload-media` | Ajoute à la médiathèque une image ou un document trouvé à une adresse publique |
| `update-settings` | Modifie les réglages du site, pour les administrateurs |

Les valeurs suivent les champs du module, comme les envoie le formulaire de l’admin : une valeur par langue pour un champ traduisible, des identifiants de médias pour les images et les fichiers, une liste de lignes pour un répéteur et une liste de blocs pour un champ de blocs. Les champs absents ne changent pas.

### Le texte riche en Markdown

Un client IA écrit le [texte riche](/docs/rich-text) en Markdown, comme il écrit partout ailleurs. AdminPHP le transforme en document de l’éditeur, dans les limites de la barre d’outils du champ : un titre devient un paragraphe quand le champ ne propose pas de titres, et une mise en forme absente de la barre ne garde que son texte. Cela vaut à toute profondeur, dans les répéteurs comme dans les champs des blocs.

### Des images venues du web

`upload-media` ajoute à la [médiathèque](/docs/media-library) un fichier trouvé à une adresse publique, avec les mêmes contrôles qu’un envoi : types acceptés et taille maximale. Le serveur ne télécharge que des adresses `http` et `https` publiques : une adresse de votre propre réseau (`127.0.0.1`, `10.0.0.0/8`, métadonnées du cloud…) est refusée, même atteinte par une redirection.

## Garde-fous

Un client IA passe par les mêmes règles qu’un rédacteur dans l’admin :

- **Le brouillon d’abord.** Les nouveaux contenus sont des brouillons, et les changements d’un contenu publié attendent dans son [brouillon](/docs/drafts-and-revisions) : rien n’arrive sur le site avant `publish-item`, que les instructions du serveur réservent aux demandes explicites de l’utilisateur.
- **Verrous d’édition.** Un contenu que quelqu’un modifie dans l’admin ne peut pas être changé : le client apprend qui détient le [verrou](/docs/locks).
- **Validation.** Les règles du formulaire s’appliquent, et le client reçoit les mêmes messages d’erreur qu’un rédacteur.
- **Rôles.** Le client a le rôle de l’utilisateur du jeton : un rédacteur n’accède pas aux réglages.
- **Activité.** Les brouillons et publications faits par MCP apparaissent dans l’activité du [tableau de bord](/docs/dashboard) au nom de l’utilisateur, suivi de « via » et du nom du jeton.
- **Limite de débit.** Le serveur accepte 60 requêtes par minute par défaut.

## Construire l’admin avec un agent IA

### Le serveur de développement

Le serveur de développement donne à votre agent de code (Claude Code, Cursor…) la structure de l’admin et ses générateurs. Déclarez-le dans votre agent ; il se lance avec Artisan :

```bash
claude mcp add adminphp -- php artisan mcp:start adminphp
```

| Outil | Rôle |
| --- | --- |
| `list-modules` | Les modules avec leur classe, leur modèle, leur table, leurs fichiers, leurs fonctionnalités et leurs champs, les blocs et la classe des réglages |
| `describe-module` | Le formulaire complet d’un module |
| `list-field-types` | Chaque type de champ : sa classe, la colonne qu’il demande dans la migration, le cast du modèle, ses options et un exemple |
| `make-module` | Lance [`adminphp:make:module`](/docs/artisan-commands#adminphpmakemodule) avec les fonctionnalités choisies |
| `make-block` | Lance [`adminphp:make:block`](/docs/artisan-commands#adminphpmakeblock) |

Il propose aussi le prompt `create-module` : décrivez ce que le module doit contenir, et l’agent suit les étapes du générateur jusqu’à la page du site, comme dans [Premier module](/docs/first-module).

Le serveur de développement ne tourne que dans l’environnement `local`. Un module créé par `make-module` apparaît dans `list-modules` une fois le serveur redémarré.

### Laravel Boost

AdminPHP fournit des consignes et un skill `adminphp-development` pour [Laravel Boost](https://github.com/laravel/boost). Ils apprennent à votre agent à déclarer les modules, les champs et les blocs, et à afficher leurs contenus sur le site. Boost les installe avec les autres :

```bash
php artisan boost:install
```

## Configuration

Les serveurs MCP se configurent dans la section `mcp` de `config/adminphp.php` :

```php
'mcp' => [
    'enabled' => env('ADMINPHP_MCP', true),
    'path' => 'mcp',
    'middleware' => ['throttle:60,1'],
    'dev_server' => env('ADMINPHP_MCP_DEV', env('APP_ENV') === 'local'),
],
```

| Clé | Rôle |
| --- | --- |
| `enabled` | Sert le serveur de contenus ; `ADMINPHP_MCP=false` le coupe |
| `path` | Son adresse, sous le chemin de l’admin : `/admin/mcp` par défaut |
| `middleware` | Middleware de sa route, avant la vérification du jeton |
| `dev_server` | Déclare le serveur de développement ; `ADMINPHP_MCP_DEV` le force ou le coupe |
