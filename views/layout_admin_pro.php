<?php
/** Expects: $title (string), $content (string); optional $errors (array) */
$current = $_GET['action'] ?? '';
$active  = fn(array $a) => in_array($current, $a, true) ? 'on' : '';
$errors  = $errors ?? [];
$saved   = $_GET['saved'] ?? '';
$flash   = AdminController::FLASH;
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
    <script src="assets/js/theme-toggle.js?v=3"></script>
    <link href="assets/fonts/feather/feather.css" rel="stylesheet" />
    <link href="assets/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="assets/libs/simplebar/dist/simplebar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="assets/css/nebula.css?v=4">
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <linearGradient id="gp" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="var(--p)"/><stop offset="1" stop-color="var(--p2)"/></linearGradient>
    <linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--p)" stop-opacity=".35"/><stop offset="1" stop-color="var(--p)" stop-opacity="0"/></linearGradient>
  </defs>
</svg>

<div class="shell">

  <aside class="side">
    <a class="brand" href="index.php?action=admin_overview">
      <span class="logo"><i class="bi bi-heart-pulse-fill"></i></span>
      <span class="brand-text">The MediX <small>Admin</small></span>
    </a>

    <nav class="nav">
      <?php foreach ($nav as [$action, $group, $icon, $label]): ?>
        <a class="<?= $active($group) ?>" href="index.php?action=<?= $e($action) ?>">
          <i class="bi <?= $e($icon) ?>"></i><span><?= $e($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="side-footer">
      <div class="who-meta px-2">
        <div class="fw-semibold small"><?= $e($username) ?></div>
        <small class="text-uppercase" style="letter-spacing:.06em;font-size:11px">Administrateur</small>
      </div>
      <nav class="nav">
        <a href="index.php?action=logout">
          <i class="bi bi-box-arrow-right"></i><span>Déconnexion</span>
        </a>
      </nav>
    </div>
  </aside>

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

<script src="assets/libs/@popperjs/core/dist/umd/popper.min.js"></script>
<script src="assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="assets/libs/sweetalert2/sweetalert2.all.min.js"></script>
<script src="assets/js/admin_charts.js?v=3"></script>
<script src="assets/js/medical.js?v=3"></script>
</body>
</html>
