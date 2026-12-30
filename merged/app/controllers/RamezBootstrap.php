<?php
if (session_status() === PHP_SESSION_NONE) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
}
$CONFIG = require ROOT . '/app/config/RamezDatabase.php';

function ramez_glycimie_cfg($k) { global $CONFIG; return $CONFIG[$k]; }
function ramez_glycimie_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function ramez_glycimie_fdate($s, $t = true) { return $s ? date($t ? 'd/m/Y H:i' : 'd/m/Y', strtotime($s)) : '—'; }
function ramez_glycimie_flash($m = null, $type = 'ok') {
    if ($m !== null) {
        $_SESSION['flash'] = ['msg' => $m, 'type' => $type];
        return;
    }
    $x = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (is_string($x)) return ['msg' => $x, 'type' => 'ok'];
    return $x;
}
function ramez_glycimie_initials($name) {
    $parts = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$parts) return 'MX';
    $first = mb_substr($parts[0], 0, 1);
    $second = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : mb_substr($parts[0], 1, 1);
    return mb_strtoupper($first . $second);
}
function ramez_glycimie_avatarHue($name) {
    $hash = crc32((string)$name);
    return 170 + ($hash % 150);
}
