<?php if (empty($groupes)): ?>
  <tr><td colspan="7" style="text-align:center;color:var(--mu);padding:2rem;">Aucun groupe trouvé.</td></tr>
<?php else: ?>
  <?php foreach ($groupes as $g):
    $gLogo = $g->getLogo();
    $gIni = gabsi_community_and_forum_initials($g->getNom());
    $gHue = gabsi_community_and_forum_avatar_hue($g->getNom());
  ?>
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:.65rem;">
          <div class="av sq" style="--h:<?= $gHue ?>;width:2.3rem;height:2.3rem;">
            <?php if ($gLogo && is_file(PUBLIC_PATH . '/' . $gLogo)): ?>
              <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $gLogo) ?>" alt="Logo">
            <?php else: ?>
              <?= gabsi_community_and_forum_e($gIni) ?>
            <?php endif; ?>
          </div>
          <div>
            <strong><?= gabsi_community_and_forum_e($g->getNom()) ?></strong>
            <small style="display:block;">#<?= $g->getId() ?> · <?= gabsi_community_and_forum_e(mb_strimwidth($g->getDescription(), 0, 50, '...')) ?></small>
          </div>
        </div>
      </td>
      <td><?= gabsi_community_and_forum_e($g->getNomCreateur()) ?></td>
      <td>
        <?= gabsi_community_and_forum_statut_badge($g->getStatut()) ?>
        <?php if ($g->getStatut() === 'rejete' && $g->getMotifRejet()): ?>
          <small style="display:block;color:var(--bad);margin-top:.2rem;"><?= gabsi_community_and_forum_e(mb_strimwidth($g->getMotifRejet(), 0, 45, '...')) ?></small>
        <?php endif; ?>
      </td>
      <td><span class="chip prog"><i></i><?= $g->getNbMembres() ?></span></td>
      <td><?= $g->getNbPublications() ?> pub. · <?= $g->getNbCommentaires() ?> comm.</td>
      <td><?= gabsi_community_and_forum_e(date('d/m/Y', strtotime($g->getDateCreation()))) ?></td>
      <td style="text-align:right;">
        <div class="acts" style="justify-content:flex-end;">
          <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupe-detail', ['id' => $g->getId()])) ?>" class="btn sm pri" title="Consulter le groupe et ses publications">
            <svg class="ic"><use href="#i-eye"/></svg> Consulter
          </a>

          <?php if ($g->getStatut() === 'en_attente'): ?>
            <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-approve')) ?>"
                  data-confirm="Approuver la création du groupe « <?= gabsi_community_and_forum_e($g->getNom()) ?> » ?" data-confirm-btn="Approuver">
              <?= gabsi_community_and_forum_csrf_field() ?>
              <input type="hidden" name="id" value="<?= $g->getId() ?>">
              <button type="submit" class="btn sm ok" title="Approuver">
                <svg class="ic"><use href="#i-check"/></svg> Approuver
              </button>
            </form>
            <button type="button" class="btn sm bad"
                    onclick="ouvrirRejet(<?= $g->getId() ?>, <?= gabsi_community_and_forum_e(json_encode($g->getNom())) ?>, 'admin-groupes')">
              <svg class="ic"><use href="#i-x"/></svg> Rejeter
            </button>
          <?php else: ?>
            <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-block')) ?>"
                  data-confirm="<?= $g->getStatut() === 'bloque' ? 'Débloquer ce groupe ?' : 'Bloquer ce groupe ?' ?>" data-confirm-btn="Confirmer">
              <?= gabsi_community_and_forum_csrf_field() ?>
              <input type="hidden" name="id" value="<?= $g->getId() ?>">
              <button type="submit" class="ib warn" title="<?= $g->getStatut() === 'bloque' ? 'Débloquer' : 'Bloquer' ?>">
                <svg class="ic"><use href="#i-lock"/></svg>
              </button>
            </form>
          <?php endif; ?>

          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-group-delete')) ?>"
                data-confirm="Supprimer définitivement ce groupe et toutes ses publications ?" data-confirm-btn="Supprimer">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $g->getId() ?>">
            <button type="submit" class="ib bad" title="Supprimer">
              <svg class="ic"><use href="#i-trash"/></svg>
            </button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
<?php endif; ?>
