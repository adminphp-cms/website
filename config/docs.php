<?php

/*
|--------------------------------------------------------------------------
| Documentation
|--------------------------------------------------------------------------
|
| The pages of /docs, by section, in the order of the menu: slug => title by language.
| Each page is the Markdown file resources/docs/{locale}/{slug}.md, with the same slug in
| every language, so a page can link to its translation.
|
*/

return [

    // The languages of the documentation, the first one being the default, with the words of its interface.
    'locales' => [
        'en' => [
            'name' => 'English',
            'documentation' => 'Documentation',
            'menu' => 'Menu',
            'neighbours' => 'Previous and next pages',
            'previous' => 'Previous',
            'next' => 'Next',
            'edit' => 'Suggest a fix for this page on GitHub',
            'note' => 'Note',
            'warning' => 'Warning',
        ],
        'fr' => [
            'name' => 'Français',
            'documentation' => 'Documentation',
            'menu' => 'Sommaire',
            'neighbours' => 'Pages voisines',
            'previous' => 'Précédent',
            'next' => 'Suivant',
            'edit' => 'Proposer une correction de cette page sur GitHub',
            'note' => 'Note',
            'warning' => 'Attention',
        ],
    ],

    // The page /docs opens, as Laravel's documentation opens on its installation guide.
    'start' => 'installation',

    'sections' => [
        [
            'title' => ['en' => 'Prologue', 'fr' => 'Prologue'],
            'pages' => [
                'upgrade' => ['en' => 'Upgrade Guide', 'fr' => 'Guide de mise à jour'],
                'contributions' => ['en' => 'Contribution Guide', 'fr' => 'Guide de contribution'],
            ],
        ],
        [
            'title' => ['en' => 'Getting Started', 'fr' => 'Démarrer'],
            'pages' => [
                'installation' => ['en' => 'Installation', 'fr' => 'Installation'],
                'configuration' => ['en' => 'Configuration', 'fr' => 'Configuration'],
                'structure' => ['en' => 'Directory Structure', 'fr' => 'Structure du projet'],
                'first-module' => ['en' => 'Your First Module', 'fr' => 'Premier module'],
            ],
        ],
        [
            'title' => ['en' => 'The Basics', 'fr' => 'Les bases'],
            'pages' => [
                'modules' => ['en' => 'Modules', 'fr' => 'Modules'],
                'forms' => ['en' => 'Forms', 'fr' => 'Formulaires'],
                'fields' => ['en' => 'Fields', 'fr' => 'Champs'],
                'validation' => ['en' => 'Validation', 'fr' => 'Validation'],
                'conditional-fields' => ['en' => 'Conditional Fields', 'fr' => 'Champs conditionnels'],
                'listings' => ['en' => 'Listings', 'fr' => 'Listes'],
            ],
        ],
        [
            'title' => ['en' => 'Content', 'fr' => 'Contenus'],
            'pages' => [
                'publishing' => ['en' => 'Publishing', 'fr' => 'Publication'],
                'drafts-and-revisions' => ['en' => 'Drafts and Revisions', 'fr' => 'Brouillons et versions'],
                'preview' => ['en' => 'Preview', 'fr' => 'Aperçu'],
                'translations' => ['en' => 'Translations', 'fr' => 'Traductions'],
                'relations' => ['en' => 'Related Content', 'fr' => 'Liens entre contenus'],
                'trees' => ['en' => 'Ordering and Trees', 'fr' => 'Ordre et arborescences'],
                'singletons' => ['en' => 'Singletons', 'fr' => 'Pages uniques'],
                'blocks' => ['en' => 'Blocks', 'fr' => 'Blocs'],
                'content-from-code' => ['en' => 'Creating Content from Code', 'fr' => 'Créer des contenus par le code'],
            ],
        ],
        [
            'title' => ['en' => 'Media', 'fr' => 'Médias'],
            'pages' => [
                'media-library' => ['en' => 'Media Library', 'fr' => 'Médiathèque'],
                'images' => ['en' => 'Responsive Images', 'fr' => 'Images responsives'],
                'focal-point' => ['en' => 'Focal Point', 'fr' => 'Point focal'],
                'documents' => ['en' => 'Documents', 'fr' => 'Documents'],
            ],
        ],
        [
            'title' => ['en' => 'On Your Site', 'fr' => 'Sur le site'],
            'pages' => [
                'displaying-content' => ['en' => 'Displaying Content', 'fr' => 'Afficher les contenus'],
                'rich-text' => ['en' => 'Rich Text', 'fr' => 'Texte riche'],
                'settings' => ['en' => 'Settings', 'fr' => 'Réglages'],
            ],
        ],
        [
            'title' => ['en' => 'Administration', 'fr' => 'Administration'],
            'pages' => [
                'users' => ['en' => 'Users and Roles', 'fr' => 'Utilisateurs et rôles'],
                'two-factor' => ['en' => 'Two-Factor Authentication', 'fr' => 'Double authentification'],
                'locks' => ['en' => 'Edit Locks', 'fr' => 'Verrous d’édition'],
                'dashboard' => ['en' => 'Dashboard', 'fr' => 'Tableau de bord'],
                'mcp' => ['en' => 'AI Assistants (MCP)', 'fr' => 'Assistants IA (MCP)'],
                'admin-language' => ['en' => 'Admin Language', 'fr' => 'Langue de l’admin'],
            ],
        ],
        [
            'title' => ['en' => 'Reference', 'fr' => 'Référence'],
            'pages' => [
                'artisan-commands' => ['en' => 'Artisan Commands', 'fr' => 'Commandes Artisan'],
                'testing' => ['en' => 'Testing Your Site', 'fr' => 'Tester votre site'],
                'deployment' => ['en' => 'Deployment', 'fr' => 'Déploiement'],
            ],
        ],
    ],

    // Where to edit a page: its language, then its slug.
    'edit_url' => 'https://github.com/adminphp-cms/website/edit/main/resources/docs/%s/%s.md',
];
