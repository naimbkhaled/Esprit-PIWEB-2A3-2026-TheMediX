<?php
date_default_timezone_set('Africa/Tunis');
function db() {
    static $p;
    if (!$p) {
        $p = new PDO('mysql:host=localhost;dbname=vaccin;charset=utf8mb4', 'root', '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $p->exec("SET time_zone = '" . date('P') . "'");
    }
    return $p;
}
function escLike($s) { return strtr($s, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']); }
