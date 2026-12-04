<?php
$active = $active ?? '';
$flash = flash_get();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title ?? 'Espace médecin – MediX') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@500;600;700;800&display=swap" rel="stylesheet">
<?= $headExtra ?? '' ?>
<?php foreach (($css ?? ['admin.css', 'doctor.css']) as $file): ?>
<link rel="stylesheet" href="<?= asset('assets/css/' . $file) ?>">
<?php endforeach; ?>
</head>
<body>
<aside class="doctor-sidebar">
  <a class="doctor-brand" href="<?= url('doctor/patients') ?>">Medi<span>X</span><small>médecin</small></a>
  <div class="doctor-identity">
    <span class="doctor-avatar"><?= h(mb_strtoupper(mb_substr($doctor['nom_complet'] ?? 'Dr', 0, 1))) ?></span>
    <span><b>Dr. <?= h($doctor['nom_complet'] ?? '') ?></b><small>Espace professionnel</small></span>
  </div>
  <nav aria-label="Navigation médecin">
    <a href="<?= url('doctor/patients') ?>"<?= $active === 'patients' ? ' class="on"' : '' ?>>Patients</a>
    <a href="<?= url('doctor/alerts') ?>"<?= $active === 'alerts' ? ' class="on"' : '' ?>>Alertes glycémie</a>
    <a href="<?= url('doctor/articles') ?>"<?= $active === 'articles' ? ' class="on"' : '' ?>>Mes articles</a>
  </nav>
  <a class="doctor-site-link" href="<?= url('articles') ?>">← Voir le site MediX</a>
</aside>
<main class="doctor-main">
<?php if ($flash): ?>
  <div class="flash <?= h($flash[1]) ?>"><?= h($flash[0]) ?></div>
<?php endif; ?>
<?= $content ?>
</main>
</body>
</html>
