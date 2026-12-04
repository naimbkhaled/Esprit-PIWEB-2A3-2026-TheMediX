<?php
/* Configuration de l'application (XAMPP : utilisateur root, mot de passe vide par défaut) */
return [
  'db' => [
    'host'    => 'localhost',
    'port'    => 3306,
    'name'    => 'medix',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
  ],
  'timezone' => 'Africa/Tunis',
  'debug'    => true,      // mettre false en production
];
