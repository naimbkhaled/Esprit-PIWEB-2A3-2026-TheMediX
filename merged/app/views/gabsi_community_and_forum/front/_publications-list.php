<?php if (empty($publications)): ?>
  <div style="text-align:center;padding:2.5rem 1rem;border:1px dashed var(--bd);border-radius:16px;">
    <svg class="ic" style="width:2.2rem;height:2.2rem;color:var(--mu);margin:0 auto .5rem;"><use href="#i-chat"/></svg>
    <h4 style="margin-bottom:.3rem;">Aucune publication trouvée dans ce groupe</h4>
    <p style="color:var(--mu);margin-bottom:1rem;">Soyez le premier à poser une question ou partager une expérience !</p>
    <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-form', ['groupe_id' => $groupe->getId()])) ?>" class="btn sm pri">
      <svg class="ic"><use href="#i-plus"/></svg> Écrire une publication
    </a>
  </div>
<?php else: ?>
  <div class="stack">
    <?php foreach ($publications as $pub):
      $isAuthor = $pub->getIdUtilisateur() === (int)$currentUid;
      $aIni = gabsi_community_and_forum_initials($pub->getNomAuteur());
      $aHue = gabsi_community_and_forum_avatar_hue($pub->getNomAuteur());
    ?>
      <article class="card" style="padding:1.1rem;background:var(--bg2);">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.6rem;">
          <div class="acts">
            <?= gabsi_community_and_forum_categorie_badge($pub->getCategorie()) ?>
            <?= gabsi_community_and_forum_type_badge($pub->getTypePublication()) ?>
          </div>
          <small><svg class="ic"><use href="#i-clock"/></svg> <?= gabsi_community_and_forum_e(substr($pub->getDatePublication(), 0, 16)) ?></small>
        </div>

        <h3 style="font-size:1.1rem;margin-bottom:.45rem;">
          <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-detail', ['id' => $pub->getId()])) ?>" class="lnk" style="font-size:inherit;color:var(--fg);">
            <?= gabsi_community_and_forum_e($pub->getTitre()) ?>
          </a>
        </h3>

        <p style="color:var(--mu);font-size:13.5px;line-height:1.55;white-space:pre-line;">
          <?= gabsi_community_and_forum_e(mb_strimwidth($pub->getContenu(), 0, 240, '...')) ?>
        </p>

        <?php if ($pub->getImagePath() && is_file(PUBLIC_PATH . '/' . $pub->getImagePath())): ?>
          <div class="pub-media-img">
            <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-detail', ['id' => $pub->getId()])) ?>">
              <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $pub->getImagePath()) ?>" alt="Image de <?= gabsi_community_and_forum_e($pub->getTitre()) ?>">
            </a>
          </div>
        <?php endif; ?>

        <?php if ($pub->getFichierPath() || $pub->getLienExterne()): ?>
          <div class="pub-attach-row">
            <?php if ($pub->getFichierPath() && is_file(PUBLIC_PATH . '/' . $pub->getFichierPath())): ?>
              <a href="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $pub->getFichierPath()) ?>" download="<?= gabsi_community_and_forum_e($pub->getFichierNom() ?? 'fichier') ?>" class="attach-pill">
                <svg class="ic"><use href="#i-clip"/></svg> <?= gabsi_community_and_forum_e($pub->getFichierNom() ?: 'Télécharger la pièce jointe') ?>
              </a>
            <?php endif; ?>
            <?php if ($pub->getLienExterne()): ?>
              <a href="<?= gabsi_community_and_forum_e($pub->getLienExterne()) ?>" target="_blank" rel="noopener noreferrer" class="attach-pill">
                <svg class="ic"><use href="#i-link"/></svg> <?= gabsi_community_and_forum_e(mb_strimwidth($pub->getLienExterne(), 0, 45, '...')) ?>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;padding-top:.85rem;margin-top:.85rem;border-top:1px solid var(--bd);">
          <div style="display:flex;align-items:center;gap:.5rem;">
            <span class="av" style="--h:<?= $aHue ?>;width:1.85rem;height:1.85rem;font-size:11px;"><?= gabsi_community_and_forum_e($aIni) ?></span>
            <small>Par <strong><?= $isAuthor ? 'Vous' : gabsi_community_and_forum_e($pub->getNomAuteur()) ?></strong></small>
          </div>

          <div class="acts">
            <!-- Barre de réaction Like / Dislike -->
            <div class="react-bar">
              <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-like')) ?>" onsubmit="return submitReactionAjax(this, event)">
                <?= gabsi_community_and_forum_csrf_field() ?>
                <input type="hidden" name="id_publication" value="<?= $pub->getId() ?>">
                <input type="hidden" name="reaction" value="like">
                <input type="hidden" name="redirect_to" value="groupe">
                <button type="submit" data-react="like" class="react-btn <?= $pub->getEstLike() ? 'on-like' : '' ?>" title="J’aime">
                  <svg class="ic"><use href="#i-thumb-up"/></svg>
                  <span class="react-count"><?= $pub->getNbLikes() ?></span>
                </button>
              </form>
              <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-like')) ?>" onsubmit="return submitReactionAjax(this, event)">
                <?= gabsi_community_and_forum_csrf_field() ?>
                <input type="hidden" name="id_publication" value="<?= $pub->getId() ?>">
                <input type="hidden" name="reaction" value="dislike">
                <input type="hidden" name="redirect_to" value="groupe">
                <button type="submit" data-react="dislike" class="react-btn <?= $pub->getEstDislike() ? 'on-dislike' : '' ?>" title="Je n’aime pas">
                  <svg class="ic"><use href="#i-thumb-down"/></svg>
                  <span class="react-count"><?= $pub->getNbDislikes() ?></span>
                </button>
              </form>
            </div>

            <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-detail', ['id' => $pub->getId()])) ?>" class="btn sm">
              <svg class="ic"><use href="#i-chat"/></svg> <?= $pub->getNbCommentaires() ?> commentaire<?= $pub->getNbCommentaires() > 1 ? 's' : '' ?>
            </a>

            <?php if ($isAuthor): ?>
              <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-form', ['id' => $pub->getId()])) ?>" class="ib" title="Modifier ma publication">
                <svg class="ic"><use href="#i-edit"/></svg>
              </a>
              <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-delete')) ?>" onsubmit="return confirmSubmit(this, 'Confirmation', 'Supprimer cette publication définitivement ?', 'Confirmer')">
                <?= gabsi_community_and_forum_csrf_field() ?>
                <input type="hidden" name="id" value="<?= $pub->getId() ?>">
                <button type="submit" class="ib bad" title="Supprimer ma publication">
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
