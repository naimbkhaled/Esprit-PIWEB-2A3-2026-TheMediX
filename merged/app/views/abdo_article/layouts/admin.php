<?php
/* Gabarit du back office (barre latérale partagée par TOUTES les pages admin).
   Variables : $title, $css[], $active ('articles' | 'article-new' | 'categories' | 'glycemie'), $content */
$active   = $active ?? '';
$inArt    = in_array($active, ['articles', 'article-new'], true);
$flash    = abdo_article_flash_get();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= abdo_article_h($title ?? 'MediX admin') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
<?php foreach (($css ?? ['admin.css']) as $file): ?>
<link rel="stylesheet" href="<?= abdo_article_asset('assets/css/' . $file) ?>">
<?php endforeach; ?>
<?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body class="mx-body-grid">
<?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

<main>
<?php if ($flash): ?>
  <div class="flash <?= abdo_article_h($flash[1]) ?>"><?= abdo_article_h($flash[0]) ?></div>
<?php endif; ?>
<?= $content ?>
</main>

<script src="<?= BASE_URL ?>/js/abdo_article/validation.js" defer></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
