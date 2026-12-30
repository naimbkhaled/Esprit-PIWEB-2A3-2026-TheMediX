<?php $qs = ['q' => $q, 'statut' => $statut]; ?>
<section class="card">
  <div class="card-h">
    <div>
      <small class="eyebrow">Niveau 1 · Point d’entrée Administration</small>
      <h2 style="font-size:1.3rem;margin-top:.1rem;">Modération des groupes de soutien</h2>
    </div>
    <div class="acts">
      <span class="chip prog" id="adminGroupesTotal"><i></i><?= (int)$total ?> groupe<?= $total > 1 ? 's' : '' ?></span>
      <a class="btn ok" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupes-export', $qs)) ?>">
        <svg class="ic"><use href="#i-excel"/></svg> Exporter Excel
      </a>
    </div>
  </div>

  <!-- Recherche instantanée au clavier + Filtre par statut (En attente, Approuvé, Rejeté, Bloqué) -->
  <form class="search-row" method="get" action="index.php" onsubmit="return false;" style="margin-bottom:1.1rem;">
    <input type="hidden" name="page" value="gabsi_community_and_forum">
    <input type="hidden" name="controller" value="admin">
    <input type="hidden" name="action" value="index">
    <div class="search-box">
      <svg class="ic ic-l"><use href="#i-search"/></svg>
      <input type="text" id="liveAdminGroupQ" name="q" class="f-ctrl" placeholder="Rechercher un groupe par nom, description ou créateur..." value="<?= gabsi_community_and_forum_e($q) ?>" autocomplete="off">
    </div>
    <select id="liveAdminGroupStatut" name="statut" class="f-ctrl" style="width:auto;min-width:185px;">
      <?= gabsi_community_and_forum_statut_options($statut, true) ?>
    </select>
    <?php if ($q !== '' || $statut !== ''): ?>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupes')) ?>" class="btn sm">Réinitialiser</a>
    <?php endif; ?>
  </form>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Groupe</th>
          <th>Créateur</th>
          <th>Statut</th>
          <th>Membres</th>
          <th>Contenu</th>
          <th>Créé le</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody id="adminGroupesBody">
        <?php require __DIR__ . '/_admin-groupes-rows.php'; ?>
      </tbody>
    </table>
  </div>

  <div id="adminGroupesPag" style="margin-top:1rem;">
    <?= gabsi_community_and_forum_pagination($page, $pages, 'admin-groupes', $qs) ?>
  </div>
</section>
