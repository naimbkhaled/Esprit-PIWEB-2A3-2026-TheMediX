<?php
/* Gabarit du back office (barre latérale partagée par TOUTES les pages admin).
   Variables : $title, $css[], $active ('articles' | 'article-new' | 'categories' | 'glycemie'), $content */
$active   = $active ?? '';
$inArt    = in_array($active, ['articles', 'article-new'], true);
$flash    = flash_get();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title ?? 'MediX admin') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
<?php foreach (($css ?? ['admin.css']) as $file): ?>
<link rel="stylesheet" href="<?= asset('assets/css/' . $file) ?>">
<?php endforeach; ?>
</head>
<body>
<aside>
  <div class="logo">Medi<span>X</span> <small style="font-size:.7rem;opacity:.6">admin</small></div>

  <!-- Menu déroulant : s'ouvre au survol ou au clic -->
  <div class="nav-group<?= $inArt ? ' open on' : '' ?>">
    <button type="button" class="nav-parent" aria-expanded="<?= $inArt ? 'true' : 'false' ?>">
      <span>Articles</span><span class="chev">▾</span>
    </button>
    <div class="submenu">
      <a href="<?= url('admin/articles') ?>"<?= $active === 'articles' ? ' class="on"' : '' ?>>Gestion des articles</a>
      <a href="<?= url('admin/articles/create') ?>"<?= $active === 'article-new' ? ' class="on"' : '' ?>>Nouvel article</a>
    </div>
  </div>

  <a href="<?= url('admin/categories') ?>"<?= $active === 'categories' ? ' class="on"' : '' ?>>Catégories</a>
  <a href="<?= url('admin/glycemie') ?>"<?= $active === 'glycemie' ? ' class="on"' : '' ?>>Glycémie</a>
  <a href="<?= url('admin/articles/review') ?>"<?= $active === 'review' ? ' class="on"' : '' ?>>Validation articles</a>
  <a href="<?= url('admin/doctors') ?>"<?= $active === 'doctors' ? ' class="on"' : '' ?>>Médecins &amp; patients</a>
  <a href="#">Utilisateurs</a>
  <a href="<?= url('articles') ?>" class="site-link">← Voir le site</a>
</aside>

<main>
<?php if ($flash): ?>
  <div class="flash <?= h($flash[1]) ?>"><?= h($flash[0]) ?></div>
<?php endif; ?>
<?= $content ?>
</main>

<script>
document.querySelector('.nav-parent').addEventListener('click', function () {
  const g = this.parentElement, open = g.classList.toggle('open');
  this.setAttribute('aria-expanded', open);
});
</script>
</body>
</html>
