<?php
class RamezDatabase {
    private static $pdo;
    static function get() {
        if (!self::$pdo) {
            self::$pdo = new PDO(
                'mysql:host=' . ramez_glycimie_cfg('host') . ';dbname=' . ramez_glycimie_cfg('db') . ';charset=utf8mb4', ramez_glycimie_cfg('user'), ramez_glycimie_cfg('pass'),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        }
        return self::$pdo;
    }
}
