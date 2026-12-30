<?php
$userName = $user ? $user->getNomComplet() : 'Walid Sassi';
$userIni = gabsi_community_and_forum_initials($userName);
$userHue = gabsi_community_and_forum_avatar_hue($userName);
$cur = $currentPage ?? '';
$curOnglet = $_GET['onglet'] ?? 'tous';
?>
<div class="shell">
  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="wrap">
    <header class="top">
      <h1><?= gabsi_community_and_forum_e($pageHeading ?? 'Groupes de soutien') ?></h1>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <svg class="ic m"><use href="#i-moon"/></svg>
        <svg class="ic s"><use href="#i-sun"/></svg>
      </button>
      <span class="me">
        <span class="av" style="--h:<?= $userHue ?>"><?= gabsi_community_and_forum_e($userIni) ?></span>
        <span>
          <b><?= gabsi_community_and_forum_e($userName) ?></b>
          <small>Patient · THE MEDIX</small>
        </span>
      </span>
    </header>
