<div class="card">
  <div class="card-h">
    <div>
      <small class="eyebrow">Modération prioritaire · Page indépendante</small>
      <h2 style="font-size:1.3rem;margin-top:.1rem;">Centre des signalements</h2>
    </div>
    <nav class="tabs">
      <a class="tab <?= $filtre === 'en_attente' ? 'on' : '' ?>" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-signalements', ['statut' => 'en_attente'])) ?>">
        En attente <span class="cnt"><?= count(array_filter($pubSignalements, fn($s) => $s->getStatut() === 'en_attente')) + count(array_filter($commSignalements, fn($s) => $s->getStatut() === 'en_attente')) ?></span>
      </a>
      <a class="tab <?= $filtre === 'traite' ? 'on' : '' ?>" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-signalements', ['statut' => 'traite'])) ?>">Traités</a>
      <a class="tab <?= $filtre === 'tous' ? 'on' : '' ?>" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-signalements', ['statut' => 'tous'])) ?>">Tous</a>
    </nav>
  </div>
</div>

<!-- 1. Publications signalées par les patients -->
<section class="card">
  <div class="card-h">
    <div>
      <small class="eyebrow">Publications</small>
      <h2 style="margin-top:.1rem;">Publications signalées par les patients</h2>
    </div>
    <span class="chip <?= count($pubSignalements) > 0 ? 'retard' : 'fait' ?>"><i></i><?= count($pubSignalements) ?> signalement(s)</span>
  </div>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Publication & Groupe</th>
          <th>Auteur</th>
          <th>Signalé par</th>
          <th>Motif du signalement</th>
          <th>Statut</th>
          <th style="text-align:right;">Décision rapide</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pubSignalements)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--mu);padding:2rem;">Aucune publication signalée pour ce filtre.</td></tr>
        <?php else: ?>
          <?php foreach ($pubSignalements as $ps): ?>
            <tr>
              <td>
                <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-publication-detail', ['id' => $ps->getIdPublication()])) ?>" class="lnk">
                  <?= gabsi_community_and_forum_e($ps->getTitrePublication()) ?>
                </a>
                <small style="display:block;">Groupe : <?= gabsi_community_and_forum_e($ps->getNomGroupe()) ?></small>
              </td>
              <td><?= gabsi_community_and_forum_e($ps->getNomAuteurCible()) ?></td>
              <td><?= gabsi_community_and_forum_e($ps->getNomSignaleur()) ?><small style="display:block;"><?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($ps->getDateSignalement()))) ?></small></td>
              <td><strong><?= gabsi_community_and_forum_e($ps->getMotif()) ?></strong></td>
              <td><?= gabsi_community_and_forum_statut_badge($ps->getStatut()) ?></td>
              <td style="text-align:right;">
                <div class="acts" style="justify-content:flex-end;">
                  <?php if ($ps->getStatut() === 'en_attente'): ?>
                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-pub-resolve')) ?>"
                          data-confirm="Conserver cette publication et ignorer le signalement ?" data-confirm-btn="Conserver">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="report_id" value="<?= $ps->getId() ?>">
                      <input type="hidden" name="id_publication" value="<?= $ps->getIdPublication() ?>">
                      <input type="hidden" name="decision" value="keep">
                      <button type="submit" class="btn sm ok">Conserver</button>
                    </form>
                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-pub-resolve')) ?>"
                          data-confirm="Masquer cette publication aux patients ?" data-confirm-btn="Masquer">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="report_id" value="<?= $ps->getId() ?>">
                      <input type="hidden" name="id_publication" value="<?= $ps->getIdPublication() ?>">
                      <input type="hidden" name="decision" value="hide">
                      <button type="submit" class="btn sm">Masquer</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-pub-resolve')) ?>"
                        data-confirm="Supprimer définitivement cette publication ?" data-confirm-btn="Supprimer">
                    <?= gabsi_community_and_forum_csrf_field() ?>
                    <input type="hidden" name="report_id" value="<?= $ps->getId() ?>">
                    <input type="hidden" name="id_publication" value="<?= $ps->getIdPublication() ?>">
                    <input type="hidden" name="decision" value="delete">
                    <button type="submit" class="btn sm bad">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- 2. Commentaires signalés par les patients -->
