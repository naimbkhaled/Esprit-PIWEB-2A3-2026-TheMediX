<?php
$qs = ['q' => $q, 'statut' => $statut, 'onglet' => $onglet];
?>
<div class="card">
  <div class="card-h" style="margin-bottom:1rem;">
    <div>
      <small class="eyebrow">Communauté THE MEDIX</small>
      <h2 style="font-size:1.35rem;margin-top:.15rem;">Groupes de soutien & entraide</h2>
    </div>
    <div class="acts">
      <a class="btn ok" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes-export', $qs)) ?>">
        <svg class="ic"><use href="#i-excel"/></svg> Exporter Excel
      </a>
      <a class="btn pri" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-form')) ?>">
        <svg class="ic"><use href="#i-plus"/></svg> Créer un groupe
      </a>
    </div>
  </div>

  <!-- Onglets séparés : Tous / Mes groupes créés / Groupes rejoints -->
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1rem;">
    <nav class="tabs" aria-label="Filtres par appartenance">
      <a class="tab <?= $onglet === 'tous' ? 'on' : '' ?>" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes', ['onglet' => 'tous'])) ?>">
        <span>Tous les groupes</span>
        <span class="cnt"><?= (int)($tabCounts['tous'] ?? 0) ?></span>
      </a>
      <a class="tab <?= $onglet === 'crees' ? 'on' : '' ?>" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes', ['onglet' => 'crees'])) ?>">
        <span>Mes groupes créés</span>
        <span class="cnt"><?= (int)($tabCounts['crees'] ?? 0) ?></span>
      </a>
      <a class="tab <?= $onglet === 'rejoints' ? 'on' : '' ?>" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes', ['onglet' => 'rejoints'])) ?>">
        <span>Groupes rejoints</span>
        <span class="cnt"><?= (int)($tabCounts['rejoints'] ?? 0) ?></span>
      </a>
    </nav>

    <span class="chip prog" id="groupesTotalCount"><i></i><?= (int)$total ?> groupe<?= $total > 1 ? 's' : '' ?></span>
  </div>

  <!-- Barre de recherche instantanée (résultats en temps réel au clavier) -->
  <form class="search-row" method="get" action="index.php" onsubmit="return false;">
    <input type="hidden" name="page" value="gabsi_community_and_forum">
    <input type="hidden" name="controller" value="groupe">
    <input type="hidden" name="action" value="index">
    <input type="hidden" id="liveGroupOnglet" name="onglet" value="<?= gabsi_community_and_forum_e($onglet) ?>">

    <div class="search-box">
      <svg class="ic ic-l"><use href="#i-search"/></svg>
      <input type="text" id="liveGroupQ" name="q" class="f-ctrl" placeholder="Tapez pour rechercher un groupe ou un créateur instantanément..." value="<?= gabsi_community_and_forum_e($q) ?>" autocomplete="off">
    </div>

    <select id="liveGroupStatut" name="statut" class="f-ctrl" style="width:auto;min-width:170px;">
      <?= gabsi_community_and_forum_statut_options($statut) ?>
    </select>

    <?php if ($q !== '' || $statut !== ''): ?>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupes', ['onglet' => $onglet])) ?>" class="btn sm">Réinitialiser</a>
    <?php endif; ?>
  </form>
</div>

<div id="groupesListContainer">
  <?php require __DIR__ . '/_groupes-list.php'; ?>
</div>

<div id="groupesPagContainer">
  <?= gabsi_community_and_forum_pagination($page, $pages, 'groupes', $qs) ?>
</div>
