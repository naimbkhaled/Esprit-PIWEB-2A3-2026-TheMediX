<?php

declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;

abstract class Model
{
    private static ?PDO $pdo = null;

    protected function db(): PDO
    {
        if (self::$pdo === null) {
            $cfg = appConfig()['db'];
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['name'],
                $cfg['charset']
            );

            try {
                self::$pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
            } catch (PDOException $e) {
                if ((int) $e->getCode() === 1049 || str_contains($e->getMessage(), '1049')) {
                    $this->bootstrapDatabase($cfg, $options);
                    self::$pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
                } else {
                    throw $e;
                }
            }
        }
        return self::$pdo;
    }

    private function bootstrapDatabase(array $cfg, array $options): void
    {
        $baseDsn = sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['charset']
        );
        $setupPdo = new PDO($baseDsn, $cfg['user'], $cfg['pass'], $options);

        $files = [
            __DIR__ . '/../../database/schema.sql',
            __DIR__ . '/../../database/seed.sql',
        ];
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $sql = (string) file_get_contents($file);
            $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
            foreach ($statements as $statement) {
                $stmt = trim($statement);
                if ($stmt !== '') {
                    $setupPdo->exec($stmt);
                }
            }
        }
    }
}
