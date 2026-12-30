<?php
$adminName = $user ? $user->getNomComplet() : 'Administrateur';
$cur = $currentPage ?? '';
$reportsCount = (int)($pendingReports ?? 0);
?>
<div class="shell">
  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="wrap">
    <header class="top">
      <h1><?= gabsi_community_and_forum_e($pageHeading ?? 'Back-Office Administration') ?></h1>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <svg class="ic m"><use href="#i-moon"/></svg>
        <svg class="ic s"><use href="#i-sun"/></svg>
      </button>
      <span class="me">
        <span class="av" style="--h:240">AD</span>
        <span>
          <b><?= gabsi_community_and_forum_e($adminName) ?></b>
          <small>Administrateur · THE MEDIX</small>
        </span>
      </span>
    </header>
