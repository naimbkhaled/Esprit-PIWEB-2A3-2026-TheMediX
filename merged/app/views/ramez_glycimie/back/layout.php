<?php
$curC = strtolower($_GET['c'] ?? 'stat');
$navIcons = [
    'stat'   => '#i-chart',
    'carnet' => '#i-book',
    'mesure' => '#i-pulse',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin · <?= ramez_glycimie_e($title ?? 'Statistiques') ?> · MediX Care</title>
  <script>if (localStorage.getItem('d') === '1') document.documentElement.classList.add('d');</script>
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/ramez_glycimie/style.css">
  <?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>
<?php include ROOT . '/app/views/ramez_glycimie/shared/icons.php'; ?>
<div class="shell">
  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="wrap">
    <header class="top">
      <h1><?= ramez_glycimie_e($title ?? 'Administration') ?></h1>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <svg class="ic m"><use href="#i-moon"/></svg>
        <svg class="ic s"><use href="#i-sun"/></svg>
      </button>
      <span class="me">
        <span class="av" style="--h:240">AD</span>
        <span><b>Administrateur</b><small>Admin</small></span>
      </span>
    </header>

    <main class="pg">
      <?php if ($f = ramez_glycimie_flash()): ?>
        <div class="flash <?= $f['type'] === 'err' ? 'err' : '' ?>">
          <svg class="ic"><use href="<?= $f['type'] === 'err' ? '#i-alert' : '#i-check' ?>"/></svg>
          <span><?= ramez_glycimie_e($f['msg']) ?></span>
        </div>
      <?php endif; ?>
      <?php include $content; ?>
    </main>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/ramez_glycimie/charts.js"></script>
<script src="<?= BASE_URL ?>/js/ramez_glycimie/app.js?v=<?= filemtime(ROOT . '/public/js/ramez_glycimie/app.js') ?>"></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
