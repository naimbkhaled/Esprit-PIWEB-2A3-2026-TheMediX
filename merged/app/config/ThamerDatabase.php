<?php
date_default_timezone_set('Africa/Tunis');
function thamer_vaccination_db() {
    static $p;
    if (!$p) {
        $p = new PDO('mysql:host=localhost;dbname=vaccin;charset=utf8mb4', 'root', '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $p->exec("SET time_zone = '" . date('P') . "'");
    }
    return $p;
}
function thamer_vaccination_escLike($s) { return strtr($s, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']); }
