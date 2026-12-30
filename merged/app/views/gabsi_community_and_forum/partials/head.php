<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= gabsi_community_and_forum_e($title ?? 'THE MEDIX') ?> · THE MEDIX</title>
  <script>if (localStorage.getItem('d') === '1') document.documentElement.classList.add('d');</script>
  <link rel="stylesheet" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_asset_v('assets/css/dossier.css')) ?>">
  <?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/svg-icons.php'; ?>
