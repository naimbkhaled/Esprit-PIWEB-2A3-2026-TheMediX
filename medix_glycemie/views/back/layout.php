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
  <title>Admin · <?= e($title ?? 'Statistiques') ?> · MediX Care</title>
  <script>if (localStorage.getItem('d') === '1') document.documentElement.classList.add('d');</script>
  <link rel="stylesheet" href="<?= ASSETS ?>/style.css">
</head>
<body>
<?php include ROOT . '/views/shared/icons.php'; ?>
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= ADMIN ?>">
      <span class="logo"><svg class="ic"><use href="#i-drop"/></svg></span>
      MediX<small>Admin</small>
    </a>
    <nav class="nav">
      <?php foreach (cfg('back_nav') as $l => $u):
        parse_str(ltrim($u, '?'), $q);
        $rc = strtolower($q['c'] ?? '');
        $icon = $navIcons[$rc] ?? '#i-book';
      ?>
        <a href="<?= ADMIN . $u ?>" class="<?= $curC === $rc ? 'on' : '' ?>">
          <svg class="ic"><use href="<?= $icon ?>"/></svg><span><?= e($l) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <nav class="nav">
        <a href="<?= FRONT ?>"><svg class="ic"><use href="#i-users"/></svg><span>Voir le site</span></a>
      </nav>
    </div>
  </aside>

  <div class="wrap">
    <header class="top">
      <h1><?= e($title ?? 'Administration') ?></h1>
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
