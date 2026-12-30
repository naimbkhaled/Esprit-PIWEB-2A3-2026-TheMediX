<?php $qs = ['q' => $q, 'groupe_id' => $gid, 'statut' => $statut, 'tri' => $tri]; ?>
<section class="card">
  <div class="card-h">
    <div>
      <small class="eyebrow">Modération globale · Auto-publication active</small>
      <h2 style="font-size:1.3rem;margin-top:.1rem;">Toutes les publications de la communauté</h2>
    </div>
    <div class="acts">
      <span class="chip prog" id="adminPubsTotal"><i></i><?= (int)$total ?> publication<?= $total > 1 ? 's' : '' ?></span>
      <a class="btn ok" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-publications-export', $qs)) ?>">
        <svg class="ic"><use href="#i-excel"/></svg> Exporter Excel
      </a>
    </div>
  </div>

  <div class="nextbox" style="margin-bottom:1rem;">
    <svg class="ic"><use href="#i-check"/></svg>
    <span>Les publications normales des patients sont publiées automatiquement sans demande ; l’administrateur modère uniquement lorsqu’un contenu est signalé ou inapproprié.</span>
  </div>

  <form onsubmit="return false;" style="display:grid;gap:.65rem;margin-bottom:1.1rem;">
    <div class="search-box">
      <svg class="ic ic-l"><use href="#i-search"/></svg>
      <input type="text" id="liveAdminPubQ" class="f-ctrl" placeholder="Rechercher par titre, contenu ou nom de groupe..." value="<?= gabsi_community_and_forum_e($q) ?>" autocomplete="off">
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem;">
      <select id="liveAdminPubGrp" class="f-ctrl">
        <option value="0">Tous les groupes</option>
        <?php foreach ($groupesList as $gr): ?>
          <option value="<?= (int)$gr['id'] ?>" <?= $gid === (int)$gr['id'] ? 'selected' : '' ?>><?= gabsi_community_and_forum_e($gr['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <select id="liveAdminPubStatut" class="f-ctrl">
        <option value="">Tous les statuts</option>
        <option value="signalee" <?= $statut === 'signalee' ? 'selected' : '' ?>>Signalées</option>
        <option value="masquee" <?= $statut === 'masquee' ? 'selected' : '' ?>>Masquées</option>
        <option value="publiee" <?= $statut === 'publiee' ? 'selected' : '' ?>>Publiées</option>
      </select>
      <select id="liveAdminPubTri" class="f-ctrl">
        <option value="signalee" <?= $tri === 'signalee' ? 'selected' : '' ?>>Signalées en premier</option>
        <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
        <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
      </select>
    </div>
  </form>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Publication</th>
          <th>Groupe</th>
          <th>Auteur</th>
          <th>Statut</th>
          <th>Interactions</th>
          <th>Date</th>
          <th style="text-align:right;">Actions</th>
        </tr>
      </thead>
      <tbody id="adminPubsBody">
        <?php $showGroupCol = true; require __DIR__ . '/_admin-publications-rows.php'; ?>
      </tbody>
    </table>
  </div>

  <div id="adminPubsPag" style="margin-top:1rem;">
    <?= gabsi_community_and_forum_pagination($page, $pages, 'admin-publications', $qs) ?>
  </div>
</section>
