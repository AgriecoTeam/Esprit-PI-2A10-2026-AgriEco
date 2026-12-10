
<?php

return [
    'roles' => ['client', 'farmer', 'association', 'admin'],

    'home' => [
        'client' => 'catalogue',
        'farmer' => 'espace_agriculteur',
        'association' => 'don_list',
        'admin' => 'admin',
    ],

    'public' => [
        'home', 'login', 'register', 'logout',
        'catalogue', 'produit_voir',
    ],

    'rules' => [
        'admin' => ['admin'],
        'admin_*' => ['admin'],

        'dashboard' => ['*'],
        'profil' => ['*'],

        'espace_agriculteur' => ['farmer'],
        'exploitation_*' => ['farmer'],
        'parcelle_*' => ['farmer'],

        'culture_*' => ['farmer'],
        'recolte_*' => ['farmer'],

        'irrigation_*' => ['farmer'],

        'traitement_*' => ['farmer'],
        'score_*' => ['farmer'],

        'produit_add' => ['farmer'],
        'produit_edit' => ['farmer'],
        'produit_delete' => ['farmer'],
        'produit_list' => ['farmer'],

        'commande_*' => ['client'],
        'avis_*' => ['client'],

        'don_propose' => ['farmer'],
        'don_suivi' => ['farmer'],
        'don_*' => ['association'],

        'addUser' => ['admin'],
        'editUser' => ['admin'],
        'deleteUser' => ['admin'],
    ],

    'menu' => [
        'visiteur' => [
            ['Catalogue', 'catalogue']
        ],

        'client' => [
            ['Catalogue', 'catalogue'],
            ['Mes commandes', 'commande_list'],
            ['Mon espace', 'dashboard']
        ],

        'farmer' => [
            ['Catalogue', 'catalogue'],
            ['Exploitation', 'exploitation_list'],
            ['Cultures', 'culture_list'],
            ['Eau', 'irrigation_list'],
            ['Traitements', 'traitement_list'],
            ['Mes produits', 'produit_list'],
            ['Dons', 'don_suivi']
        ],

        'association' => [
            ['Dons disponibles', 'don_list'],
            ['Mon espace', 'dashboard']
        ],

        'admin' => [
            ['Catalogue', 'catalogue'],
            ['Backoffice', 'admin']
        ],
    ],

    'menu_admin' => [
    'dashboard' => ['Tableau de bord', 'admin'],
    'users' => ['Utilisateurs', 'admin_users'],
    'exploit' => ['Exploitations', 'admin_exploitations'],
    'parcelles' => ['Parcelles', 'admin_parcelles'],
    'cultures' => ['Cultures et récoltes', 'admin_cultures'],
    'eau' => ['Eau', 'admin_eau'],
    'traitements' => ['Traitements', 'admin_traitements'],
    'vente' => ['Vente et avis', 'admin_vente'],
    'dons' => ['Anti-gaspillage', 'admin_dons'],
],
];

