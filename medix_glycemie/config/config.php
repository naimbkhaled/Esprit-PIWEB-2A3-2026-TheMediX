<?php
// Configuration WAMP64 par défaut (root, sans mot de passe)
return [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'db'   => 'medix_glycemie',
    'subtitle' => 'Suivi glycémique',
    'front_nav' => [
        'Mes carnets'    => '?c=carnet',
        'Nouveau carnet' => '?c=carnet&a=create',
    ],
    'back_nav' => [
        'Statistiques' => '?c=stat',
        'Carnets'      => '?c=carnet',
        'Mesures'      => '?c=mesure',
    ],
];
