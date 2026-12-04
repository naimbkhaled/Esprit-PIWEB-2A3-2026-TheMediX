<?php
/* Gabarit du site public. Variables : $title, $css[], $active, $burger, $description, $headExtra, $content */
$nav = [
  'accueil'  => ['#',                  'Accueil'],
  'articles' => [url('articles'),      'Articles'],
  'glycemie' => [url('glycemie'),      'Glycémie'],
  'medecins' => ['#',                  'Médecins'],
  'rdv'      => ['#',                  'Rendez-vous'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title ?? 'MediX') ?></title>
<?php if (!empty($description)): ?>
<meta name="description" content="<?= h($description) ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
<?= $headExtra ?? '' ?>
<?php foreach (($css ?? []) as $file): ?>
<link rel="stylesheet" href="<?= asset('assets/css/' . $file) ?>">
<?php endforeach; ?>
</head>
<body>

<header class="site-header">
  <div class="site-header__inner">
    <a class="logo" href="<?= url('articles') ?>">Medi<span>X</span></a>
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

</body>
</html>
