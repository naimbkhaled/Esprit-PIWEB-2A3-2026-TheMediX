<?php
$isOwner = $groupe->getEstCreateur();
$isMember = $groupe->getEstMembre();
$adhesionStatus = $groupe->getStatutAdhesion();
?>
<div class="mb-3">
  <a href="<?= e(url('groupes')) ?>" class="text-hc text-decoration-none small">
    <i class="bi bi-arrow-left"></i> Retour aux groupes
  </a>
</div>

<!-- En-tête du groupe -->
<div class="panel p-4 mb-4 shadow-sm">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <h1 class="h3 mb-0"><?= e($groupe->getNom()) ?></h1>
        <?= statut_badge($groupe->getStatut()) ?>
        <?php if ($isMember): ?>
          <span class="badge bg-info text-dark"><i class="bi bi-check-circle"></i> Membre actif</span>
        <?php elseif ($adhesionStatus === 'en_attente'): ?>
          <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> Demande d’adhésion en attente</span>
        <?php endif; ?>
      </div>
      <p class="text-muted mb-2 lead fs-6"><?= e($groupe->getDescription()) ?></p>
      <div class="d-flex flex-wrap gap-3 text-muted small">
        <span><i class="bi bi-person-fill text-hc"></i> Créé par <strong><?= $isOwner ? 'Vous (Propriétaire)' : e($groupe->getNomCreateur()) ?></strong></span>
        <span><i class="bi bi-people-fill text-hc"></i> <strong><?= $groupe->getNbMembres() ?></strong> membre<?= $groupe->getNbMembres() > 1 ? 's' : '' ?></span>
        <span><i class="bi bi-calendar3 text-hc"></i> Créé le <?= e(substr($groupe->getDateCreation(), 0, 10)) ?></span>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <?php if ($isOwner): ?>
        <a href="<?= e(url('groupe-form', ['id' => $groupe->getId()])) ?>" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-pencil"></i> Modifier mon groupe
        </a>
        <form method="post" action="<?= e(url('groupe-delete')) ?>" class="d-inline" onsubmit="return confirm('Supprimer ce groupe définitivement ?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
          <button class="btn btn-outline-danger btn-sm">
            <i class="bi bi-trash"></i> Supprimer
          </button>
        </form>
      <?php elseif ($isMember): ?>
        <form method="post" action="<?= e(url('groupe-leave')) ?>" class="d-inline" onsubmit="return confirm('Voulez-vous vraiment quitter ce groupe ?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
          <button class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-box-arrow-left"></i> Quitter le groupe
          </button>
        </form>
      <?php elseif ($adhesionStatus === 'en_attente'): ?>
        <span class="btn btn-warning btn-sm disabled">
          <i class="bi bi-clock-history"></i> Demande en cours d’examen
        </span>
      <?php else: ?>
        <form method="post" action="<?= e(url('groupe-join')) ?>" class="d-inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
          <button class="btn btn-hc">
            <i class="bi bi-person-plus"></i> Rejoindre ce groupe
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <!-- Colonne Règles et Informations -->
  <div class="col-lg-7">
    <div class="panel p-3 h-100 shadow-sm">
      <h2 class="h6 text-hc mb-2 d-flex align-items-center gap-2">
        <i class="bi bi-file-text"></i> Règles et charte de bienveillance du groupe
      </h2>
      <p class="mb-0 small text-muted" style="white-space: pre-line; line-height: 1.6;">
        <?= e($groupe->getRegles()) ?>
      </p>
    </div>
  </div>

  <!-- Colonne Gestion des Membres & Invitations -->
  <div class="col-lg-5">
    <?php if ($isMember): ?>
      <!-- Formulaire d'invitation par nom dans la plateforme -->
      <div class="panel p-3 mb-3 shadow-sm">
        <h2 class="h6 text-hc mb-2 d-flex align-items-center gap-2">
          <i class="bi bi-person-plus"></i> Inviter un membre de la plateforme
        </h2>
        <form method="post" action="<?= e(url('groupe-invite')) ?>" onsubmit="return validerInvitation()" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
          <div class="mb-2">
            <select id="inviteSelect" name="id_invite" class="form-select form-select-sm">
              <option value="">-- Choisir un patient par son nom --</option>
              <?php foreach ($patientsAInviter as $pat): ?>
                <option value="<?= (int)$pat['id'] ?>">
                  <?= e($pat['nom_complet']) ?> (@<?= e($pat['identifiant']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback" id="err-invite"></div>
          </div>
          <button type="submit" class="btn btn-hc btn-sm w-100">
            <i class="bi bi-send"></i> Envoyer l’invitation
          </button>
        </form>
      </div>
    <?php endif; ?>

    <!-- Liste des membres -->
    <div class="panel p-3 shadow-sm">
      <h2 class="h6 text-hc mb-2 d-flex align-items-center justify-content-between">
        <span><i class="bi bi-people"></i> Membres du groupe</span>
        <span class="badge bg-light text-dark border"><?= count($membres) ?></span>
      </h2>
      <div class="list-group list-group-flush small" style="max-height: 180px; overflow-y: auto;">
        <?php foreach ($membres as $m): ?>
          <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center bg-transparent border-0 border-bottom">
            <span>
              <i class="bi bi-person-circle text-muted"></i> <?= e($m['nom']) ?>
              <small class="text-muted">(@<?= e($m['identifiant']) ?>)</small>
            </span>
            <?php if (!empty($m['est_createur'])): ?>
              <span class="badge bg-primary">Admin / Créateur</span>
            <?php else: ?>
              <span class="text-muted small">Membre</span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modération des Adhésions (Visible par le créateur du groupe uniquement) -->
<?php if ($isOwner && !empty($demandesAdhesion)): ?>
  <div class="panel p-4 mb-4 border border-warning shadow-sm">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h2 class="h5 mb-0 text-warning-emphasis d-flex align-items-center gap-2">
        <i class="bi bi-shield-lock"></i> Demandes d’adhésion en attente de votre approbation
      </h2>
      <span class="badge bg-warning text-dark"><?= count($demandesAdhesion) ?> en attente</span>
    </div>
    <p class="small text-muted">En tant qu’administrateur de ce groupe, vous devez valider chaque demande avant que le patient ne puisse participer aux discussions.</p>
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Patient</th>
            <th>Email</th>
            <th>Date de demande</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($demandesAdhesion as $demande): ?>
            <tr>
              <td><strong><?= e($demande->getNomUser()) ?></strong></td>
              <td><?= e($demande->getEmailUser()) ?></td>
              <td><?= e(substr($demande->getDateDemande(), 0, 16)) ?></td>
              <td class="text-end">
                <form method="post" action="<?= e(url('groupe-adhesion-approve')) ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id_groupe" value="<?= $groupe->getId() ?>">
                  <input type="hidden" name="id_user" value="<?= $demande->getIdUser() ?>">
                  <button class="btn btn-sm btn-success">
                    <i class="bi bi-check-lg"></i> Accepter
                  </button>
                </form>
                <form method="post" action="<?= e(url('groupe-adhesion-reject')) ?>" class="d-inline" onsubmit="return confirm('Refuser cette demande d’adhésion ?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id_groupe" value="<?= $groupe->getId() ?>">
                  <input type="hidden" name="id_user" value="<?= $demande->getIdUser() ?>">
                  <button class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-x-lg"></i> Refuser
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<!-- ========================================================================= -->
<!-- SECTION PUBLICATIONS DU GROUPE (Pour les membres actifs) -->
<!-- ========================================================================= -->
<hr class="my-4">

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <div>
    <h2 class="h4 mb-1 d-flex align-items-center gap-2">
      <i class="bi bi-chat-square-text text-hc"></i> Discussions & Publications du groupe
    </h2>
    <p class="text-muted small mb-0">Espace d’échange exclusif aux membres de ce groupe.</p>
  </div>
  <?php if ($isMember): ?>
    <a href="<?= e(url('publication-form', ['groupe_id' => $groupe->getId()])) ?>" class="btn btn-hc">
      <i class="bi bi-plus-lg"></i> Nouvelle publication
    </a>
  <?php endif; ?>
</div>

<?php if (!$isMember): ?>
  <div class="alert alert-secondary p-4 text-center my-4 shadow-sm">
    <i class="bi bi-lock-fill display-5 text-muted mb-2 d-block"></i>
    <h3 class="h5">Publications réservées aux membres</h3>
    <p class="text-muted mb-3">Rejoignez ce groupe pour accéder aux discussions, poser des questions, partager vos conseils et commenter les publications.</p>
    <?php if ($adhesionStatus === 'en_attente'): ?>
      <button class="btn btn-warning disabled">
        <i class="bi bi-hourglass-split"></i> Votre demande d’adhésion est en cours d’examen
      </button>
    <?php else: ?>
      <form method="post" action="<?= e(url('groupe-join')) ?>" class="d-inline">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
        <button class="btn btn-hc">
          <i class="bi bi-person-plus"></i> Demander à rejoindre le groupe
        </button>
      </form>
    <?php endif; ?>
  </div>
<?php else: ?>

  <!-- Barre de recherche et filtres dans CE GROUPE -->
  <form class="panel p-3 mb-4 shadow-sm" method="get" action="index.php">
    <input type="hidden" name="page" value="groupe-detail">
    <input type="hidden" name="id" value="<?= $groupe->getId() ?>">
    <div class="row g-2 align-items-center">
      <div class="col-md-5">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" name="q" class="form-control" placeholder="Rechercher par mot-clé dans ce groupe..." value="<?= e($q) ?>">
        </div>
      </div>
      <div class="col-md-3">
        <select name="cat" class="form-select">
          <option value="">Toutes les catégories</option>
          <?php foreach (['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'] as $cOpt): ?>
            <option value="<?= e($cOpt) ?>" <?= $cat === $cOpt ? 'selected' : '' ?>><?= e($cOpt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="type" class="form-select">
          <option value="">Tous les types</option>
          <option value="question" <?= $type === 'question' ? 'selected' : '' ?>>Questions</option>
          <option value="experience" <?= $type === 'experience' ? 'selected' : '' ?>>Expériences</option>
          <option value="conseil" <?= $type === 'conseil' ? 'selected' : '' ?>>Conseils</option>
        </select>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-hc">Filtrer</button>
      </div>
    </div>
    <?php if ($q !== '' || $cat !== '' || $type !== ''): ?>
      <div class="mt-2 small">
        <a href="<?= e(url('groupe-detail', ['id' => $groupe->getId()])) ?>" class="text-danger text-decoration-none">
          <i class="bi bi-x-circle"></i> Réinitialiser les filtres
        </a>
      </div>
    <?php endif; ?>
  </form>

  <!-- Liste des publications -->
  <?php if (empty($publications)): ?>
    <div class="panel p-5 text-center my-4 shadow-sm">
      <i class="bi bi-chat-left-dots display-4 text-muted mb-2 d-block"></i>
      <h4 class="h5">Aucune publication trouvée dans ce groupe</h4>
      <p class="text-muted">Soyez le premier à poser une question ou partager une astuce avec les membres !</p>
      <a href="<?= e(url('publication-form', ['groupe_id' => $groupe->getId()])) ?>" class="btn btn-hc mt-2">
        <i class="bi bi-pencil-square"></i> Écrire une publication
      </a>
    </div>
  <?php else: ?>
    <div class="vstack gap-3 mb-4">
      <?php foreach ($publications as $pub):
        $isAuthor = $pub->getIdUtilisateur() === (int)($_SESSION['patient_id'] ?? 2);
      ?>
        <article class="panel p-4 shadow-sm">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <?= categorie_badge($pub->getCategorie()) ?>
              <?= type_badge($pub->getTypePublication()) ?>
            </div>
            <small class="text-muted">
              <i class="bi bi-clock"></i> <?= e(substr($pub->getDatePublication(), 0, 16)) ?>
            </small>
          </div>

          <h3 class="h5 mb-2">
            <a href="<?= e(url('publication-detail', ['id' => $pub->getId()])) ?>" class="text-decoration-none text-dark">
              <?= e($pub->getTitre()) ?>
            </a>
          </h3>

          <p class="text-muted mb-3" style="white-space: pre-line;">
            <?= e(mb_strimwidth($pub->getContenu(), 0, 220, '...')) ?>
          </p>

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
            <div class="small text-muted">
              <i class="bi bi-person-circle"></i> Par <strong><?= $isAuthor ? 'Vous' : e($pub->getNomAuteur()) ?></strong>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
              <!-- Bouton Like -->
              <form method="post" action="<?= e(url('publication-like')) ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id_publication" value="<?= $pub->getId() ?>">
                <input type="hidden" name="redirect_to" value="groupe">
                <button type="submit" class="btn btn-sm <?= $pub->getEstLike() ? 'btn-danger' : 'btn-outline-danger' ?>">
                  <i class="bi <?= $pub->getEstLike() ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                  <span><?= $pub->getNbLikes() ?></span>
                </button>
              </form>

              <!-- Bouton Commentaires -->
              <a href="<?= e(url('publication-detail', ['id' => $pub->getId()])) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-chat-text"></i> <?= $pub->getNbCommentaires() ?> commentaire<?= $pub->getNbCommentaires() > 1 ? 's' : '' ?>
              </a>

              <!-- Actions auteur -->
              <?php if ($isAuthor): ?>
                <a href="<?= e(url('publication-form', ['id' => $pub->getId()])) ?>" class="btn btn-sm btn-outline-primary" title="Modifier ma publication">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="post" action="<?= e(url('publication-delete')) ?>" class="d-inline" onsubmit="return confirm('Confirmez-vous la suppression de cette publication ?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= $pub->getId() ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer ma publication">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
