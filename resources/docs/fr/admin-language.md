# Langue de l’admin

- [Introduction](#introduction)
- [Choisir la langue](#choisir-la-langue)
- [Ce qui est traduit](#ce-qui-est-traduit)
- [Changer un texte](#changer-un-texte)
- [Ajouter une langue](#ajouter-une-langue)
- [Langues des contenus](#langues-des-contenus)

## Introduction

L’admin est livrée en anglais et en français. Sa langue, celle que lisent les éditeurs, est indépendante des langues des contenus, celles que lit le public : une équipe francophone peut éditer un site en allemand et en italien.

## Choisir la langue

L’admin parle la langue de l’application (`APP_LOCALE`), sauf si `ADMINPHP_LOCALE` en fixe une autre :

```dotenv
ADMINPHP_LOCALE=fr
```

C’est la clé `locale` de `config/adminphp.php` :

```php
'locale' => env('ADMINPHP_LOCALE'),
```

La langue vaut pour toute l’admin et pour tous ses utilisateurs.

## Ce qui est traduit

Les fichiers de traduction du package couvrent :

- les écrans de l’admin : menus, boutons, listes, formulaires, médiathèque, tableau de bord ;
- les messages de l’API : refus, erreurs, confirmations ;
- les e-mails d’invitation et de réinitialisation du mot de passe ;
- les messages des commandes Artisan.

Ce que vous écrivez vous-même reste tel quel : libellés des champs (`label()`), titres des modules et des blocs, aides (`note()`), messages de validation personnalisés. Écrivez-les dans la langue de votre équipe.

> [!NOTE]
> Les erreurs de validation standard (« Le champ Titre est obligatoire ») viennent des traductions de Laravel, dans la langue de l’application. Installez les traductions de Laravel dans votre langue (`lang/fr/validation.php`) pour les avoir en français.

## Changer un texte

Publiez les fichiers de traduction :

```bash
php artisan vendor:publish --tag=adminphp-lang
```

Ils arrivent dans `lang/vendor/adminphp/{langue}`, un fichier par partie de l’admin (`common.php`, `form.php`, `listing.php`, `media.php`…). Changez une ligne : elle remplace celle du package.

```php
// lang/vendor/adminphp/fr/form.php
return [
    // …
    'new_item' => 'Nouvelle fiche',
];
```

Gardez seulement les lignes que vous changez si vous voulez profiter des corrections des versions suivantes pour les autres.

## Ajouter une langue

Copiez le dossier anglais publié sous le code de la langue, traduisez-le, et choisissez cette langue :

```bash
cp -R lang/vendor/adminphp/en lang/vendor/adminphp/de
```

```dotenv
ADMINPHP_LOCALE=de
```

Une ligne qui manque s’affiche en anglais dans l’admin. Une traduction complète est la bienvenue dans le package : voir le [guide de contribution](/docs/contributions).

## Langues des contenus

Les langues dans lesquelles les contenus se traduisent sont un autre réglage, `locales` dans `config/adminphp.php`. Voir [Traductions](/docs/translations).
