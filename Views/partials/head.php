<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($title ?? 'THE MEDIX') ?> · THE MEDIX</title>
  <script>if (localStorage.getItem('d') === '1') document.documentElement.classList.add('d');</script>
  <link rel="stylesheet" href="<?= e(asset_v('assets/css/dossier.css')) ?>">
</head>
<body>
<?php require_once __DIR__ . '/svg-icons.php'; ?>
