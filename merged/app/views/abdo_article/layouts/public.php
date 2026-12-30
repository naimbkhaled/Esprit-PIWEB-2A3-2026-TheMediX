<?php
/* Gabarit du site public. Variables : $title, $css[], $active, $burger, $description, $headExtra, $content */
$t1Role = class_exists('MergedAuth') ? MergedAuth::role() : '';
$t1RdvUrl = match ($t1Role) {
  'admin' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=index',
  'doctor' => 'index.php?page=mezen_rendez_vous&controller=doctordashboard&action=index',
  'patient' => 'index.php?page=mezen_rendez_vous&controller=patientdashboard&action=index',
  default => '#',
};
$nav = [
  'accueil'  => ['index.php?page=dashboard', 'Accueil'],
  'articles' => [abdo_article_url('articles'),      'Articles'],
  'glycemie' => [abdo_article_url('glycemie'),      'Glycémie'],
  'rdv'      => [$t1RdvUrl,                  'Rendez-vous'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= abdo_article_h($title ?? 'MediX') ?></title>
<?php if (!empty($description)): ?>
<meta name="description" content="<?= abdo_article_h($description) ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
<?= $headExtra ?? '' ?>
<?php foreach (($css ?? []) as $file): ?>
<link rel="stylesheet" href="<?= abdo_article_asset('assets/css/' . $file) ?>">
<?php endforeach; ?>
<?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>
<div class="mx-shell">
<?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>
<div class="mx-main-wrap">

<header class="site-header">
  <div class="site-header__inner">
    <a class="logo" href="<?= abdo_article_url('articles') ?>">Medi<span>X</span></a>
    <nav class="nav" aria-label="Navigation principale">
<?php foreach ($nav as $key => [$href, $label]): ?>
      <a href="<?= $href ?>"<?= $key === ($active ?? '') ? ' aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
    </nav>
<?php if (!empty($burger)): ?>
    <button class="burger" aria-label="Ouvrir le menu"><span></span><span></span><span></span></button>
<?php endif; ?>
  </div>
</header>

<?= $content ?>

<footer class="site-footer">
  <div class="site-footer__inner">
    <span class="logo">Medi<span>X</span></span>
    <span>S'informer, comprendre, agir pour mieux prendre soin de soi</span>
  </div>
</footer>

</div>
</div>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
