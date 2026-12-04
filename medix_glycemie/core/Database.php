<?php
class Database {
    private static $pdo;
    static function get() {
        if (!self::$pdo) {
            self::$pdo = new PDO(
                'mysql:host=' . cfg('host') . ';dbname=' . cfg('db') . ';charset=utf8mb4', cfg('user'), cfg('pass'),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        }
        return self::$pdo;
    }
}
