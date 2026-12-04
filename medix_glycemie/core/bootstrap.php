<?php
session_start();
$CONFIG = require ROOT . '/config/config.php';

spl_autoload_register(function ($c) {
    foreach (['core', 'models'] as $d) {
        $f = ROOT . "/$d/$c.php";
        if (is_file($f)) { require $f; return; }
    }
});

function cfg($k) { global $CONFIG; return $CONFIG[$k]; }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fdate($s, $t = true) { return $s ? date($t ? 'd/m/Y H:i' : 'd/m/Y', strtotime($s)) : '—'; }

function flash($m = null, $type = 'ok') {
    if ($m !== null) {
        $_SESSION['flash'] = ['msg' => $m, 'type' => $type];
        return;
    }
    $x = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (is_string($x)) return ['msg' => $x, 'type' => 'ok'];
    return $x;
}

function initials($name) {
    $parts = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) return 'MX';
    $first = mb_substr($parts[0], 0, 1);
    $second = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : mb_substr($parts[0], 1, 1);
    return mb_strtoupper($first . $second);
}

function avatarHue($name) {
    $hash = crc32((string)$name);
    return 170 + ($hash % 150);
}

function dispatch($space, $default) {
    $c = preg_replace('/[^a-z]/', '', strtolower($_GET['c'] ?? $default));
    $a = preg_replace('/[^a-zA-Z]/', '', $_GET['a'] ?? 'index');
    $file = ROOT . "/controllers/$space/" . ucfirst($c) . 'Controller.php';
    if (!is_file($file)) { http_response_code(404); exit('Page introuvable'); }
    require $file;
    $class = ucfirst($c) . 'Controller';
    $ctl = new $class($space);
    if (!is_callable([$ctl, $a])) { http_response_code(404); exit('Action introuvable'); }
    $ctl->$a();
}
