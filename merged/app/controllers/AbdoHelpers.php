<?php
function abdo_article_config(string $key) {
  static $c;
  $c ??= require ROOT . '/app/config/database.php';
  return $c['abdo_article'][$key];
}

function abdo_article_h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function abdo_article_base_url(): string { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); }
function abdo_article_url(string $route, array $params = []): string {
  $map = [
    'articles' => ['article', 'index'], 'article' => ['article', 'show'], 'glycemie' => ['glycemie', 'index'],
    'admin' => ['adminarticle', 'index'], 'admin/articles' => ['adminarticle', 'index'],
    'admin/articles/create' => ['adminarticle', 'create'], 'admin/articles/store' => ['adminarticle', 'store'],
    'admin/articles/edit' => ['adminarticle', 'edit'], 'admin/articles/update' => ['adminarticle', 'update'],
    'admin/articles/delete' => ['adminarticle', 'delete'], 'admin/articles/review' => ['adminarticle', 'review'],
    'admin/categories' => ['admincategory', 'index'], 'admin/categories/store' => ['admincategory', 'store'],
    'admin/categories/update' => ['admincategory', 'update'], 'admin/categories/delete' => ['admincategory', 'delete'],
    'admin/doctors' => ['admindoctor', 'index'], 'admin/doctors/create' => ['admindoctor', 'createDoctor'],
    'admin/patients/create' => ['admindoctor', 'createPatient'], 'admin/patients/reassign' => ['admindoctor', 'reassignPatient'],
    'doctor/articles' => ['doctor', 'articles'], 'doctor/articles/create' => ['doctor', 'createArticle'],
    'doctor/articles/store' => ['doctor', 'storeArticle'], 'doctor/articles/edit' => ['doctor', 'editArticle'],
    'doctor/articles/update' => ['doctor', 'updateArticle'], 'doctor/patients' => ['doctor', 'patients'],
    'doctor/alerts' => ['doctor', 'alerts'], 'doctor/patient' => ['doctor', 'patient'],
    'doctor/patient/note' => ['doctor', 'saveNote'], 'doctor/patient/target' => ['doctor', 'saveTarget'],
    'doctor/patient/recommend' => ['doctor', 'recommend'], 'doctor/patient/export' => ['doctor', 'exportCsv'],
    'admin/glycemie' => ['adminglycemie', 'index'], 'admin/glycemie/store' => ['adminglycemie', 'store'],
    'admin/glycemie/delete' => ['adminglycemie', 'delete'],
  ];
  [$controller, $action] = $map[$route] ?? ['article', 'index'];
  $query = ['page' => 'abdo_article', 'controller' => $controller, 'action' => $action];
  if ($params) $query += $params;
  return abdo_article_base_url() . '/index.php?' . http_build_query($query);
}
function abdo_article_asset(string $path): string {
  if (str_starts_with($path, 'assets/css/')) return abdo_article_base_url() . '/css/abdo_article/' . substr($path, strlen('assets/css/'));
  if (str_starts_with($path, '/css/naim_doissier_medicale/')) return abdo_article_base_url() . '/css/abdo_article/' . substr($path, strlen('/css/naim_doissier_medicale/'));
  if (str_starts_with($path, 'uploads/')) return abdo_article_base_url() . '/uploads/abdo_article/' . substr($path, strlen('uploads/'));
  return abdo_article_base_url() . '/' . ltrim($path, '/');
}
function abdo_article_img_url(string $path): string { return preg_match('#^https?://#i', $path) ? $path : abdo_article_asset($path); }
function abdo_article_redirect(string $url): void { header('Location: ' . $url); exit; }

function abdo_article_clean($s): string { return trim(preg_replace('/\s+/u', ' ', (string)$s)); }
function abdo_article_clean_multiline($s): string { return trim(str_replace("\r\n", "\n", (string)$s)); }
function abdo_article_str_len($s): int { return mb_strlen((string)$s, 'UTF-8'); }
function abdo_article_sel($current, $value): string { return (string)$current === (string)$value ? ' selected' : ''; }
function abdo_article_field_error(array $errors, string $k): string { return isset($errors[$k]) ? '<div class="err">' . abdo_article_h($errors[$k]) . '</div>' : ''; }
function abdo_article_inv(array $errors, string $k): string { return isset($errors[$k]) ? ' class="invalid"' : ''; }
function abdo_article_flash_set(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }
function abdo_article_flash_get(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function abdo_article_csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function abdo_article_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . abdo_article_csrf_token() . '">'; }
function abdo_article_csrf_ok(): bool { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']); }

function abdo_article_fr_date(string $iso): string {
  $m = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
  [$y, $mo, $d] = array_map('intval', explode('-', substr($iso, 0, 10)));
  return $d . ($d === 1 ? 'er' : '') . ' ' . $m[$mo] . ' ' . $y;
}
function abdo_article_reading_time(array $a): int {
  $words = str_word_count($a['chapeau'] . ' ' . $a['contenu'], 0, 'àâçéèêëîïôûùüÿœÀÂÇÉÈÊËÎÏÔÛÙÜŸŒ');
  return max(1, (int)ceil($words / 200));
}
function abdo_article_cat_emoji(string $c): string {
  return ['Nutrition'=>'🥗','Activité'=>'🏃','Prévention'=>'🩺','Sommeil'=>'😴','Santé mentale'=>'🧘'][$c] ?? '📰';
}