<section class="card">
  <div class="card-h">
    <div>
      <small class="eyebrow">Commentaires</small>
      <h2 style="margin-top:.1rem;">Commentaires signalés par les patients</h2>
    </div>
    <div class="acts">
      <span class="chip <?= count($commSignalements) > 0 ? 'retard' : 'fait' ?>"><i></i><?= count($commSignalements) ?> signalement(s)</span>
      <a class="btn sm ok" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-commentaires-export')) ?>">
        <svg class="ic"><use href="#i-excel"/></svg> Exporter commentaires Excel
      </a>
    </div>
  </div>

  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Commentaire & Contexte</th>
          <th>Auteur</th>
          <th>Signalé par</th>
          <th>Motif du signalement</th>
          <th>Statut</th>
          <th style="text-align:right;">Décision rapide</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($commSignalements)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--mu);padding:2rem;">Aucun commentaire signalé pour ce filtre.</td></tr>
        <?php else: ?>
          <?php foreach ($commSignalements as $cs): ?>
            <tr>
              <td style="max-width:320px;">
                <p style="font-size:13px;font-weight:500;">« <?= gabsi_community_and_forum_e(mb_strimwidth($cs->getExtraitCible(), 0, 120, '...')) ?> »</p>
                <small>
                  Sur <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-publication-detail', ['id' => $cs->getIdPublication()])) ?>" class="lnk"><?= gabsi_community_and_forum_e($cs->getTitrePublication()) ?></a>
                  · <?= gabsi_community_and_forum_e($cs->getNomGroupe()) ?>
                </small>
              </td>
              <td><?= gabsi_community_and_forum_e($cs->getNomAuteurCible()) ?></td>
              <td><?= gabsi_community_and_forum_e($cs->getNomSignaleur()) ?><small style="display:block;"><?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($cs->getDateSignalement()))) ?></small></td>
              <td><strong><?= gabsi_community_and_forum_e($cs->getMotif()) ?></strong></td>
              <td><?= gabsi_community_and_forum_statut_badge($cs->getStatut()) ?></td>
              <td style="text-align:right;">
                <div class="acts" style="justify-content:flex-end;">
                  <?php if ($cs->getStatut() === 'en_attente'): ?>
                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-comm-resolve')) ?>"
                          data-confirm="Conserver ce commentaire et clôturer le signalement ?" data-confirm-btn="Conserver">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="report_id" value="<?= $cs->getId() ?>">
                      <input type="hidden" name="id_commentaire" value="<?= $cs->getIdCible() ?>">
                      <input type="hidden" name="id_publication" value="<?= $cs->getIdPublication() ?>">
                      <input type="hidden" name="decision" value="keep">
                      <button type="submit" class="btn sm ok">Conserver</button>
                    </form>
                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-comm-resolve')) ?>"
                          data-confirm="Masquer ce commentaire aux patients ?" data-confirm-btn="Masquer">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="report_id" value="<?= $cs->getId() ?>">
                      <input type="hidden" name="id_commentaire" value="<?= $cs->getIdCible() ?>">
                      <input type="hidden" name="id_publication" value="<?= $cs->getIdPublication() ?>">
                      <input type="hidden" name="decision" value="hide">
                      <button type="submit" class="btn sm">Masquer</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-comm-resolve')) ?>"
                        data-confirm="Supprimer définitivement ce commentaire ?" data-confirm-btn="Supprimer">
                    <?= gabsi_community_and_forum_csrf_field() ?>
                    <input type="hidden" name="report_id" value="<?= $cs->getId() ?>">
                    <input type="hidden" name="id_commentaire" value="<?= $cs->getIdCible() ?>">
                    <input type="hidden" name="id_publication" value="<?= $cs->getIdPublication() ?>">
                    <input type="hidden" name="decision" value="delete">
                    <button type="submit" class="btn sm bad">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
