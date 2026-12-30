<div class="g">
  <!-- 4 KPI Cards (chart.html) -->
  <div class="c12 kpis4">
    <div class="card kpi">
      <span class="kic"><svg class="ic"><use href="#i-users"/></svg></span>
      <div>
        <small>Groupes</small>
        <b><?= (int)$totalGroupes ?></b>
        <em><?= (int)$groupesAttente ?> en attente</em>
      </div>
    </div>

    <div class="card kpi ok">
      <span class="kic"><svg class="ic"><use href="#i-book"/></svg></span>
      <div>
        <small>Publications</small>
        <b><?= (int)$totalPubs ?></b>
        <em><?= (int)$pubsMasquees ?> masquée(s)</em>
      </div>
    </div>

    <div class="card kpi">
      <span class="kic"><svg class="ic"><use href="#i-chat"/></svg></span>
      <div>
        <small>Commentaires</small>
        <b><?= (int)$totalComms ?></b>
        <em><?= (int)$totalPatients ?> patients inscrits</em>
      </div>
    </div>

    <div class="card kpi <?= $pendingReports > 0 ? 'bad' : 'ok' ?>">
      <span class="kic"><svg class="ic"><use href="#i-alert"/></svg></span>
      <div>
        <small>Signalements</small>
        <b><?= (int)$pendingReports ?></b>
        <em><a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-signalements')) ?>" class="lnk" style="font-size:12px;">Traiter maintenant &rarr;</a></em>
      </div>
    </div>
  </div>

  <!-- Line Chart : Activité hebdomadaire (chart.html) -->
  <section class="card c8">
    <div class="card-h">
      <h2>Tendance · Activités par semaine</h2>
      <div class="legend">
        <span><i class="dot l1"></i>Total (Pubs + Comms)</span>
        <span><i class="dot l2"></i>Publications</span>
      </div>
    </div>
    <div id="chart-line"></div>
  </section>

  <!-- Ring Chart : Taux d'approbation des groupes -->
  <section class="card c4 center">
    <div class="card-h"><h2>Taux d’approbation</h2></div>
    <div class="rg xl" id="chart-ring"></div>
    <div class="split">
      <div><b><?= (int)$groupesApprouves ?></b><small>approuvés</small></div>
      <div><b><?= (int)$groupesAttente ?></b><small>en attente</small></div>
      <div><b class="redtx"><?= (int)($groupesRejetes + $groupesBloques) ?></b><small>rejetés / bl.</small></div>
    </div>
  </section>

  <!-- Pill Bars Chart : GabsiGroupes les plus actifs -->
  <section class="card c5">
    <div class="card-h">
      <h2>Groupes les plus actifs</h2>
      <div class="legend">
        <span><i class="dot b1"></i>Total activités</span>
        <span><i class="dot b2"></i>Publications</span>
      </div>
    </div>
    <div id="chart-bars"></div>
  </section>

  <!-- Donut Chart : Répartition des statuts -->
  <section class="card c3 center">
    <div class="card-h"><h2>Répartition statuts</h2></div>
    <div class="rg xl" id="chart-donut"></div>
    <ul class="leg">
      <li><i class="dotc sg-ok"></i>Approuvés <b><?= (int)$groupesApprouves ?></b></li>
      <li><i class="dotc sg-p"></i>En attente <b><?= (int)$groupesAttente ?></b></li>
      <li><i class="dotc sg-bad"></i>Rejetés / Bloqués <b><?= (int)($groupesRejetes + $groupesBloques) ?></b></li>
    </ul>
  </section>

  <!-- Détails statistiques des groupes (c4 -> tableau complet c12) -->
  <section class="card c4">
    <div class="card-h">
      <h2>Actions rapides</h2>
    </div>
    <div class="stack" style="gap:.65rem;">
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupes', ['statut' => 'en_attente'])) ?>" class="btn pri" style="justify-content:space-between;">
        <span>Valider les groupes en attente</span>
        <span><?= (int)$groupesAttente ?> &rarr;</span>
      </a>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-signalements')) ?>" class="btn bad" style="justify-content:space-between;">
        <span>Traiter les signalements</span>
        <span><?= (int)$pendingReports ?> &rarr;</span>
      </a>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupes-export')) ?>" class="btn ok" style="justify-content:space-between;">
        <span>Exporter Groupes Excel</span>
        <svg class="ic"><use href="#i-excel"/></svg>
      </a>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-publications-export')) ?>" class="btn" style="justify-content:space-between;">
        <span>Exporter Publications Excel</span>
        <svg class="ic"><use href="#i-excel"/></svg>
      </a>
    </div>
  </section>

  <!-- Tableau détaillé des statistiques par groupe -->
  <section class="card c12">
    <div class="card-h">
      <div>
        <small class="eyebrow">Jointure Groupes · Publications · Commentaires</small>
        <h2 style="margin-top:.1rem;">Statistiques détaillées par groupe</h2>
      </div>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupes')) ?>" class="btn sm pri">Gérer tous les groupes</a>
    </div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Groupe</th>
            <th>Créateur</th>
            <th>Statut</th>
            <th>Membres</th>
            <th>Publications</th>
            <th>Commentaires</th>
            <th>Créé le</th>
            <th style="text-align:right;">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($detailGroupes)): ?>
            <tr><td colspan="8" style="text-align:center;color:var(--mu);">Aucun groupe enregistré.</td></tr>
          <?php else: ?>
            <?php foreach ($detailGroupes as $dg): ?>
              <tr>
                <td><strong><?= gabsi_community_and_forum_e($dg['nom']) ?></strong></td>
                <td><?= gabsi_community_and_forum_e($dg['nom_createur']) ?></td>
                <td><?= gabsi_community_and_forum_statut_badge($dg['statut']) ?></td>
                <td><span class="chip prog"><i></i><?= (int)$dg['nb_membres'] ?></span></td>
                <td><strong><?= (int)$dg['nb_publications'] ?></strong></td>
                <td><strong><?= (int)$dg['nb_commentaires'] ?></strong></td>
                <td><?= gabsi_community_and_forum_e(date('d/m/Y', strtotime($dg['date_creation']))) ?></td>
                <td style="text-align:right;">
                  <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupe-detail', ['id' => (int)$dg['id']])) ?>" class="btn sm">Consulter</a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<script>
window.ADMIN_CHART_DATA = <?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_asset_v('assets/js/admin-charts.js')) ?>"></script>
