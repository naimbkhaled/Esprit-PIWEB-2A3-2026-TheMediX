<?php
$adminName = $user ? $user->getNomComplet() : 'Administrateur';
$cur = $currentPage ?? '';
$reportsCount = (int)($pendingReports ?? 0);
?>
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= e(url('admin-dashboard')) ?>">
      <span class="logo"><svg class="ic"><use href="#i-shield"/></svg></span>
      <span>THE MEDIX</span><small>Admin</small>
    </a>

    <nav class="nav" aria-label="Navigation Back-Office">
      <a href="<?= e(url('admin-dashboard')) ?>" class="<?= $cur === 'admin-dashboard' ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-chart"/></svg><span>Statistiques</span>
      </a>
      <a href="<?= e(url('admin-groupes')) ?>" class="<?= $cur === 'admin-groupes' ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-users"/></svg><span>Groupes</span>
      </a>
      <a href="<?= e(url('admin-publications')) ?>" class="<?= $cur === 'admin-publications' ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-book"/></svg><span>Publications</span>
      </a>
      <a href="<?= e(url('admin-signalements')) ?>" class="<?= $cur === 'admin-signalements' ? 'on' : '' ?>" style="justify-content:space-between;">
        <span style="display:inline-flex;align-items:center;gap:.7rem;">
          <svg class="ic"><use href="#i-alert"/></svg><span>Signalements</span>
        </span>
        <?php if ($reportsCount > 0): ?>
          <span class="chip retard" style="padding:.1rem .45rem;font-size:11px;"><?= $reportsCount ?></span>
        <?php endif; ?>
      </a>
    </nav>

    <div class="side-foot">
      <small class="eyebrow">Administration</small>
      <a href="<?= e(url('groupes')) ?>" class="lnk" style="font-size:12.5px;">
        <svg class="ic"><use href="#i-arrow-left"/></svg> Espace Patient
      </a>
      <a href="<?= e(url('admin-logout')) ?>" class="lnk" style="font-size:12.5px;color:var(--bad);margin-top:.25rem;">
        <svg class="ic"><use href="#i-logout"/></svg> Déconnexion
      </a>
    </div>
  </aside>

  <div class="wrap">
    <header class="top">
      <h1><?= e($pageHeading ?? 'Back-Office Administration') ?></h1>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <svg class="ic m"><use href="#i-moon"/></svg>
        <svg class="ic s"><use href="#i-sun"/></svg>
      </button>
      <span class="me">
        <span class="av" style="--h:240">AD</span>
        <span>
          <b><?= e($adminName) ?></b>
          <small>Administrateur · THE MEDIX</small>
        </span>
      </span>
    </header>
