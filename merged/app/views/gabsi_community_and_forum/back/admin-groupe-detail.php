<?php
$gLogo = $groupe->getLogo();
$gIni = gabsi_community_and_forum_initials($groupe->getNom());
$gHue = gabsi_community_and_forum_avatar_hue($groupe->getNom());
$qs = ['id' => $groupe->getId(), 'q' => $q, 'statut' => $statut, 'auteur' => $auteurId, 'tri' => $tri];
?>

<p class="crumb">
  <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-groupes')) ?>">
    <svg class="ic"><use href="#i-arrow-left"/></svg> Retour à la liste des groupes (Niveau 1)
  </a>
</p>

<div class="g">
  <!-- COLONNE GAUCHE : Infos du groupe + Actions Modération + Membres -->
  <aside class="c4 stack">
    <section class="card prof">
      <div style="display:flex;align-items:center;gap:.85rem;">
        <div class="av big" style="--h:<?= $gHue ?>">
          <?php if ($gLogo && is_file(PUBLIC_PATH . '/' . $gLogo)): ?>
            <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $gLogo) ?>" alt="Logo">
          <?php else: ?>
            <?= gabsi_community_and_forum_e($gIni) ?>
          <?php endif; ?>
        </div>
        <div>
          <div style="margin-bottom:.25rem;"><?= gabsi_community_and_forum_statut_badge($groupe->getStatut()) ?></div>
          <h2><?= gabsi_community_and_forum_e($groupe->getNom()) ?></h2>
        </div>
      </div>

      <p style="margin-top:.35rem;"><?= gabsi_community_and_forum_e($groupe->getDescription()) ?></p>

      <?php if ($groupe->getStatut() === 'rejete' && $groupe->getMotifRejet()): ?>
        <div class="badbox" style="margin-top:.4rem;">
          <svg class="ic"><use href="#i-alert"/></svg>
          <span>Cause du rejet : <?= gabsi_community_and_forum_e($groupe->getMotifRejet()) ?></span>
        </div>
      <?php endif; ?>

      <dl>
        <dt>Créateur</dt><dd><?= gabsi_community_and_forum_e($groupe->getNomCreateur()) ?></dd>
        <dt>Membres</dt><dd><span class="chip prog"><i></i><?= $groupe->getNbMembres() ?></span></dd>
        <dt>Publications</dt><dd><?= $groupe->getNbPublications() ?></dd>
        <dt>Commentaires</dt><dd><?= $groupe->getNbCommentaires() ?></dd>
        <dt>Créé le</dt><dd><?= gabsi_community_and_forum_e(date('d/m/Y H:i', strtotime($groupe->getDateCreation()))) ?></dd>
      </dl>

      <div class="acts" style="margin-top:1rem;">
        <?php if ($groupe->getStatut() === 'en_attente'): ?>
          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-approve')) ?>"
                data-confirm="Approuver ce groupe ?" data-confirm-btn="Approuver">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
            <input type="hidden" name="redirect" value="detail">
            <button type="submit" class="btn sm ok">
              <svg class="ic"><use href="#i-check"/></svg> Approuver
            </button>
          </form>
          <button type="button" class="btn sm bad"
                  onclick="ouvrirRejet(<?= $groupe->getId() ?>, <?= gabsi_community_and_forum_e(json_encode($groupe->getNom())) ?>, 'detail')">
            <svg class="ic"><use href="#i-x"/></svg> Rejeter
          </button>
        <?php else: ?>
          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-block')) ?>"
                data-confirm="<?= $groupe->getStatut() === 'bloque' ? 'Débloquer ce groupe ?' : 'Bloquer ce groupe ?' ?>" data-confirm-btn="Confirmer">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
            <input type="hidden" name="redirect" value="detail">
            <button type="submit" class="btn sm">
              <svg class="ic"><use href="#i-lock"/></svg> <?= $groupe->getStatut() === 'bloque' ? 'Débloquer' : 'Bloquer' ?>
            </button>
          </form>
        <?php endif; ?>

        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-group-delete')) ?>"
              data-confirm="Supprimer ce groupe définitivement ?" data-confirm-btn="Supprimer">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
          <button type="submit" class="btn sm bad">
            <svg class="ic"><use href="#i-trash"/></svg> Supprimer
          </button>
        </form>
      </div>
    </section>

    <section class="card">
      <div class="card-h" style="margin-bottom:.6rem;">
        <h2>Règles du groupe</h2>
      </div>
      <p style="color:var(--mu);font-size:13px;white-space:pre-line;"><?= gabsi_community_and_forum_e($groupe->getRegles()) ?></p>
    </section>

    <section class="card">
      <div class="card-h" style="margin-bottom:.7rem;">
        <h2>Membres du groupe</h2>
        <span class="chip prog"><i></i><?= count($membres) ?></span>
      </div>
      <div class="mem-list">
        <?php foreach ($membres as $m): ?>
          <div class="mem-row">
            <div class="mem-info">
              <span class="av" style="--h:<?= gabsi_community_and_forum_avatar_hue($m['nom']) ?>;width:1.9rem;height:1.9rem;font-size:11px;"><?= gabsi_community_and_forum_e(gabsi_community_and_forum_initials($m['nom'])) ?></span>
              <span>
                <strong style="font-size:13px;"><?= gabsi_community_and_forum_e($m['nom']) ?></strong>
                <small style="display:block;"><?= gabsi_community_and_forum_e($m['email']) ?></small>
              </span>
            </div>
            <?= !empty($m['est_createur']) ? '<span class="chip prog"><i></i>Créateur</span>' : '<span class="chip fait"><i></i>Membre</span>' ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </aside>

  <!-- COLONNE DROITE : Niveau 2 — Publications de ce groupe -->
  <section class="card c8">
    <div class="card-h">
      <div>
        <small class="eyebrow">Niveau 2 · Modération du contenu</small>
        <h2 style="font-size:1.2rem;margin-top:.1rem;">Publications de « <?= gabsi_community_and_forum_e($groupe->getNom()) ?> »</h2>
      </div>
      <div class="acts">
        <span class="chip prog" id="adminGrpPubsTotal"><i></i><?= (int)$totalPub ?> publication<?= $totalPub > 1 ? 's' : '' ?></span>
        <a class="btn sm ok" href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('admin-publications-export', ['groupe_id' => $groupe->getId()])) ?>">
          <svg class="ic"><use href="#i-excel"/></svg> Exporter Excel
        </a>
      </div>
    </div>

    <form onsubmit="return false;" style="display:grid;gap:.65rem;margin-bottom:1.1rem;">
      <input type="hidden" id="liveAdminGrpId" value="<?= $groupe->getId() ?>">
      <div class="search-box">
        <svg class="ic ic-l"><use href="#i-search"/></svg>
        <input type="text" id="liveAdminGrpPubQ" class="f-ctrl" placeholder="Rechercher une publication par titre ou contenu..." value="<?= gabsi_community_and_forum_e($q) ?>" autocomplete="off">
      </div>
      <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem;">
        <select id="liveAdminGrpPubStatut" class="f-ctrl">
          <option value="">Tous les statuts</option>
          <option value="publiee" <?= $statut === 'publiee' ? 'selected' : '' ?>>Publiée</option>
          <option value="signalee" <?= $statut === 'signalee' ? 'selected' : '' ?>>Signalée</option>
          <option value="masquee" <?= $statut === 'masquee' ? 'selected' : '' ?>>Masquée</option>
        </select>
        <select id="liveAdminGrpPubAuteur" class="f-ctrl">
          <option value="0">Tous les auteurs</option>
          <?php foreach ($auteurs as $au): ?>
            <option value="<?= (int)$au['id'] ?>" <?= $auteurId === (int)$au['id'] ? 'selected' : '' ?>><?= gabsi_community_and_forum_e($au['nom']) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="liveAdminGrpPubTri" class="f-ctrl">
          <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
          <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
          <option value="auteur" <?= $tri === 'auteur' ? 'selected' : '' ?>>Par auteur</option>
          <option value="statut" <?= $tri === 'statut' ? 'selected' : '' ?>>Par statut (signalées d’abord)</option>
        </select>
      </div>
    </form>

    <div class="tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Publication</th>
            <th>Auteur</th>
            <th>Statut</th>
            <th>Interactions</th>
            <th>Date</th>
            <th style="text-align:right;">Actions</th>
          </tr>
        </thead>
        <tbody id="adminGrpPubsBody">
          <?php $showGroupCol = false; require __DIR__ . '/_admin-publications-rows.php'; ?>
        </tbody>
      </table>
    </div>

    <div id="adminGrpPubsPag" style="margin-top:1rem;">
      <?= gabsi_community_and_forum_pagination($page, $pages, 'admin-groupe-detail', $qs, 'pp') ?>
    </div>
  </section>
</div>
