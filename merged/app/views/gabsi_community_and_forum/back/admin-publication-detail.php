<?php $isHidden = $publication->getStatut() === 'masquee'; ?>

<p class="crumb">
  <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupe-detail', ['id' => $publication->getIdGroupe()])) ?>">
    <svg class="ic"><use href="#i-arrow-left"/></svg> Retour au groupe « <?= gabsi_community_and_forum_e($publication->getNomGroupe()) ?> » (Niveau 2)
  </a>
</p>

<div class="g">
  <!-- Détails de la publication -->
  <article class="card c12">
    <div class="card-h">
      <div class="acts">
        <?= gabsi_community_and_forum_statut_badge($publication->getStatut()) ?>
        <?= gabsi_community_and_forum_categorie_badge($publication->getCategorie()) ?>
        <?= gabsi_community_and_forum_type_badge($publication->getTypePublication()) ?>
        <span class="chip"><i></i>Groupe : <?= gabsi_community_and_forum_e($publication->getNomGroupe()) ?></span>
      </div>

      <div class="acts">
        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-pub-hide')) ?>"
              data-confirm="<?= $isHidden ? 'Rendre cette publication visible aux patients ?' : 'Masquer cette publication aux patients ?' ?>" data-confirm-btn="Confirmer">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id" value="<?= $publication->getId() ?>">
          <input type="hidden" name="redirect" value="detail">
          <button type="submit" class="btn sm <?= $isHidden ? 'ok' : '' ?>">
            <svg class="ic"><use href="#<?= $isHidden ? 'i-eye' : 'i-eye-off' ?>"/></svg>
            <?= $isHidden ? 'Rendre visible' : 'Masquer' ?>
          </button>
        </form>

        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-pub-delete')) ?>"
              data-confirm="Supprimer définitivement cette publication ?" data-confirm-btn="Supprimer">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id" value="<?= $publication->getId() ?>">
          <button type="submit" class="btn sm bad">
            <svg class="ic"><use href="#i-trash"/></svg> Supprimer
          </button>
        </form>
      </div>
    </div>

    <h2 style="font-size:1.35rem;margin-bottom:.6rem;"><?= gabsi_community_and_forum_e($publication->getTitre()) ?></h2>
    <p style="font-size:14px;line-height:1.65;white-space:pre-line;margin-bottom:.85rem;">
      <?= gabsi_community_and_forum_e($publication->getContenu()) ?>
    </p>

    <?php if ($publication->getImagePath() && is_file(PUBLIC_PATH . '/' . $publication->getImagePath())): ?>
      <div class="pub-media-img" style="max-width:460px;margin-bottom:.85rem;">
        <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $publication->getImagePath()) ?>" alt="Image jointe">
      </div>
    <?php endif; ?>

    <?php if ($publication->getFichierPath() || $publication->getLienExterne()): ?>
      <div class="pub-attach-row" style="margin-bottom:.85rem;">
        <?php if ($publication->getFichierPath()): ?>
          <a href="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $publication->getFichierPath()) ?>" download="<?= gabsi_community_and_forum_e($publication->getFichierNom() ?? 'fichier') ?>" class="attach-pill">
            <svg class="ic"><use href="#i-clip"/></svg> <?= gabsi_community_and_forum_e($publication->getFichierNom() ?: 'Fichier joint') ?>
          </a>
        <?php endif; ?>
        <?php if ($publication->getLienExterne()): ?>
          <a href="<?= gabsi_community_and_forum_e($publication->getLienExterne()) ?>" target="_blank" rel="noopener noreferrer" class="attach-pill">
            <svg class="ic"><use href="#i-link"/></svg> <?= gabsi_community_and_forum_e($publication->getLienExterne()) ?>
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <small>
      Auteur : <strong><?= gabsi_community_and_forum_e($publication->getNomAuteur()) ?></strong> ·
      Publiée le <?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($publication->getDatePublication()))) ?> ·
      👍 <?= $publication->getNbLikes() ?> · 👎 <?= $publication->getNbDislikes() ?>
    </small>
  </article>

  <!-- Signalements sur cette publication -->
  <?php if (!empty($pubReports)): ?>
    <section class="card c12" style="border-color:color-mix(in oklab, var(--bad) 45%, var(--bd));">
      <div class="card-h">
        <h2 style="color:var(--bad);">Signalements reçus sur cette publication</h2>
        <span class="chip retard"><i></i><?= count($pubReports) ?></span>
      </div>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Signalé par</th><th>Motif</th><th>Statut</th><th>Date</th><th style="text-align:right;">Décision</th></tr>
          </thead>
          <tbody>
            <?php foreach ($pubReports as $pr): ?>
              <tr>
                <td><strong><?= gabsi_community_and_forum_e($pr['nom_signaleur']) ?></strong></td>
                <td><?= gabsi_community_and_forum_e($pr['motif']) ?></td>
                <td><?= gabsi_community_and_forum_statut_badge($pr['statut']) ?></td>
                <td><?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($pr['date_signalement']))) ?></td>
                <td style="text-align:right;">
                  <?php if ($pr['statut'] === 'en_attente'): ?>
                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-report-pub-resolve')) ?>"
                          data-confirm="Ignorer ce signalement et conserver la publication ?" data-confirm-btn="Conserver">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="report_id" value="<?= (int)$pr['id'] ?>">
                      <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
                      <input type="hidden" name="decision" value="keep">
                      <input type="hidden" name="redirect" value="detail">
                      <button type="submit" class="btn sm ok">Conserver & clôturer</button>
                    </form>
                  <?php else: ?>
                    <span class="chip fait"><i></i>Traité</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>

  <!-- NIVEAU 3 : GabsiCommentaires de cette publication -->
  <section class="card c12">
    <div class="card-h">
      <div>
        <small class="eyebrow">Niveau 3 · Commentaires associés</small>
        <h2 style="margin-top:.1rem;">Commentaires de cette publication</h2>
      </div>
      <div class="acts">
        <span class="chip prog"><i></i><?= count($commentaires) ?> commentaire<?= count($commentaires) > 1 ? 's' : '' ?></span>
        <a class="btn sm ok" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-commentaires-export', ['publication_id' => $publication->getId()])) ?>">
          <svg class="ic"><use href="#i-excel"/></svg> Exporter Excel
        </a>
      </div>
    </div>

    <div class="tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Auteur</th>
            <th>Commentaire</th>
            <th>Statut</th>
            <th>Date</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($commentaires)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--mu);padding:2rem;">Aucun commentaire sur cette publication.</td></tr>
          <?php else: ?>
            <?php foreach ($commentaires as $c):
              $cHidden = $c->getStatut() === 'masque';
            ?>
              <tr>
                <td>
                  <strong><?= gabsi_community_and_forum_e($c->getNomAuteur()) ?></strong>
                  <?php if ($c->getIdParent()): ?>
                    <small style="display:block;">Réponse (#<?= $c->getIdParent() ?>)</small>
                  <?php endif; ?>
                </td>
                <td style="max-width:420px;white-space:pre-line;"><?= gabsi_community_and_forum_e($c->getContenu()) ?></td>
                <td><?= gabsi_community_and_forum_statut_badge($c->getStatut()) ?></td>
                <td><?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($c->getDateCommentaire()))) ?></td>
                <td style="text-align:right;">
                  <div class="acts" style="justify-content:flex-end;">
                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-comm-hide')) ?>"
                          data-confirm="<?= $cHidden ? 'Rendre ce commentaire visible ?' : 'Masquer ce commentaire aux patients ?' ?>" data-confirm-btn="Confirmer">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="id" value="<?= $c->getId() ?>">
                      <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
                      <button type="submit" class="btn sm <?= $cHidden ? 'ok' : '' ?>">
                        <svg class="ic"><use href="#<?= $cHidden ? 'i-eye' : 'i-eye-off' ?>"/></svg>
                        <?= $cHidden ? 'Afficher' : 'Masquer' ?>
                      </button>
                    </form>

                    <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-comm-delete')) ?>"
                          data-confirm="Supprimer ce commentaire définitivement ?" data-confirm-btn="Supprimer">
                      <?= gabsi_community_and_forum_csrf_field() ?>
                      <input type="hidden" name="id" value="<?= $c->getId() ?>">
                      <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
                      <button type="submit" class="btn sm bad">
                        <svg class="ic"><use href="#i-trash"/></svg> Supprimer
                      </button>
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
</div>
