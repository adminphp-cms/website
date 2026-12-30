# Double authentification

- [Introduction](#introduction)
- [Avant de commencer](#avant-de-commencer)
- [L’activer](#lactiver)
- [Se connecter avec un code](#se-connecter-avec-un-code)
- [Changer de téléphone ou la désactiver](#changer-de-telephone-ou-la-desactiver)
- [Un téléphone perdu](#un-telephone-perdu)
- [La rendre obligatoire](#la-rendre-obligatoire)
- [Les clés d’accès des assistants IA](#les-cles-dacces-des-assistants-ia)
- [La clé de l’application](#la-cle-de-lapplication)
- [Dans vos tests](#dans-vos-tests)

## Introduction

Avec la double authentification, l’admin demande un code du téléphone de l’utilisateur après son mot de passe : un mot de passe volé ne suffit plus pour entrer. Chaque utilisateur l’active pour son propre compte, et un site peut [la rendre obligatoire](#la-rendre-obligatoire).

Les codes viennent d’une application comme 1Password, Google Authenticator ou Microsoft Authenticator. Rien n’est envoyé par SMS.

## Avant de commencer

La double authentification est arrivée avec AdminPHP 0.4, avec quatre nouvelles colonnes dans la table des utilisateurs. Sur un site installé avant, publiez et lancez la migration :

```bash
php artisan adminphp:install --migrate
```

Tant qu’elle n’a pas été lancée, tout le monde se connecte avec son seul mot de passe. Voir le [Guide de mise à jour](/docs/upgrade).

## L’activer

Sur la page « Mon compte », dans la carte « Double authentification » :

1. cliquez sur « Activer » et confirmez votre mot de passe ;
2. scannez le QR code avec votre application, ou ajoutez-y un compte avec la clé affichée en dessous ;
3. entrez le code qu’affiche l’application ;
4. gardez les 8 codes de secours en lieu sûr, ailleurs que sur ce téléphone.

> [!WARNING]
> Les codes de secours ne sont affichés qu’une fois. « Nouveaux codes de secours » en crée 8 autres, et les anciens ne fonctionnent plus.

L’activation déconnecte l’utilisateur de ses autres navigateurs. Il peut aussi révoquer ses [clés d’accès](/docs/mcp) à ce moment-là.

## Se connecter avec un code

Après le mot de passe, l’admin demande le code à 6 chiffres de l’application, ou un des codes de secours. La même étape suit une [réinitialisation du mot de passe](/docs/users#connexion-et-mot-de-passe-oublie), et la fenêtre qui redemande le mot de passe quand une session expire.

- Chaque code ne sert qu’une fois, codes de secours compris.
- Le code doit suivre le mot de passe dans les 10 minutes.
- Après cinq codes faux, l’utilisateur attend jusqu’à 5 minutes, quel que soit le navigateur.
- « Rester connecté » évite de retaper un code sur le même navigateur.

Un e-mail prévient l’utilisateur quand la double authentification est activée, passée sur un autre téléphone, désactivée ou réinitialisée, et quand un code de secours a servi.

## Changer de téléphone ou la désactiver

Dans la même carte, « Changer de téléphone » fait passer les codes sur un autre téléphone. Il faut le mot de passe et un code de l’ancien téléphone, ou un code de secours. L’ancien téléphone fonctionne jusqu’à la fin du changement ; l’utilisateur reçoit alors 8 nouveaux codes de secours.

« Désactiver » revient à la connexion avec le seul mot de passe. Le bouton n’est pas proposé quand le site exige la double authentification.

## Un téléphone perdu

Un utilisateur qui a perdu son téléphone se connecte avec un code de secours, puis passe par « Changer de téléphone ».

S’il n’a plus non plus ses codes de secours, un administrateur ouvre l’utilisateur depuis la [page « Utilisateurs »](/docs/users#la-page-utilisateurs) et clique sur « Réinitialiser », en confirmant avec son propre mot de passe. Le badge « 2FA » de la liste montre qui utilise la double authentification. L’utilisateur se connecte alors avec son mot de passe, et peut la réactiver.

> [!WARNING]
> Avant de la réinitialiser, vérifiez que la demande vient bien de cette personne : c’est exactement ce que demanderait quelqu’un qui a volé un mot de passe.

Quand aucun administrateur ne peut se connecter, réinitialisez le compte en ligne de commande :

```bash
php artisan adminphp:two-factor:reset claire@atelier-morel.fr
```

## La rendre obligatoire

Par défaut, chacun choisit. Pour exiger la double authentification, réglez `ADMINPHP_2FA_REQUIRED` dans votre `.env`, ou `two_factor.required` dans `config/adminphp.php` :

```dotenv
ADMINPHP_2FA_REQUIRED=admin
```

| Valeur | Qui doit l’activer |
| --- | --- |
| `false` (par défaut) | Personne |
| `admin` | Les administrateurs |
| `true` | Tout le monde |

Toute autre valeur l’exige de tout le monde, plutôt que d’être ignorée.

Un utilisateur qui ne l’a pas encore activée n’accède, une fois connecté, qu’à la page qui permet de le faire, puis continue vers la page qu’il demandait. L’API refuse tout le reste avec une erreur `403`.

> [!WARNING]
> Lancez la migration avant de la rendre obligatoire. Sans ses colonnes, personne ne peut activer la double authentification, et les utilisateurs concernés seraient bloqués dehors.

## Les clés d’accès des assistants IA

Un [assistant IA](/docs/mcp) travaille avec une clé d’accès, sans code. C’est pourquoi créer une clé dans « Mon compte » en demande un, quand l’utilisateur a la double authentification.

Quand le site exige la double authentification d’un utilisateur, ses clés sont refusées avec une erreur `403` tant qu’il ne l’a pas activée. `adminphp:token` lui crée quand même une clé, avec un avertissement.

## La clé de l’application

Le secret partagé avec le téléphone est chiffré avec l’`APP_KEY` de votre application. Si vous changez cette clé, gardez l’ancienne dans `APP_PREVIOUS_KEYS` :

```dotenv
APP_KEY=base64:nouvelle-cle
APP_PREVIOUS_KEYS=base64:ancienne-cle
```

Sinon, les codes ne peuvent plus être vérifiés, et il faut réinitialiser chaque utilisateur en ligne de commande.

## Dans vos tests

La factory des utilisateurs de l’admin a un état `withTwoFactor()` :

```php
use AdminPhp\Models\User;

$user = User::factory()->withTwoFactor()->create();

$user->hasTwoFactor(); // true
```

Voir [Tester votre site](/docs/testing).
