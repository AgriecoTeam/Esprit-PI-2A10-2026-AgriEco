<?php
return [
    'fenetre_mois' => 12,
    'seuils' => [
        'A' => 1.0,
        'B' => 3.0,
        'C' => 6.0,
        'D' => 10.0,
    ],
    'upload' => [
        'max_octets' => 2 * 1024 * 1024,
        'mimes' => [
            'application/pdf' => 'pdf',
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
        ],
        'dossier' => __DIR__ . '/../uploads/justificatifs',
    ],
];
