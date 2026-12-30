# Utilisateurs et rôles

- [Introduction](#introduction)
- [Des utilisateurs à part](#des-utilisateurs-a-part)
    - [Le garde adminphp](#le-garde-adminphp)
    - [La table des utilisateurs](#la-table-des-utilisateurs)
- [Rôles et capacités](#roles-et-capacites)
    - [Administrateur et éditeur](#administrateur-et-editeur)
    - [Les capacités MANAGE_USERS et MANAGE_SETTINGS](#les-capacites-manage-users-et-manage-settings)
- [Créer un utilisateur en ligne de commande](#creer-un-utilisateur-en-ligne-de-commande)
- [La page Utilisateurs](#la-page-utilisateurs)
    - [Inviter un utilisateur](#inviter-un-utilisateur)
    - [Expiration des invitations](#expiration-des-invitations)
    - [Modifier un utilisateur](#modifier-un-utilisateur)
    - [Désactiver un utilisateur](#desactiver-un-utilisateur)
- [Connexion et mot de passe oublié](#connexion-et-mot-de-passe-oublie)
- [La page Mon compte](#la-page-mon-compte)
- [Restreindre l’accès à l’admin](#restreindre-lacces-a-ladmin)
- [Les e-mails](#les-e-mails)
    - [Changer les textes](#changer-les-textes)
    - [Changer la mise en page](#changer-la-mise-en-page)
- [Utilisateurs dans votre code](#utilisateurs-dans-votre-code)

## Introduction

Les personnes qui travaillent dans l’admin sont des utilisateurs AdminPHP, distincts des utilisateurs de votre site. Chacun a un rôle : les administrateurs gèrent aussi les autres utilisateurs et les [réglages](/docs/settings), les éditeurs travaillent sur les contenus.

Le premier administrateur se crée en ligne de commande. Les suivants sont invités par e-mail depuis la page « Utilisateurs » de l’admin, et choisissent eux-mêmes leur mot de passe.

## Des utilisateurs à part

### Le garde adminphp

Les utilisateurs de l’admin se connectent avec leur propre garde de session, `adminphp`, et leur propre fournisseur, `adminphp_users`. Un visiteur connecté à votre site avec le garde `web` n’a donc aucun accès à l’admin, et un éditeur connecté à l’admin n’est pas connecté sur le site.

AdminPHP ajoute ce garde à la configuration `auth` au démarrage, sauf si votre application définit déjà un garde de ce nom. Le nom se change dans `config/adminphp.php` :

```php
'guard' => 'adminphp',
```

Pour obtenir le garde ou l’utilisateur connecté, passez par `AdminPhp` plutôt que d’écrire le nom du garde :

```php
use AdminPhp\AdminPhp;

$adminPhp = app(AdminPhp::class);

$adminPhp->guardName(); // "adminphp"
$adminPhp->guard();     // Le garde de session
$adminPhp->user();      // L’utilisateur AdminPHP connecté, ou null
```

### La table des utilisateurs

Les utilisateurs vivent dans la table `adminphp_users` (avec le préfixe `table_prefix` de la configuration), modèle `AdminPhp\Models\User`. Ses colonnes :

| Colonne | Contenu |
| --- | --- |
| `id` | Identifiant ULID |
| `name` | Nom affiché dans l’admin et dans l’historique des versions |
| `email` | Adresse de connexion, unique |
| `password` | Mot de passe haché, `null` tant qu’un invité ne l’a pas choisi |
| `role` | `admin` ou `editor` (enum `AdminPhp\Enums\UserRole`) |
| `remember_token` | Jeton de « Rester connecté » |
| `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_last_step`, `two_factor_enabled_at` | [Double authentification](/docs/two-factor) : le secret et les codes de secours sont chiffrés |
| `last_login_at` | Dernière connexion |
| `deactivated_at` | Date de désactivation, `null` pour un compte actif |

Les jetons des liens « mot de passe oublié » et des invitations sont rangés dans la table `adminphp_password_reset_tokens`.

## Rôles et capacités

### Administrateur et éditeur

L’enum `AdminPhp\Enums\UserRole` a deux cas :

| Rôle | Valeur | Ce qu’il peut faire |
| --- | --- | --- |
| `UserRole::Editor` | `editor` | Crée, modifie, publie et supprime les contenus de tous les modules, gère la médiathèque, modifie son propre compte |
| `UserRole::Admin` | `admin` | Tout ce que fait un éditeur, plus les pages « Utilisateurs » et « Réglages » |

Un éditeur ne voit pas les liens « Utilisateurs » et « Réglages » dans le menu, et l’API lui répond `403` s’il appelle leurs adresses. Il n’y a pas de droits par module : tous les utilisateurs ont accès à tous les contenus.

`label()` donne le nom du rôle dans la [langue de l’admin](/docs/admin-language) (« Administrateur », « Éditeur ») :

```php
use AdminPhp\Enums\UserRole;

UserRole::Editor->label(); // "Éditeur"
```

### Les capacités MANAGE_USERS et MANAGE_SETTINGS

AdminPHP déclare deux capacités (*gates*) Laravel, dont les noms sont des constantes de `AdminPhp` :

| Constante | Nom | Accordée à |
| --- | --- | --- |
| `AdminPhp::MANAGE_USERS` | `adminphp.manage-users` | Un administrateur actif |
| `AdminPhp::MANAGE_SETTINGS` | `adminphp.manage-settings` | Un administrateur actif |

Elles protègent les routes de l’API des utilisateurs et des réglages. Dans votre propre code, passez l’utilisateur de l’admin à `Gate::forUser()`, car le garde par défaut de vos routes est celui du site :

```php
use AdminPhp\AdminPhp;
use Illuminate\Support\Facades\Gate;

$adminPhp = app(AdminPhp::class);

if (Gate::forUser($adminPhp->user())->allows(AdminPhp::MANAGE_SETTINGS)) {
    // ...
}
```

Le modèle répond aussi directement :

```php
$user->isAdmin();   // Rôle administrateur
$user->isActive();  // Pas désactivé
```

## Créer un utilisateur en ligne de commande

La commande `adminphp:user` crée un utilisateur. Sans argument, elle demande l’e-mail, le nom et le mot de passe (8 caractères minimum, sauf dans l’environnement `local`, où tout mot de passe convient). Un nouvel utilisateur est administrateur par défaut :

```bash
php artisan adminphp:user
```

L’e-mail se donne en argument, le reste en options :

```bash
php artisan adminphp:user claire@atelier-morel.fr --name="Claire Morel" --password="un-long-mot-de-passe"
php artisan adminphp:user paul@atelier-morel.fr --name="Paul" --role=editor
```

| Argument ou option | Description |
| --- | --- |
| `email` | E-mail de l’utilisateur à créer, ou dont changer le mot de passe |
| `--name` | Nom affiché dans l’admin |
| `--password` | Mot de passe, demandé s’il manque |
| `--role` | `admin` (par défaut pour un nouvel utilisateur) ou `editor` |

Avec l’e-mail d’un utilisateur existant, la commande change son mot de passe, et son nom ou son rôle si vous les donnez. C’est la solution quand le dernier administrateur a perdu son mot de passe et ne reçoit pas les e-mails :

```bash
php artisan adminphp:user claire@atelier-morel.fr --password="nouveau-mot-de-passe"
```

> [!WARNING]
> La commande ne réactive pas un compte désactivé : réactivez-le depuis la page « Utilisateurs ».

## La page Utilisateurs

Les administrateurs gèrent les autres utilisateurs depuis « Administration » › « Utilisateurs ». La liste montre le nom, l’e-mail, le rôle, le statut (« Actif », « Invitation envoyée » ou « Désactivé ») et la dernière connexion de chacun, avec un champ de recherche. Votre propre ligne porte le badge « Vous », et un badge « 2FA » signale les utilisateurs de la [double authentification](/docs/two-factor).

### Inviter un utilisateur

Le bouton « Inviter » ouvre un formulaire : nom, e-mail et rôle. « Envoyer l’invitation » crée le compte, sans mot de passe, et envoie à la personne un e-mail avec un lien « Choisir mon mot de passe ». L’e-mail est mis en minuscules, et une adresse qui a déjà un compte est refusée.

Le lien mène à la page « Bienvenue » de l’admin, où la personne choisit son mot de passe. Elle est alors connectée. Tant qu’elle ne l’a pas fait, son statut reste « Invitation envoyée » et elle ne peut pas se connecter.

Dans le formulaire d’un utilisateur invité, « Renvoyer l’invitation » envoie un nouveau lien, qui remplace le précédent.

### Expiration des invitations

Un lien d’invitation reste valable 7 jours, un lien « mot de passe oublié » 60 minutes. Les deux durées se règlent en minutes dans `config/adminphp.php` :

```php
'passwords' => [
    'reset_expire' => 60,
    'invitation_expire' => 60 * 24 * 7,
],
```

L’e-mail d’invitation indique la durée en jours. Un lien expiré affiche « Ce lien n’est plus valable. Demandez-en un nouveau. » : un administrateur renvoie alors l’invitation.

> [!NOTE]
> Ces durées sont lues au démarrage, quand AdminPHP déclare ses deux *password brokers*, `adminphp_users` et `adminphp_invitations` (constantes `AdminPhp::PASSWORD_BROKER` et `AdminPhp::INVITATION_BROKER`). Si votre configuration `auth.passwords` définit déjà un broker de ce nom, c’est le vôtre qui s’applique.

### Modifier un utilisateur

Cliquez sur un utilisateur pour changer son nom, son e-mail ou son rôle. Personne ne peut changer son propre rôle : un administrateur ne peut pas se retirer ses droits par erreur.

Pour un utilisateur qui a perdu son téléphone et ses codes de secours, « Réinitialiser » désactive sa [double authentification](/docs/two-factor#un-telephone-perdu). Votre propre mot de passe vous est demandé.

Il n’y a pas de suppression d’utilisateur : un compte qui ne doit plus servir se désactive. Ainsi, son nom reste attaché aux versions et aux médias qu’il a créés.

### Désactiver un utilisateur

« Désactiver » coupe l’accès d’un utilisateur, sans toucher à ce qu’il a fait :

- il ne peut plus se connecter ;
- s’il est connecté, il est déconnecté à sa requête suivante (l’API répond `401`) ;
- ses cookies « Rester connecté » ne valent plus rien ;
- il ne reçoit plus de lien « mot de passe oublié », et un lien déjà reçu est refusé.

Personne ne peut se désactiver lui-même. « Réactiver » rend l’accès, avec le même mot de passe.

## Connexion et mot de passe oublié

La page de connexion demande l’e-mail et le mot de passe, avec une case « Rester connecté ». Après cinq essais manqués pour un même e-mail depuis une même adresse IP, elle fait patienter.

Le lien « Mot de passe oublié ? » envoie un e-mail avec un lien pour choisir un nouveau mot de passe. La réponse est la même que l’adresse ait un compte ou non, pour ne pas révéler qui a accès à l’admin. Choisir le nouveau mot de passe connecte l’utilisateur, et invalide les cookies « Rester connecté » de ses autres navigateurs.

Les utilisateurs de la [double authentification](/docs/two-factor) entrent ensuite un code, après le mot de passe comme après en avoir choisi un nouveau.

Quand une session expire pendant que quelqu’un écrit, l’admin redemande le mot de passe par-dessus la page : rien de ce qui était écrit n’est perdu.

Les demandes de lien sont limitées à 5 par minute, les changements de mot de passe à 10 par minute.

## La page Mon compte

Chaque utilisateur, éditeur ou administrateur, gère son propre compte depuis son nom en bas du menu, sur la page « Mon compte » :

- **Profil** : nom et e-mail de connexion. Changer l’e-mail demande le mot de passe actuel.
- **Apparence** : le thème de l’admin, « Système », « Clair » ou « Sombre ». Ce choix est propre au navigateur.
- **Mot de passe** : mot de passe actuel, nouveau mot de passe (8 caractères minimum) et confirmation. Les cookies « Rester connecté » des autres navigateurs ne valent plus rien : ils devront se reconnecter.
- **Double authentification** : un code du téléphone de l’utilisateur après le mot de passe. Voir [Double authentification](/docs/two-factor).
- **Assistants IA** : les clés qui permettent à Claude, Codex ou un autre assistant de travailler avec le compte. Cette carte n’apparaît que si le [serveur MCP](/docs/mcp) est installé.

## Restreindre l’accès à l’admin

Par défaut, tout utilisateur AdminPHP actif et connecté accède à l’admin. `auth()` ajoute votre propre condition, par exemple une plage d’adresses IP ou un réseau d’entreprise. La closure reçoit la requête et rend `true` pour laisser passer :

```php
use AdminPhp\AdminPhp;
use Illuminate\Http\Request;

public function boot(AdminPhp $adminPhp): void
{
    $adminPhp->auth(fn (Request $request): bool => str_starts_with($request->ip(), '10.0.'));
}
```

La condition est vérifiée à chaque requête de l’API d’un utilisateur connecté, après l’authentification. Quand elle rend `false`, l’API répond `403`.

Le chemin de l’admin, son domaine et ses middlewares se règlent aussi dans `config/adminphp.php` (`path`, `domain`, `middleware`) : un domaine à part ou un middleware de votre application est une autre façon de restreindre l’accès.

## Les e-mails

AdminPHP envoie trois sortes d’e-mails, sous forme de notifications Laravel par le canal `mail` :

| Notification | Envoyée quand |
| --- | --- |
| `AdminPhp\Notifications\InvitationNotification` | Un administrateur invite quelqu’un, ou renvoie une invitation |
| `AdminPhp\Notifications\ResetPasswordNotification` | Quelqu’un demande un lien « mot de passe oublié » |
| `AdminPhp\Notifications\TwoFactorNotification` | La double authentification d’un utilisateur change, ou un code de secours a servi |

Ils partent avec la configuration mail de votre application (`MAIL_MAILER`, `MAIL_FROM_ADDRESS`…), et le nom du site dans l’objet de l’invitation vient de `APP_NAME`. Leurs liens mènent à l’admin, à l’adresse de `APP_URL` : vérifiez-la en production.

### Changer les textes

Les textes des e-mails sont dans le fichier de traduction `notifications.php`, dans la [langue de l’admin](/docs/admin-language). Publiez les traductions pour les modifier :

```bash
php artisan vendor:publish --tag=adminphp-lang
```

Puis changez les lignes voulues dans `lang/vendor/adminphp/fr/notifications.php` :

```php
return [
    'greeting' => 'Bonjour :name,',
    'invitation' => [
        'subject' => 'Rejoignez l’équipe de :app',
        'invited_by' => ':inviter vous invite à rejoindre l’administration de :app.',
        'invited' => 'Vous êtes invité à rejoindre l’administration de :app.',
        'action' => 'Choisir mon mot de passe',
        'expires' => 'Ce lien est valable :days jours.',
    ],
    // ...
];
```

Les remplacements disponibles sont `:name` (le destinataire), `:app` (le nom du site), `:inviter` (la personne qui invite), `:days` et `:minutes` (la durée du lien).

### Changer la mise en page

Les e-mails utilisent le gabarit des notifications de Laravel. Publiez-le pour changer leur mise en page, leur logo ou leurs couleurs :

```bash
php artisan vendor:publish --tag=laravel-notifications
php artisan vendor:publish --tag=laravel-mail
```

## Utilisateurs dans votre code

`AdminPhp\Models\User` est un modèle Eloquent ordinaire. Il a une factory, pratique dans vos [tests](/docs/testing) :

```php
use AdminPhp\Models\User;

$admin = User::factory()->create();                     // Administrateur, mot de passe « password »
$editor = User::factory()->editor()->create();
$invited = User::factory()->invited()->create();        // Sans mot de passe
$former = User::factory()->deactivated()->create();
$protected = User::factory()->withTwoFactor()->create(); // Un code lui est demandé
```

Ses méthodes :

| Méthode | Description |
| --- | --- |
| `isAdmin()` | L’utilisateur a le rôle administrateur |
| `isActive()` | L’utilisateur n’est pas désactivé |
| `hasTwoFactor()` | L’utilisateur a activé la double authentification |
| `mustTurnOnTwoFactor()` | Le site l’exige de l’utilisateur, qui ne l’a pas encore activée |
| `hasPendingInvitation()` | L’utilisateur n’a pas encore choisi de mot de passe |
| `deactivate()` | Désactive le compte et invalide ses cookies « Rester connecté » |
| `activate()` | Réactive le compte |
