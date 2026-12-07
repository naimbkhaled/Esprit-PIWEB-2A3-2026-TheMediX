<?php
$userName = $user ? $user->getNomComplet() : 'Walid Sassi';
$userIni = initials($userName);
$userHue = avatar_hue($userName);
$cur = $currentPage ?? '';
$curOnglet = $_GET['onglet'] ?? 'tous';
?>
<div class="shell">
  <aside class="side">
    <a class="brand" href="<?= e(url('groupes')) ?>">
      <span class="logo"><svg class="ic"><use href="#i-pulse"/></svg></span>
      <span>THE MEDIX</span><small>Patient</small>
    </a>

    <nav class="nav" aria-label="Navigation principale">
      <a href="<?= e(url('groupes')) ?>" class="<?= ($cur === 'groupes' && $curOnglet === 'tous') ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-users"/></svg><span>Tous les groupes</span>
      </a>
      <a href="<?= e(url('groupes', ['onglet' => 'crees'])) ?>" class="<?= ($cur === 'groupes' && $curOnglet === 'crees') ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-shield"/></svg><span>Mes groupes créés</span>
      </a>
      <a href="<?= e(url('groupes', ['onglet' => 'rejoints'])) ?>" class="<?= ($cur === 'groupes' && $curOnglet === 'rejoints') ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-check"/></svg><span>Groupes rejoints</span>
      </a>
      <a href="<?= e(url('groupe-form')) ?>" class="<?= $cur === 'groupe-form' ? 'on' : '' ?>">
        <svg class="ic"><use href="#i-plus"/></svg><span>Créer un groupe</span>
      </a>
    </nav>

    <div class="side-foot">
      <small class="eyebrow">Communauté santé</small>
      <b style="font-size:13px">Espace Patient</b>
      <small>Groupes validés, discussions et entraide bienveillante.</small>
    </div>
  </aside>

  <div class="wrap">
    <header class="top">
      <h1><?= e($pageHeading ?? 'Groupes de soutien') ?></h1>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <svg class="ic m"><use href="#i-moon"/></svg>
        <svg class="ic s"><use href="#i-sun"/></svg>
      </button>
      <span class="me">
        <span class="av" style="--h:<?= $userHue ?>"><?= e($userIni) ?></span>
        <span>
          <b><?= e($userName) ?></b>
          <small>Patient · THE MEDIX</small>
        </span>
      </span>
    </header>
