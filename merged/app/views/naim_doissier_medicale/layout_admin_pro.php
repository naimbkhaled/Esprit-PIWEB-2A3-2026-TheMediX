<?php
/** Expects: $title (string), $content (string); optional $errors (array) */
$current = $_GET['action'] ?? '';
$active  = fn(array $a) => in_array($current, $a, true) ? 'on' : '';
$errors  = $errors ?? [];
$saved   = $_GET['saved'] ?? '';
$flash   = NaimAdminController::FLASH;
$e       = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$username = (string) ($_SESSION['username'] ?? 'Admin');
$initials = strtoupper(mb_substr($username, 0, 2));

$nav = [
    ['admin_overview',    ['admin_overview'],                    'bi-speedometer2',    'Statistiques'],
    ['admin_users',       ['admin_users'],                       'bi-people',          'Utilisateurs & rôles'],
    ['admin_dossiers',    ['admin_dossiers', 'admin_dossier'],   'bi-folder2-open',    'Dossiers médicaux'],
    ['admin_antecedents', ['admin_antecedents'],                 'bi-clock-history',   'Antécédents'],
    ['admin_notes',       ['admin_notes'],                       'bi-journal-medical', 'Notes de consultation'],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $e($title ?? 'Administration') ?></title>
    <script src="<?= BASE_URL ?>/js/naim_doissier_medicale/theme-toggle.js?v=3"></script>
    <link href="<?= BASE_URL ?>/fonts/naim_doissier_medicale/feather/feather.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/simplebar/dist/simplebar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/theme.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/nebula.css?v=4">
    <?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <linearGradient id="gp" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="var(--p)"/><stop offset="1" stop-color="var(--p2)"/></linearGradient>
    <linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--p)" stop-opacity=".35"/><stop offset="1" stop-color="var(--p)" stop-opacity="0"/></linearGradient>
  </defs>
</svg>

<div class="shell">

  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="wrap">
    <header class="top">
      <h1><?= $e($title ?? '') ?></h1>
      <span class="chip retard">BACKOFFICE</span>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <i class="bi bi-moon m"></i>
        <i class="bi bi-sun s"></i>
      </button>
      <span class="me">
        <span class="av"><?= $e($initials) ?></span>
        <span><b><?= $e($username) ?></b><small>Administrateur</small></span>
      </span>
    </header>

    <main class="pg">
      <?php if (!empty($errors)): ?>
        <div id="flash" data-icon="error" data-title="Action impossible"
             data-text="<?= $e(implode("\n", $errors)) ?>"></div>
      <?php elseif (isset($flash[$saved])): ?>
        <div id="flash" data-icon="success" data-title="<?= $e($flash[$saved][0]) ?>"
             data-text="<?= $e($flash[$saved][1]) ?>"></div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/@popperjs/core/dist/umd/popper.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/sweetalert2/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/admin_charts.js?v=3"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/medical.js?v=3"></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
