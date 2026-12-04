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

    <script src="assets/js/theme-toggle.js?v=3"></script>
    <link href="assets/fonts/feather/feather.css" rel="stylesheet" />
    <link href="assets/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="assets/libs/simplebar/dist/simplebar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/theme.min.css">
    <link rel="stylesheet" href="assets/css/nebula.css?v=3">
</head>
<body>

<div class="shell">
  <aside class="side">
    <a class="brand" href="index.php?action=<?= $e($homeAction) ?>">
      <span class="logo"><i class="bi bi-heart-pulse-fill"></i></span>
      <span class="brand-text">The MediX <small>Santé</small></span>
    </a>

    <nav class="nav">
      <?php if ($isDoctor): ?>
        <a class="<?= $active(['doctor', 'doctor_patient']) ?>" href="index.php?action=doctor">
          <i class="bi bi-hospital"></i><span>Patients</span>
        </a>
        <a class="<?= $active(['2fa']) ?>" href="index.php?action=2fa">
          <i class="bi bi-shield-lock"></i><span>Sécurité (2FA)</span>
        </a>
      <?php elseif (!$isAdmin): ?>
        <a class="<?= $active(['dashboard']) ?>" href="index.php?action=dashboard">
          <i class="bi bi-house"></i><span>Accueil</span>
        </a>
        <a class="<?= $active(['dossier']) ?>" href="index.php?action=dossier">
          <i class="bi bi-journal-medical"></i><span>Mon dossier</span>
        </a>
        <a class="<?= $active(['antecedents', 'antecedent_edit']) ?>" href="index.php?action=antecedents">
          <i class="bi bi-clock-history"></i><span>Antécédents</span>
        </a>
        <a class="<?= $active(['2fa']) ?>" href="index.php?action=2fa">
          <i class="bi bi-shield-lock"></i><span>Sécurité (2FA)</span>
        </a>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <a class="<?= $active(['admin_overview']) ?>" href="index.php?action=admin_overview">
          <i class="bi bi-shield-lock"></i><span>Administration</span>
        </a>
      <?php endif; ?>
    </nav>

    <div class="side-footer">
      <nav class="nav">
        <a href="index.php?action=<?= $e($homeAction) ?>">
          <i class="bi bi-person"></i><span><?= $e($username) ?></span>
        </a>
        <a href="index.php?action=logout">
          <i class="bi bi-box-arrow-right"></i><span>Déconnexion</span>
        </a>
      </nav>
    </div>
  </aside>

  <div class="wrap">
    <header class="top">
      <h1><?= $e($title ?? 'The MediX') ?></h1>

      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <i class="bi bi-moon m"></i>
        <i class="bi bi-sun s"></i>
      </button>

      <a class="me" href="index.php?action=<?= $e($homeAction) ?>">
        <span class="av"><?= $e($initials) ?></span>
        <span><b><?= $e($username) ?></b><small><?= $e($roleLabel) ?></small></span>
      </a>
    </header>

    <main class="pg">
      <?= $content ?>
    </main>
  </div>
</div>

<script src="assets/libs/@popperjs/core/dist/umd/popper.min.js"></script>
<script src="assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="assets/libs/sweetalert2/sweetalert2.all.min.js"></script>
<script src="assets/js/medical.js?v=3"></script>
</body>
</html>
