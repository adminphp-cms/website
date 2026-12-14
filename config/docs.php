<?php

/*
|--------------------------------------------------------------------------
| Documentation
|--------------------------------------------------------------------------
|
| The pages of /docs, by section, in the order of the menu: slug => title.
| Each page is the Markdown file resources/docs/{slug}.md.
|
*/

return [

    // The page /docs opens, as Laravel's documentation opens on its installation guide.
    'start' => 'installation',

    'sections' => [
        'Prologue' => [
            'mise-a-jour' => 'Guide de mise à jour',
            'contribution' => 'Guide de contribution',
        ],
        'Démarrer' => [
            'installation' => 'Installation',
            'configuration' => 'Configuration',
            'structure' => 'Structure du projet',
            'premier-module' => 'Premier module',
        ],
        'Les bases' => [
            'modules' => 'Modules',
            'formulaires' => 'Formulaires',
            'champs' => 'Champs',
            'validation' => 'Validation',
            'champs-conditionnels' => 'Champs conditionnels',
            'listes' => 'Listes',
        ],
        'Contenus' => [
            'publication' => 'Publication',
            'brouillons-et-versions' => 'Brouillons et versions',
            'apercu' => 'Aperçu',
            'traductions' => 'Traductions',
            'relations' => 'Liens entre contenus',
            'arborescences' => 'Ordre et arborescences',
            'pages-uniques' => 'Pages uniques',
            'blocs' => 'Blocs',
        ],
        'Médias' => [
            'mediatheque' => 'Médiathèque',
            'images' => 'Images responsives',
            'point-focal' => 'Point focal',
            'documents' => 'Documents',
        ],
        'Sur le site' => [
            'affichage' => 'Afficher les contenus',
            'texte-riche' => 'Texte riche',
            'reglages' => 'Réglages',
        ],
        'Administration' => [
            'utilisateurs' => 'Utilisateurs et rôles',
            'verrous' => 'Verrous d’édition',
            'tableau-de-bord' => 'Tableau de bord',
            'langue' => 'Langue de l’admin',
        ],
        'Référence' => [
            'commandes' => 'Commandes Artisan',
            'tests' => 'Tester votre site',
            'deploiement' => 'Déploiement',
        ],
    ],

    'edit_url' => 'https://github.com/adminphp-cms/website/edit/main/resources/docs/%s.md',
];
