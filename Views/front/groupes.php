<?php
$uid = (int)($_SESSION['patient_id'] ?? 2);
$qs = ['q' => $q, 'statut' => $statut, 'onglet' => $mine ? 'mes' : ''];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h1 class="h3 mb-1">Groupes de soutien</h1>
    <p class="text-muted mb-0">Échangez avec d’autres patients, partagez vos expériences et vos conseils.</p>
  </div>
  <div class="d-flex gap-2">
    <a class="btn btn-outline-success" href="<?= e(url('groupes-export', $qs)) ?>">
      <i class="bi bi-file-earmark-excel"></i> Exporter en Excel
    </a>
    <a class="btn btn-hc" href="<?= e(url('groupe-form')) ?>">
      <i class="bi bi-plus-lg"></i> Créer un groupe
    </a>
  </div>
</div>

<ul class="nav nav-tabs mb-4">
  <li class="nav-item">
    <a class="nav-link<?= $mine ? '' : ' active fw-semibold' ?>" href="<?= e(url('groupes')) ?>">
      <i class="bi bi-grid"></i> Tous les groupes
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link<?= $mine ? ' active fw-semibold' : '' ?>" href="<?= e(url('groupes', ['onglet' => 'mes'])) ?>">
      <i class="bi bi-person-check"></i> Mes groupes (créés & rejoints)
    </a>
  </li>
</ul>

<form class="row g-2 mb-4" method="get" action="index.php">
  <input type="hidden" name="page" value="groupes">
  <input type="hidden" name="onglet" value="<?= $mine ? 'mes' : '' ?>">
  <div class="col-md-7">
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-search"></i></span>
      <input type="text" name="q" class="form-control" placeholder="Rechercher un groupe par nom ou description..." value="<?= e($q) ?>">
    </div>
  </div>
  <div class="col-md-3">
    <select name="statut" class="form-select">
      <?= statut_options($statut) ?>
    </select>
  </div>
  <div class="col-md-2 d-grid">
    <button class="btn btn-hc">Filtrer</button>
  </div>
</form>

<?php if (!$groupes): ?>
  <div class="text-center py-5 panel">
    <i class="bi bi-info-circle display-4 text-muted mb-3 d-block"></i>
    <h4 class="h5">Aucun groupe trouvé</h4>
    <p class="text-muted">Essayez de modifier votre recherche ou créez un nouveau groupe dès maintenant.</p>
    <a href="<?= e(url('groupe-form')) ?>" class="btn btn-hc mt-2">
      <i class="bi bi-plus-lg"></i> Créer le premier groupe
    </a>
  </div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php foreach ($groupes as $g):
      $isOwner = $g->getEstCreateur();
      $isMember = $g->getEstMembre();
      $adhesionStatus = $g->getStatutAdhesion();
    ?>
      <div class="col-md-6 col-lg-4">
        <div class="panel p-3 h-100 d-flex flex-column shadow-sm">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <?= statut_badge($g->getStatut()) ?>
            <span class="badge bg-light text-dark border">
              <i class="bi bi-people text-hc"></i> <?= $g->getNbMembres() ?> membre<?= $g->getNbMembres() > 1 ? 's' : '' ?>
            </span>
          </div>

          <h2 class="h5 mt-1 mb-2">
            <a href="<?= e(url('groupe-detail', ['id' => $g->getId()])) ?>" class="text-decoration-none text-dark">
              <?= e($g->getNom()) ?>
            </a>
          </h2>

          <p class="text-muted flex-grow-1 small mb-3">
            <?= e(mb_strimwidth($g->getDescription(), 0, 140, '...')) ?>
          </p>

          <div class="border-top pt-2 mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">
              <i class="bi bi-person"></i> <?= $isOwner ? '<strong>Vous</strong>' : e($g->getNomCreateur()) ?>
            </small>

            <div class="d-flex flex-wrap gap-1 align-items-center">
              <a href="<?= e(url('groupe-detail', ['id' => $g->getId()])) ?>" class="btn btn-sm btn-outline-secondary">
                Détails
              </a>

              <?php if ($isMember): ?>
                <span class="badge bg-info text-dark"><i class="bi bi-check-circle"></i> Membre</span>
              <?php elseif ($adhesionStatus === 'en_attente'): ?>
                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> En attente</span>
              <?php else: ?>
                <form method="post" action="<?= e(url('groupe-join')) ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $g->getId() ?>">
                  <button class="btn btn-sm btn-hc" title="Demander à rejoindre ce groupe">
                    <i class="bi bi-box-arrow-in-right"></i> Rejoindre
                  </button>
                </form>
              <?php endif; ?>

              <?php if ($isOwner): ?>
                <a href="<?= e(url('groupe-form', ['id' => $g->getId()])) ?>" class="btn btn-sm btn-outline-primary" title="Modifier mon groupe">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="post" action="<?= e(url('groupe-delete')) ?>" class="d-inline" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer définitivement votre groupe ? Cette action est irréversible.')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $g->getId() ?>">
                  <button class="btn btn-sm btn-outline-danger" title="Supprimer mon groupe">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?= pagination($page, $pages, 'groupes', $qs) ?>
<?php endif; ?>
