<?php
/* Fonctions utilitaires disponibles partout (vues, contrôleurs, modèles) */

function config(string $key) { static $c; $c ??= require ROOT . '/app/config/config.php'; return $c[$key]; }

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/* ----- URLs ----- */
function base_url(): string { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); }
function url(string $route, array $params = []): string {
  return base_url() . '/index.php?r=' . $route . ($params ? '&' . http_build_query($params) : '');
}
function asset(string $path): string { return base_url() . '/' . ltrim($path, '/'); }
function img_url(string $path): string { return preg_match('#^https?://#i', $path) ? $path : asset($path); }
function redirect(string $url): void { header('Location: ' . $url); exit; }

/* ----- Chaînes ----- */
function clean($s): string { return trim(preg_replace('/\s+/u', ' ', (string)$s)); }
function clean_multiline($s): string { return trim(str_replace("\r\n", "\n", (string)$s)); }
function str_len($s): int { return mb_strlen((string)$s, 'UTF-8'); }

/* ----- Formulaires ----- */
function sel($current, $value): string { return (string)$current === (string)$value ? ' selected' : ''; }
function field_error(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="err">' . h($errors[$k]) . '</div>' : ''; }
function inv(array $errors, string $k): string { return isset($errors[$k]) ? ' class="invalid"' : ''; }

/* ----- Messages flash ----- */
function flash_set(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }
function flash_get(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

/* ----- Jeton CSRF ----- */
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_ok(): bool { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']); }

/* ----- Affichage ----- */
function fr_date(string $iso): string {
  $m = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
  [$y, $mo, $d] = array_map('intval', explode('-', substr($iso, 0, 10)));
  return $d . ($d === 1 ? 'er' : '') . ' ' . $m[$mo] . ' ' . $y;
}
function reading_time(array $a): int {
  $words = str_word_count($a['chapeau'] . ' ' . $a['contenu'], 0, 'àâçéèêëîïôûùüÿœÀÂÇÉÈÊËÎÏÔÛÙÜŸŒ');
  return max(1, (int)ceil($words / 200));
}
function cat_emoji(string $c): string {
  return ['Nutrition'=>'🥗','Activité'=>'🏃','Prévention'=>'🩺','Sommeil'=>'😴','Santé mentale'=>'🧘'][$c] ?? '📰';
}
