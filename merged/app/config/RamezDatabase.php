<?php
// Configuration WAMP64 par défaut (root, sans mot de passe)
return [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'db'   => 'medix_glycemie',
    'subtitle' => 'Suivi glycémique',
    'front_nav' => [
        'Mes carnets'    => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=index&c=carnet',
        'Nouveau carnet' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=create&c=carnet&a=create',
    ],
    'back_nav' => [
        'Statistiques' => 'index.php?page=ramez_glycimie&controller=backstat&action=index&c=stat',
        'Carnets'      => 'index.php?page=ramez_glycimie&controller=backcarnet&action=index&c=carnet',
        'Mesures'      => 'index.php?page=ramez_glycimie&controller=backmesure&action=index&c=mesure',
    ],
];
