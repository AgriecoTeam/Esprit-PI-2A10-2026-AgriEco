<?php
return [
    'roles' => ['client', 'agriculteur', 'association', 'admin'],

    'home' => [
        'client'      => 'catalogue',
        'agriculteur' => 'espace_agriculteur',
        'association' => 'don_list',
        'admin'       => 'admin',
    ],

    'public' => [
        'home', 'login', 'register', 'logout',
        'catalogue', 'produit_voir',
        'products', 'product_show', 'categories',
        'events', 'events_archive', 'events_show',
        'feed', 'post', 'groups', 'group', 'profile', 'followers', 'following',
    ],

    'rules' => [
        'admin'                => ['admin'],
        'admin_*'              => ['admin'],
        'moderation_*'         => ['admin'],
        'report_status'        => ['admin'],
        'report_not_spam'      => ['admin'],
        'report_delete'        => ['admin'],
        'users'                => ['admin'],
        'users_*'              => ['admin'],
        'update_access'        => ['admin'],

        'dashboard'            => ['*'],
        'profil'               => ['*'],
        'profile_edit'         => ['*'],
        'update_profile'       => ['*'],
        'follow_toggle'        => ['*'],
        'post_create'          => ['*'],
        'post_react'           => ['*'],
        'post_comment'         => ['*'],
        'comment_edit'         => ['*'],
        'comment_delete'       => ['*'],
        'post_share'           => ['*'],
        'share_remove'         => ['*'],
        'post_delete'          => ['*'],
        'chat'                 => ['*'],
        'chat_*'               => ['*'],
        'report_submit'        => ['*'],
        'group_create'         => ['client', 'agriculteur', 'association'],
        'group_join'           => ['*'],
        'group_leave'          => ['*'],
        'group_invite'         => ['*'],
        'group_invite_respond' => ['*'],

        'my_registrations'     => ['*'],
        'events_join'          => ['*'],
        'events_leave'         => ['*'],
        'my_events'            => ['agriculteur'],
        'events_create'        => ['agriculteur'],
        'events_store'         => ['agriculteur'],
        'events_edit'          => ['agriculteur', 'admin'],
        'events_update'        => ['agriculteur', 'admin'],
        'events_cancel'        => ['agriculteur'],
        'events_delete'        => ['agriculteur', 'admin'],

        'espace_agriculteur'   => ['agriculteur'],
        'exploitation_*'       => ['agriculteur'],
        'parcelle_*'           => ['agriculteur'],

        'culture_*'            => ['agriculteur'],
        'recolte_*'            => ['agriculteur'],

        'irrigation_*'         => ['agriculteur'],

        'traitement_*'         => ['agriculteur'],
        'score_*'              => ['agriculteur'],

        'produit_add'          => ['agriculteur', 'admin'],
        'produit_edit'         => ['agriculteur', 'admin'],
        'produit_delete'       => ['agriculteur', 'admin'],
        'produit_list'         => ['agriculteur', 'admin'],

        'product_create'       => ['agriculteur', 'admin'],
        'product_edit'         => ['agriculteur', 'admin'],
        'product_delete'       => ['agriculteur', 'admin'],

        'category_create'      => ['admin'],
        'category_delete'      => ['admin'],

        'cart_add'             => ['client', 'agriculteur', 'association', 'admin'],
        'place_command'        => ['client', 'agriculteur', 'association', 'admin'],
        'product_eco_rate'     => ['client', 'agriculteur', 'association', 'admin'],

        'commande_*'           => ['client'],
        'avis_*'               => ['client'],

        'don_propose'          => ['agriculteur'],
        'don_suivi'            => ['agriculteur'],
        'don_*'                => ['association'],
    ],

    'menu' => [
        'visiteur'    => [['Feed', 'feed'], ['Groups', 'groups'], ['Catalogue', 'catalogue'], ['Events', 'events']],
        'client'      => [['Feed', 'feed'], ['Groups', 'groups'], ['Catalogue', 'catalogue'], ['Events', 'events'], ['Messages', 'chat'], ['Mon espace', 'dashboard']],
        'agriculteur' => [['Feed', 'feed'], ['Groups', 'groups'], ['Catalogue', 'catalogue'], ['Events', 'events'], ['Exploitation', 'exploitation_list'], ['Messages', 'chat'], ['Mon espace', 'dashboard']],
        'association' => [['Feed', 'feed'], ['Groups', 'groups'], ['Events', 'events'], ['Dons disponibles', 'don_list'], ['Messages', 'chat'], ['Mon espace', 'dashboard']],
        'admin'       => [['Feed', 'feed'], ['Groups', 'groups'], ['Catalogue', 'catalogue'], ['Events', 'events'], ['Backoffice', 'admin']],
    ],

    'menu_admin' => [
        'overview'    => ['Overview', 'admin'],
        'calendar'    => ['Calendar', 'admin_calendar'],
        'money'       => ['Money', 'admin_money'],
        'users'       => ['Users', 'users'],
        'events_mod'  => ['Events Moderation', 'admin_events'],
        'content_mod' => ['Content Moderation', 'admin_moderation'],
        'reports'     => ['Reports & Spam', 'admin_reports'],
        'farms'       => ['Farms', 'admin_exploitations'],
        'parcels'     => ['Parcels', 'admin_parcelles'],
    ],
];
