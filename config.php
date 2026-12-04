<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('MEDIX_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('MEDIX_DB_PORT') ?: '3306',
        'name' => getenv('MEDIX_DB_NAME') ?: 'medix',
        'user' => getenv('MEDIX_DB_USER') ?: 'root',
        'pass' => getenv('MEDIX_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'Medix',
        'team' => 'The Medix',
        'session_lifetime' => 3600,
    ],
];
