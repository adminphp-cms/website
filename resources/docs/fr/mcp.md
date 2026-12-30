# Assistants IA (MCP)

- [Introduction](#introduction)
- [Installation](#installation)
- [Donner accès à un assistant](#donner-acces-a-un-assistant)
    - [Créer une clé](#creer-une-cle)
    - [Lecture seule ou écriture](#lecture-seule-ou-ecriture)
    - [Expiration et révocation](#expiration-et-revocation)
    - [En ligne de commande](#en-ligne-de-commande)
- [Connecter un assistant](#connecter-un-assistant)
    - [Claude](#claude)
    - [OpenAI](#openai)
    - [Google](#google)
    - [Mistral](#mistral)
    - [Cursor](#cursor)
    - [Un autre client](#un-autre-client)
- [Ce qu’un assistant peut faire](#ce-quun-assistant-peut-faire)
    - [Lire](#lire)
    - [Écrire](#ecrire)
    - [Le texte riche en Markdown](#le-texte-riche-en-markdown)
    - [Des images venues du web](#des-images-venues-du-web)
    - [Ce qui protège votre site](#ce-qui-protege-votre-site)
    - [Ce qu’il ne peut pas faire](#ce-quil-ne-peut-pas-faire)
- [Le serveur de développement](#le-serveur-de-developpement)
    - [Connecter votre assistant de code](#connecter-votre-assistant-de-code)
    - [Ses outils](#ses-outils)
    - [Créer un module](#creer-un-module)
    - [Laravel Boost](#laravel-boost)
- [Configuration](#configuration)

## Introduction

[MCP](https://modelcontextprotocol.io) est le protocole par lequel les assistants IA utilisent des outils extérieurs. AdminPHP fournit deux serveurs MCP, pour deux usages différents :

| | Serveur de contenu | Serveur de développement |
| --- | --- | --- |
| Pour | Les personnes qui écrivent le site | Le développeur qui le construit |
| Sert à | Lire, écrire et publier des contenus | Créer des modules et des blocs dans le code |
| Où | Sur le site, à l’adresse `/admin/mcp` | Sur votre machine, dans le dossier du projet |
| Accès | Une clé créée dans « Mon compte » | Pas de clé |
| En production | Oui | Non, seulement avec `APP_ENV=local` |

> [!NOTE]
> La version 0.2.0 ne contient pas les serveurs MCP : ils arrivent avec la version qui la suit.

## Installation

Les deux serveurs s’appuient sur [`laravel/mcp`](https://laravel.com/docs/mcp), qu’AdminPHP n’installe pas de lui-même :

```bash
composer require laravel/mcp
```

Sur un site existant, publiez et lancez aussi les nouvelles migrations :

```bash
php artisan adminphp:install --migrate
```

Les serveurs sont alors en place, sans rien à déclarer. Sans `laravel/mcp`, l’admin fonctionne comme d’habitude et ne parle pas d’assistants.

## Donner accès à un assistant

Un assistant agit au nom d’un utilisateur de l’admin, avec une clé d’accès qui lui appartient. Il a les mêmes droits que lui : seule la clé d’un administrateur donne accès aux [réglages](/docs/settings).

### Créer une clé

Chaque utilisateur crée ses clés sur la page « Mon compte », dans la carte « Assistants IA » :

1. choisissez l’assistant : Claude, OpenAI, Google ou Mistral ;
2. nommez la clé, par exemple d’après l’appareil qui l’utilisera ;
3. choisissez sa durée de validité : 30, 90 ou 365 jours ;
4. cochez « Autoriser l’écriture » si l’assistant doit modifier des contenus ;
5. cliquez sur « Créer une clé ».

Si vous utilisez la [double authentification](/docs/two-factor#les-cles-dacces-des-assistants-ia), un code est aussi demandé : la clé ouvre votre compte sans code.

L’admin affiche alors le réglage à copier pour l’assistant choisi, avec la clé dedans.

> [!WARNING]
> La clé n’est affichée qu’une fois, et elle ouvre l’accès à votre compte. Ne la partagez pas et ne la committez pas. Si elle est perdue ou exposée, révoquez-la et créez-en une autre.

### Lecture seule ou écriture

Une clé est en lecture seule par défaut : l’assistant ne voit pas les outils d’écriture, et le serveur refuse un appel direct à l’un d’eux. Pour laisser un assistant écrire, créez une nouvelle clé en cochant « Autoriser l’écriture » : les droits d’une clé existante ne changent pas.

### Expiration et révocation

Toutes les clés expirent. La carte liste les vôtres avec leurs droits, leur date d’expiration et leur dernière utilisation. « Révoquer » supprime une clé : l’assistant qui l’utilise perd aussitôt son accès. Les clés d’un utilisateur [désactivé](/docs/users#desactiver-un-utilisateur) sont refusées aussi, comme celles d’un utilisateur qui n’a pas activé la [double authentification](/docs/two-factor#les-cles-dacces-des-assistants-ia) quand le site l’exige.

### En ligne de commande

`adminphp:token` crée une clé pour un utilisateur, à partir de son e-mail :

```bash
php artisan adminphp:token camille@atelier-lumen.ch --name="Claude Code" --days=30 --write
```

Sans `--write`, la clé est en lecture seule. Voir [Commandes Artisan](/docs/artisan-commands#adminphptoken) pour les autres options.

## Connecter un assistant

Les exemples ci-dessous utilisent l’adresse `https://atelier-lumen.ch/admin/mcp` ; remplacez `VOTRE_CLE` par la clé. La carte « Assistants IA » donne les mêmes réglages déjà remplis.

> [!NOTE]
> Un assistant en ligne (claude.ai, Le Chat) appelle votre site depuis internet : le site doit être public et servi en HTTPS. Un programme installé sur votre machine atteint aussi un site local.

### Claude

Pour Claude Code, lancez cette commande dans un terminal :

```bash
claude mcp add --transport http atelier-lumen https://atelier-lumen.ch/admin/mcp --header "Authorization: Bearer VOTRE_CLE"
```

Sur claude.ai et dans l’application Claude, ajoutez un connecteur personnalisé dans les paramètres avec l’adresse du serveur, choisissez la connexion par clé API, puis collez la clé seule.

### OpenAI

Codex et l’application ChatGPT pour ordinateur partagent le fichier `~/.codex/config.toml`. Ajoutez-y ces lignes, puis relancez le programme :

```toml
[mcp_servers.atelier-lumen]
url = "https://atelier-lumen.ch/admin/mcp"
http_headers = { Authorization = "Bearer VOTRE_CLE" }
```

ChatGPT en ligne n’accepte pas de clé : il demande une connexion OAuth, qu’AdminPHP ne propose pas.

### Google

Pour Antigravity, en application ou en ligne de commande :

```bash
agy mcp add --type http -H "Authorization: Bearer VOTRE_CLE" atelier-lumen https://atelier-lumen.ch/admin/mcp
```

Avec Gemini CLI, remplacez `agy mcp add --type http` par `gemini mcp add --transport http`.

### Mistral

Pour Mistral Vibe, ajoutez ces lignes à la fin de son fichier `config.toml`, puis relancez le programme :

```toml
[[mcp_servers]]
name = "atelier-lumen"
transport = "streamable-http"
url = "https://atelier-lumen.ch/admin/mcp"

[mcp_servers.auth]
type = "static"
headers = { Authorization = "Bearer VOTRE_CLE" }
```

Dans Le Chat, un administrateur de l’espace ajoute un connecteur MCP personnalisé avec l’adresse du serveur, puis colle la clé seule comme jeton Bearer.

### Cursor

Cursor, comme les autres clients configurés par un fichier JSON, prend l’adresse et l’en-tête :

```json
{
    "mcpServers": {
        "atelier-lumen": {
            "url": "https://atelier-lumen.ch/admin/mcp",
            "headers": {
                "Authorization": "Bearer VOTRE_CLE"
            }
        }
    }
}
```

### Un autre client

Tout client MCP qui accepte le transport HTTP et des en-têtes personnalisés convient : donnez-lui l’adresse du serveur et l’en-tête `Authorization: Bearer VOTRE_CLE`.

## Ce qu’un assistant peut faire

Vous lui parlez avec vos mots, il choisit les outils. Par exemple :

- « Quels articles n’ont pas de version anglaise ? Traduis-les et laisse-les en brouillon. »
- « Écris un article à partir de ces notes et programme-le pour lundi à 8 h. »
- « Relis les pages en ligne et propose des corrections. »

### Lire

| Outil | Rôle |
| --- | --- |
| `list-modules` | Les modules et ce qu’ils permettent |
| `describe-module` | Les champs, les colonnes et les filtres d’un module |
| `list-items` | Les contenus d’un module, avec recherche, filtres et tri, corbeille comprise |
| `get-item` | Un contenu tel qu’on l’édite dans l’admin, dans toutes ses langues, avec son brouillon en attente |
| `search-media`, `get-media` | Les fichiers de la médiathèque et les contenus qui les utilisent |
| `get-settings` | Les réglages du site, pour les administrateurs |

### Écrire

Avec une clé qui autorise l’écriture :

| Outil | Rôle |
| --- | --- |
| `create-item` | Crée un contenu, blocs et traductions compris |
| `update-item` | Modifie des champs d’un contenu |
| `publish-item`, `unpublish-item` | Met un contenu en ligne, tout de suite ou à une date donnée, ou le retire |
| `trash-item` | Met un contenu à la corbeille |
| `upload-media` | Ajoute une image ou un document depuis une adresse web publique |
| `update-settings` | Modifie les réglages du site, pour les administrateurs |

Les valeurs suivent les champs du module, et les champs absents ne changent pas.

### Le texte riche en Markdown

Un assistant écrit le [texte riche](/docs/rich-text) en Markdown. AdminPHP le transforme en document de l’éditeur, dans les limites de la barre d’outils du champ : un titre devient un paragraphe quand le champ ne propose pas de titres, et une mise en forme absente de la barre ne garde que son texte. Cela vaut aussi dans les répéteurs et dans les champs des blocs.

### Des images venues du web

`upload-media` ajoute à la [médiathèque](/docs/media-library) un fichier trouvé à une adresse publique, avec les mêmes contrôles qu’un envoi : types acceptés et taille maximale. Le serveur refuse les adresses de votre propre réseau (`127.0.0.1`, `10.0.0.0/8`, métadonnées du cloud…), même atteintes par une redirection.

### Ce qui protège votre site

- Dans un module publiable, un nouveau contenu reste en brouillon jusqu’à sa [publication](/docs/publishing).
- Dans un module [avec versions](/docs/drafts-and-revisions), modifier un contenu en ligne prépare un brouillon : le site ne change pas avant la publication.
- Sans versions, modifier un contenu en ligne change le site aussitôt. Le serveur demande d’abord à l’assistant d’obtenir votre accord.
- Les règles du formulaire s’appliquent : l’assistant reçoit les mêmes messages d’erreur qu’un éditeur.
- Un contenu que quelqu’un d’autre [modifie dans l’admin](/docs/locks) ne peut pas être changé.
- Dans les modules avec versions, l’historique et le tableau de bord montrent le nom de la clé à côté des modifications faites avec elle.

> [!WARNING]
> Les contenus des modules sans publication et les réglages du site sont en ligne dès leur enregistrement. Relisez ce qu’écrit un assistant avant de le publier : il peut inventer une citation ou un chiffre.

### Ce qu’il ne peut pas faire

Un assistant ne peut pas supprimer un contenu définitivement, restaurer un contenu de la corbeille ou une ancienne version, réordonner des contenus, envoyer un fichier depuis votre ordinateur ni gérer les utilisateurs. Tout cela se fait dans l’admin.

## Le serveur de développement

Le second serveur aide un assistant de code, comme Claude Code, à construire votre admin. L’assistant lit les modules et les types de champs qui existent vraiment dans votre projet, au lieu de deviner la syntaxe. Ce serveur ne donne pas accès à vos contenus.

Il n’a pas d’adresse web : l’assistant le lance lui-même, en arrière-plan, sur votre machine.

### Connecter votre assistant de code

Avec Claude Code, lancez ceci une fois dans le dossier du projet :

```bash
claude mcp add adminphp -- php artisan mcp:start adminphp
```

Pour un autre programme, déclarez un serveur MCP local (stdio) dont la commande est `php artisan mcp:start adminphp`, lancée depuis le dossier du projet.

### Ses outils

| Outil | Rôle |
| --- | --- |
| `list-modules` | Les modules, les blocs et la classe de réglages du projet, avec leurs fichiers |
| `describe-module` | Le formulaire complet d’un module |
| `list-field-types` | Les champs disponibles : options, colonne de la migration, cast et exemple |
| `make-module` | Crée un modèle, sa migration et son module, comme [`adminphp:make:module`](/docs/artisan-commands#adminphpmakemodule) |
| `make-block` | Crée un bloc, comme [`adminphp:make:block`](/docs/artisan-commands#adminphpmakeblock) |

Le serveur fournit aussi un prompt `create-module`, qui guide l’assistant de la première question jusqu’à la page qui affiche les contenus.

### Créer un module

Décrivez ce que le module doit contenir, et ce qu’il ne doit pas avoir :

> Crée un module Témoignages : le nom de la personne, son entreprise (facultative), une citation traduisible et une photo. Publiable, avec brouillons et corbeille, sans page sur le site.

L’assistant génère les fichiers, puis complète la migration, le modèle et le formulaire. Relisez-les, puis lancez la migration :

```bash
php artisan migrate
```

> [!NOTE]
> Un module publiable est généré avec un titre et une adresse (`slug`). Précisez-le si vos contenus n’ont pas leur propre page, pour que l’assistant les retire. Le serveur ne voit un nouveau module qu’après un redémarrage : reconnectez-le avant de demander à l’assistant de vérifier son travail.

### Laravel Boost

AdminPHP fournit des consignes et un skill `adminphp-development` pour [Laravel Boost](https://github.com/laravel/boost). Ils apprennent à votre assistant de code à déclarer les modules, les champs et les blocs, et à afficher leurs contenus sur le site. Boost les installe avec les autres :

```bash
php artisan boost:install
```

## Configuration

La clé `mcp` de `config/adminphp.php` règle les deux serveurs : les désactiver, changer l’adresse ou limiter le nombre de requêtes. Voir [Configuration](/docs/configuration#assistants-ia).
