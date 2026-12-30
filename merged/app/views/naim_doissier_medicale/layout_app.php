<?php
/**
 * views/layout_app.php
 * Expects: $title (string), $content (string)
 */
$role     = $_SESSION['role'] ?? '';
$isAdmin  = $role === 'admin';
$isDoctor = $role === 'doctor';
$current  = $_GET['action'] ?? '';

$active = fn(array $actions) => in_array($current, $actions, true) ? 'on' : '';

$homeAction = $isAdmin ? 'admin_overview' : ($isDoctor ? 'doctor' : 'dashboard');
$username   = (string) ($_SESSION['username'] ?? 'Utilisateur');
$initials   = strtoupper(mb_substr($username, 0, 2));
$roleLabel  = $isAdmin ? 'Administrateur' : ($isDoctor ? 'Médecin' : 'Patient');
$e          = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= $e($title ?? 'The MediX') ?></title>

    <script src="<?= BASE_URL ?>/js/naim_doissier_medicale/theme-toggle.js?v=3"></script>
    <link href="<?= BASE_URL ?>/fonts/naim_doissier_medicale/feather/feather.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/simplebar/dist/simplebar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/theme.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/nebula.css?v=3">
    <?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>

<div class="shell">
  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="wrap">
    <header class="top">
      <h1><?= $e($title ?? 'The MediX') ?></h1>

      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <i class="bi bi-moon m"></i>
        <i class="bi bi-sun s"></i>
      </button>

      <a class="me" href="index.php?page=naim_doissier_medicale&action=<?= $e($homeAction) ?>">
        <span class="av"><?= $e($initials) ?></span>
        <span><b><?= $e($username) ?></b><small><?= $e($roleLabel) ?></small></span>
      </a>
    </header>

    <main class="pg">
      <?= $content ?>
    </main>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/@popperjs/core/dist/umd/popper.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/sweetalert2/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/medical.js?v=3"></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
