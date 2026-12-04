<?php
$curC = strtolower($_GET['c'] ?? 'carnet');
$curA = strtolower($_GET['a'] ?? 'index');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title ?? 'MediX') ?> · Nébula Care</title>
  <script>if (localStorage.getItem('d') === '1') document.documentElement.classList.add('d');</script>
  <link rel="stylesheet" href="<?= ASSETS ?>/style.css">
</head>
<body>
<?php include ROOT . '/views/shared/icons.php'; ?>
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= FRONT ?>">
      <span class="logo"><svg class="ic"><use href="#i-drop"/></svg></span>
      MediX<small>Care</small>
    </a>
    <nav class="nav">
      <a href="<?= FRONT ?>?c=carnet" class="<?= $curC === 'carnet' && $curA !== 'create' ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-book"/></svg><span>Mes carnets</span>
      </a>
      <a href="<?= FRONT ?>?c=carnet&a=create" class="<?= $curC === 'carnet' && $curA === 'create' ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-plus"/></svg><span>Nouveau carnet</span>
      </a>
    </nav>
    <div class="side-foot">
      <nav class="nav">
        <a href="<?= ADMIN ?>"><svg class="ic"><use href="#i-chart"/></svg><span>Back office</span></a>
      </nav>
    </div>
  </aside>

  <div class="wrap">
    <header class="top">
      <h1><?= e($title ?? 'Suivi glycémique') ?></h1>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <svg class="ic m"><use href="#i-moon"/></svg>
        <svg class="ic s"><use href="#i-sun"/></svg>
      </button>
      <span class="me">
        <span class="av" style="--h:210">MC</span>
        <span><b>MediX Care</b><small><?= e(cfg('subtitle')) ?></small></span>
      </span>
    </header>

    <main class="pg">
      <?php if ($f = flash()): ?>
        <div class="flash <?= $f['type'] === 'err' ? 'err' : '' ?>">
          <svg class="ic"><use href="<?= $f['type'] === 'err' ? '#i-alert' : '#i-check' ?>"/></svg>
          <span><?= e($f['msg']) ?></span>
        </div>
      <?php endif; ?>
      <?php include $content; ?>
    </main>
  </div>
</div>

<script src="<?= ASSETS ?>/charts.js"></script>
<script src="<?= ASSETS ?>/app.js"></script>
</body>
</html>
