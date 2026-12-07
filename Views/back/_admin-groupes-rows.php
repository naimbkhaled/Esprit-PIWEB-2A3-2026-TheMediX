<?php if (empty($groupes)): ?>
  <tr><td colspan="7" style="text-align:center;color:var(--mu);padding:2rem;">Aucun groupe trouvé.</td></tr>
<?php else: ?>
  <?php foreach ($groupes as $g):
    $gLogo = $g->getLogo();
    $gIni = initials($g->getNom());
    $gHue = avatar_hue($g->getNom());
  ?>
    <tr>
      <td>
        <div style="display:flex;align-items:center;gap:.65rem;">
          <div class="av sq" style="--h:<?= $gHue ?>;width:2.3rem;height:2.3rem;">
            <?php if ($gLogo && is_file(__DIR__ . '/../../' . $gLogo)): ?>
              <img src="<?= e($gLogo) ?>" alt="Logo">
            <?php else: ?>
              <?= e($gIni) ?>
            <?php endif; ?>
          </div>
          <div>
            <strong><?= e($g->getNom()) ?></strong>
            <small style="display:block;">#<?= $g->getId() ?> · <?= e(mb_strimwidth($g->getDescription(), 0, 50, '...')) ?></small>
          </div>
        </div>
      </td>
      <td><?= e($g->getNomCreateur()) ?></td>
      <td>
        <?= statut_badge($g->getStatut()) ?>
        <?php if ($g->getStatut() === 'rejete' && $g->getMotifRejet()): ?>
          <small style="display:block;color:var(--bad);margin-top:.2rem;"><?= e(mb_strimwidth($g->getMotifRejet(), 0, 45, '...')) ?></small>
        <?php endif; ?>
      </td>
      <td><span class="chip prog"><i></i><?= $g->getNbMembres() ?></span></td>
      <td><?= $g->getNbPublications() ?> pub. · <?= $g->getNbCommentaires() ?> comm.</td>
      <td><?= e(date('d/m/Y', strtotime($g->getDateCreation()))) ?></td>
      <td style="text-align:right;">
        <div class="acts" style="justify-content:flex-end;">
          <a href="<?= e(url('admin-groupe-detail', ['id' => $g->getId()])) ?>" class="btn sm pri" title="Consulter le groupe et ses publications">
            <svg class="ic"><use href="#i-eye"/></svg> Consulter
          </a>

          <?php if ($g->getStatut() === 'en_attente'): ?>
            <form method="post" action="<?= e(url('admin-approve')) ?>"
                  data-confirm="Approuver la création du groupe « <?= e($g->getNom()) ?> » ?" data-confirm-btn="Approuver">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $g->getId() ?>">
              <button type="submit" class="btn sm ok" title="Approuver">
                <svg class="ic"><use href="#i-check"/></svg> Approuver
              </button>
            </form>
            <button type="button" class="btn sm bad"
                    onclick="ouvrirRejet(<?= $g->getId() ?>, <?= e(json_encode($g->getNom())) ?>, 'admin-groupes')">
              <svg class="ic"><use href="#i-x"/></svg> Rejeter
            </button>
          <?php else: ?>
            <form method="post" action="<?= e(url('admin-block')) ?>"
                  data-confirm="<?= $g->getStatut() === 'bloque' ? 'Débloquer ce groupe ?' : 'Bloquer ce groupe ?' ?>" data-confirm-btn="Confirmer">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $g->getId() ?>">
              <button type="submit" class="ib warn" title="<?= $g->getStatut() === 'bloque' ? 'Débloquer' : 'Bloquer' ?>">
                <svg class="ic"><use href="#i-lock"/></svg>
              </button>
            </form>
          <?php endif; ?>

          <form method="post" action="<?= e(url('admin-group-delete')) ?>"
                data-confirm="Supprimer définitivement ce groupe et toutes ses publications ?" data-confirm-btn="Supprimer">
            <?= csrf_field() ?>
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
