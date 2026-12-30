<?php if (empty($groupes)): ?>
  <div class="card" style="text-align:center;padding:3rem 1.5rem;">
    <svg class="ic" style="width:2.5rem;height:2.5rem;color:var(--mu);margin:0 auto .75rem;"><use href="#i-users"/></svg>
    <h3 style="margin-bottom:.35rem;">Aucun groupe trouvé</h3>
    <p style="color:var(--mu);margin-bottom:1.25rem;">Essayez d’ajuster votre recherche ou créez un nouveau groupe de soutien.</p>
    <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-form')) ?>" class="btn pri">
      <svg class="ic"><use href="#i-plus"/></svg> Créer un groupe
    </a>
  </div>
<?php else: ?>
  <div class="grid-3">
    <?php foreach ($groupes as $g):
      $isOwner = $g->getEstCreateur();
      $isMember = $g->getEstMembre();
      $adhesionStatus = $g->getStatutAdhesion();
      $logo = $g->getLogo();
      $gIni = gabsi_community_and_forum_initials($g->getNom());
      $gHue = gabsi_community_and_forum_avatar_hue($g->getNom());
    ?>
      <article class="card grp-card">
        <div class="grp-head">
          <div class="av sq" style="--h:<?= $gHue ?>">
            <?php if ($logo && is_file(PUBLIC_PATH . '/' . $logo)): ?>
              <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $logo) ?>" alt="Logo <?= gabsi_community_and_forum_e($g->getNom()) ?>">
            <?php else: ?>
              <?= gabsi_community_and_forum_e($gIni) ?>
            <?php endif; ?>
          </div>
          <div style="min-width:0;flex:1;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.4rem;flex-wrap:wrap;margin-bottom:.25rem;">
              <?= gabsi_community_and_forum_statut_badge($g->getStatut()) ?>
              <?php if ($isMember): ?>
                <span class="chip prog"><i></i>Membre</span>
              <?php elseif ($adhesionStatus === 'en_attente'): ?>
                <span class="chip warn"><i></i>Demande envoyée</span>
              <?php endif; ?>
            </div>
            <h3 style="font-size:1.05rem;line-height:1.25;">
              <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-detail', ['id' => $g->getId()])) ?>" class="lnk" style="color:var(--fg);">
                <?= gabsi_community_and_forum_e($g->getNom()) ?>
              </a>
            </h3>
          </div>
        </div>

        <p class="grp-desc">
          <?= gabsi_community_and_forum_e(mb_strimwidth($g->getDescription(), 0, 140, '...')) ?>
        </p>

        <?php if ($isOwner && $g->getStatut() === 'rejete' && $g->getMotifRejet()): ?>
          <div class="badbox" style="padding:.5rem .75rem;font-size:12px;">
            <svg class="ic"><use href="#i-alert"/></svg>
            <span>Motif du rejet : <?= gabsi_community_and_forum_e($g->getMotifRejet()) ?></span>
          </div>
        <?php endif; ?>

        <div class="grp-stats">
          <span><svg class="ic"><use href="#i-users"/></svg> <strong><?= $g->getNbMembres() ?></strong> membre<?= $g->getNbMembres() > 1 ? 's' : '' ?></span>
          <span><svg class="ic"><use href="#i-chat"/></svg> <strong><?= $g->getNbPublications() ?></strong> pub.</span>
          <span><svg class="ic"><use href="#i-reply"/></svg> <strong><?= $g->getNbCommentaires() ?></strong> comm.</span>
        </div>

        <div class="grp-foot">
          <small>Par <strong><?= $isOwner ? 'Vous' : gabsi_community_and_forum_e($g->getNomCreateur()) ?></strong></small>
          <div class="acts">
            <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-detail', ['id' => $g->getId()])) ?>" class="btn sm">Détails</a>

            <?php if (!$isMember && $adhesionStatus !== 'en_attente' && $g->getStatut() === 'approuve'): ?>
              <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-join')) ?>" onsubmit="return confirmSubmit(this, 'Confirmation', 'Envoyer une demande d’adhésion à ce groupe ?', 'Rejoindre')">
                <?= gabsi_community_and_forum_csrf_field() ?>
                <input type="hidden" name="id" value="<?= $g->getId() ?>">
                <button type="submit" class="btn sm pri">Rejoindre</button>
              </form>
            <?php endif; ?>

            <?php if ($isOwner): ?>
              <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-form', ['id' => $g->getId()])) ?>" class="ib" title="Modifier mon groupe">
                <svg class="ic"><use href="#i-edit"/></svg>
              </a>
              <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-delete')) ?>" onsubmit="return confirmSubmit(this, 'Confirmation', 'Supprimer ce groupe définitivement ?', 'Confirmer')">
                <?= gabsi_community_and_forum_csrf_field() ?>
                <input type="hidden" name="id" value="<?= $g->getId() ?>">
                <button type="submit" class="ib bad" title="Supprimer mon groupe">
                  <svg class="ic"><use href="#i-trash"/></svg>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
