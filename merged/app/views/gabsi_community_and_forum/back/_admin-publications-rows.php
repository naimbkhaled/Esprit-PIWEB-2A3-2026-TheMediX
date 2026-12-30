<?php if (empty($publications)): ?>
  <tr><td colspan="<?= !empty($showGroupCol) ? 7 : 6 ?>" style="text-align:center;color:var(--mu);padding:2rem;">Aucune publication trouvée.</td></tr>
<?php else: ?>
  <?php foreach ($publications as $p):
    $isHidden = $p->getStatut() === 'masquee';
  ?>
    <tr>
      <td>
        <strong><?= gabsi_community_and_forum_e($p->getTitre()) ?></strong>
        <small style="display:block;"><?= gabsi_community_and_forum_e(mb_strimwidth($p->getContenu(), 0, 65, '...')) ?></small>
        <div class="acts" style="margin-top:.25rem;gap:.35rem;">
          <?= gabsi_community_and_forum_categorie_badge($p->getCategorie()) ?>
          <?= gabsi_community_and_forum_type_badge($p->getTypePublication()) ?>
        </div>
      </td>
      <?php if (!empty($showGroupCol)): ?>
        <td>
          <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupe-detail', ['id' => $p->getIdGroupe()])) ?>" class="lnk">
            <?= gabsi_community_and_forum_e($p->getNomGroupe()) ?>
          </a>
        </td>
      <?php endif; ?>
      <td><?= gabsi_community_and_forum_e($p->getNomAuteur()) ?></td>
      <td><?= gabsi_community_and_forum_statut_badge($p->getStatut()) ?></td>
      <td>
        <span title="Likes / Dislikes / Commentaires">
          👍 <?= $p->getNbLikes() ?> · 👎 <?= $p->getNbDislikes() ?> · 💬 <?= $p->getNbCommentaires() ?>
        </span>
      </td>
      <td><?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($p->getDatePublication()))) ?></td>
      <td style="text-align:right;">
        <div class="acts" style="justify-content:flex-end;">
          <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-publication-detail', ['id' => $p->getId()])) ?>" class="btn sm pri" title="Consulter la publication et ses commentaires">
            <svg class="ic"><use href="#i-eye"/></svg> Consulter
          </a>

          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-pub-hide')) ?>"
                data-confirm="<?= $isHidden ? 'Rendre cette publication de nouveau visible aux patients ?' : 'Masquer cette publication aux patients ?' ?>" data-confirm-btn="Confirmer">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $p->getId() ?>">
            <input type="hidden" name="redirect" value="<?= !empty($showGroupCol) ? 'publications' : 'groupe' ?>">
            <button type="submit" class="ib warn" title="<?= $isHidden ? 'Rendre visible' : 'Masquer la publication' ?>">
              <svg class="ic"><use href="#<?= $isHidden ? 'i-eye' : 'i-eye-off' ?>"/></svg>
            </button>
          </form>

          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-pub-delete')) ?>"
                data-confirm="Supprimer définitivement cette publication et tous ses commentaires ?" data-confirm-btn="Supprimer">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $p->getId() ?>">
            <input type="hidden" name="redirect" value="<?= !empty($showGroupCol) ? 'publications' : 'groupe' ?>">
            <button type="submit" class="ib bad" title="Supprimer définitivement">
              <svg class="ic"><use href="#i-trash"/></svg>
            </button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
<?php endif; ?>
