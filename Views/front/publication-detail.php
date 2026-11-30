<?php
$isPubAuthor = $publication->getIdUtilisateur() === $currentUid;
?>
<div class="mb-3">
  <a href="<?= e(url('groupe-detail', ['id' => $publication->getIdGroupe()])) ?>" class="text-hc text-decoration-none small">
    <i class="bi bi-arrow-left"></i> Retour au groupe : <strong><?= e($publication->getNomGroupe()) ?></strong>
  </a>
</div>

<!-- Article de la publication -->
<article class="panel p-4 mb-4 shadow-sm">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap align-items-center gap-2">
      <?= categorie_badge($publication->getCategorie()) ?>
      <?= type_badge($publication->getTypePublication()) ?>
    </div>
    <small class="text-muted">
      <i class="bi bi-clock"></i> Publié le <?= e(substr($publication->getDatePublication(), 0, 16)) ?>
    </small>
  </div>

  <h1 class="h3 mb-3"><?= e($publication->getTitre()) ?></h1>

  <div class="lead fs-6 mb-4" style="white-space: pre-line; line-height: 1.7;">
    <?= e($publication->getContenu()) ?>
  </div>

  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
    <div class="d-flex align-items-center gap-2">
      <span class="badge bg-light text-dark border px-3 py-2">
        <i class="bi bi-person-circle text-hc"></i> Par <strong><?= $isPubAuthor ? 'Vous' : e($publication->getNomAuteur()) ?></strong>
      </span>
      <span class="badge bg-light text-dark border px-3 py-2">
        <i class="bi bi-people"></i> <?= e($publication->getNomGroupe()) ?>
      </span>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
      <!-- Like publication -->
      <form method="post" action="<?= e(url('publication-like')) ?>" class="d-inline">
        <?= csrf_field() ?>
        <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
        <input type="hidden" name="redirect_to" value="detail">
        <button type="submit" class="btn btn-sm <?= $publication->getEstLike() ? 'btn-danger' : 'btn-outline-danger' ?> d-flex align-items-center gap-1">
          <i class="bi <?= $publication->getEstLike() ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
          <span><?= $publication->getEstLike() ? 'J’aime déjà' : 'J’aime' ?></span>
          <span class="badge bg-light text-dark ms-1"><?= $publication->getNbLikes() ?></span>
        </button>
      </form>

      <?php if ($isPubAuthor): ?>
        <a href="<?= e(url('publication-form', ['id' => $publication->getId()])) ?>" class="btn btn-sm btn-outline-primary">
          <i class="bi bi-pencil"></i> Modifier
        </a>
        <form method="post" action="<?= e(url('publication-delete')) ?>" class="d-inline" onsubmit="return confirm('Confirmez-vous la suppression définitive de cette publication ?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $publication->getId() ?>">
          <button type="submit" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-trash"></i> Supprimer
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</article>

<!-- Section Commentaires -->
<section class="panel p-4 shadow-sm mb-4">
  <h2 class="h5 mb-4 d-flex align-items-center gap-2">
    <i class="bi bi-chat-dots text-hc"></i>
    <span>Commentaires & Réponses</span>
    <span class="badge bg-light text-dark border"><?= count($commentaires) ?></span>
  </h2>

  <!-- Liste des commentaires -->
  <?php if (empty($commentaires)): ?>
    <div class="text-center py-4 text-muted">
      <i class="bi bi-chat-square display-6 d-block mb-2 text-muted"></i>
      <p class="mb-0">Aucun commentaire pour le moment. Partagez votre avis ou votre réponse ci-dessous !</p>
    </div>
  <?php else: ?>
    <div class="vstack gap-3 mb-4">
      <?php foreach ($commentaires as $comm):
        $isCommAuthor = $comm->getIdUtilisateur() === $currentUid;
      ?>
        <div class="border rounded p-3 bg-light-subtle shadow-xs" id="comm-<?= $comm->getId() ?>">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-person-circle text-hc"></i>
              <strong><?= $isCommAuthor ? 'Vous' : e($comm->getNomAuteur()) ?></strong>
              <?php if ($isCommAuthor): ?>
                <span class="badge bg-light text-muted border small">Auteur</span>
              <?php endif; ?>
            </div>
            <small class="text-muted">
              <?= e(substr($comm->getDateCommentaire(), 0, 16)) ?>
            </small>
          </div>

          <!-- Contenu du commentaire -->
          <div id="text-comm-<?= $comm->getId() ?>" class="my-2" style="white-space: pre-line;">
            <?= e($comm->getContenu()) ?>
          </div>

          <!-- Formulaire d'édition inline (caché par défaut) -->
          <?php if ($isCommAuthor): ?>
            <form id="edit-form-<?= $comm->getId() ?>" method="post" action="<?= e(url('commentaire-save')) ?>" class="d-none my-2">
              <?= csrf_field() ?>
              <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
              <input type="hidden" name="id_commentaire" value="<?= $comm->getId() ?>">
              <textarea name="contenu" class="form-control mb-2" rows="2" required><?= e($comm->getContenu()) ?></textarea>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-hc">Enregistrer</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleEditComm(<?= $comm->getId() ?>)">Annuler</button>
              </div>
            </form>
          <?php endif; ?>

          <!-- Barre d'actions du commentaire -->
          <div class="d-flex flex-wrap align-items-center gap-3 pt-2 mt-2 border-top small">
            <!-- Like commentaire -->
            <form method="post" action="<?= e(url('commentaire-like')) ?>" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id_commentaire" value="<?= $comm->getId() ?>">
              <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
              <button type="submit" class="btn btn-link p-0 text-decoration-none <?= $comm->getEstLike() ? 'text-danger' : 'text-muted' ?>">
                <i class="bi <?= $comm->getEstLike() ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
                <span>J’aime (<?= $comm->getNbLikes() ?>)</span>
              </button>
            </form>

            <!-- Répondre -->
            <button type="button" class="btn btn-link p-0 text-decoration-none text-muted" onclick="toggleReplyComm(<?= $comm->getId() ?>)">
              <i class="bi bi-reply"></i> Répondre
            </button>

            <!-- Signaler -->
            <button type="button" class="btn btn-link p-0 text-decoration-none text-muted" onclick="ouvrirSignalement(<?= $comm->getId() ?>)">
              <i class="bi bi-flag"></i> Signaler
            </button>

            <!-- Actions auteur commentaire -->
            <?php if ($isCommAuthor): ?>
              <button type="button" class="btn btn-link p-0 text-decoration-none text-primary" onclick="toggleEditComm(<?= $comm->getId() ?>)">
                <i class="bi bi-pencil"></i> Modifier
              </button>
              <form method="post" action="<?= e(url('commentaire-delete')) ?>" class="d-inline ms-auto" onsubmit="return confirm('Supprimer votre commentaire ?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id_commentaire" value="<?= $comm->getId() ?>">
                <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
                <button type="submit" class="btn btn-link p-0 text-decoration-none text-danger">
                  <i class="bi bi-trash"></i> Supprimer
                </button>
              </form>
            <?php endif; ?>
          </div>

          <!-- Formulaire de réponse directe inline -->
          <form id="reply-form-<?= $comm->getId() ?>" method="post" action="<?= e(url('commentaire-save')) ?>" class="d-none mt-3 pt-2 border-top">
            <?= csrf_field() ?>
            <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
            <input type="hidden" name="id_parent" value="<?= $comm->getId() ?>">
            <div class="mb-2">
              <label class="form-label small text-muted">Répondre à <strong><?= e($comm->getNomAuteur()) ?></strong> :</label>
              <textarea name="contenu" class="form-control form-control-sm" rows="2" placeholder="Écrivez votre réponse..." required></textarea>
            </div>
            <div class="d-flex gap-2">
              <button type="submit" class="btn btn-sm btn-hc">Envoyer la réponse</button>
              <button type="button" class="btn btn-sm btn-outline-secondary" onclick="toggleReplyComm(<?= $comm->getId() ?>)">Annuler</button>
            </div>
          </form>

          <!-- Réponses imbriquées -->
          <?php $reponses = $comm->getReponses(); ?>
          <?php if (!empty($reponses)): ?>
            <div class="mt-3 ms-4 ps-2 border-start border-2 vstack gap-2">
              <?php foreach ($reponses as $rep):
                $isRepAuthor = $rep->getIdUtilisateur() === $currentUid;
              ?>
                <div class="bg-white p-2 rounded border small">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <div>
                      <i class="bi bi-person-circle text-hc"></i>
                      <strong><?= $isRepAuthor ? 'Vous' : e($rep->getNomAuteur()) ?></strong>
                      <span class="text-muted small">&bull; <?= e(substr($rep->getDateCommentaire(), 0, 16)) ?></span>
                    </div>
                    <?php if ($isRepAuthor): ?>
                      <form method="post" action="<?= e(url('commentaire-delete')) ?>" class="d-inline" onsubmit="return confirm('Supprimer votre réponse ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_commentaire" value="<?= $rep->getId() ?>">
                        <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
                        <button type="submit" class="btn btn-link p-0 text-danger" title="Supprimer">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                  <p class="mb-1" style="white-space: pre-line;"><?= e($rep->getContenu()) ?></p>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Formulaire d'ajout de commentaire principal -->
  <hr class="my-4">
  <h3 class="h6 mb-3 d-flex align-items-center gap-2">
    <i class="bi bi-pencil-square"></i> Ajouter un commentaire
  </h3>
  <form action="<?= e(url('commentaire-save')) ?>" method="post" onsubmit="return validerCommentaire()" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
    <div class="mb-3">
      <textarea id="commContent" name="contenu" rows="3" class="form-control" placeholder="Posez une question, partagez votre avis ou proposez une solution bienveillante..."></textarea>
      <div class="invalid-feedback" id="err-comm"></div>
    </div>
    <button type="submit" class="btn btn-hc">
      <i class="bi bi-send"></i> Publier le commentaire
    </button>
  </form>
</section>

<!-- Modale de Signalement de commentaire -->
<div class="modal fade" id="modalSignalement" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" method="post" action="<?= e(url('commentaire-report')) ?>" onsubmit="return validerSignalement()" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
      <input type="hidden" name="id_commentaire" id="signalement-id" value="">
      <div class="modal-header">
        <h5 class="modal-title h6 text-danger">
          <i class="bi bi-flag-fill"></i> Signaler ce commentaire
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-3">
          Aidez la communauté THE MEDIX à rester sûre et bienveillante. Indiquez la raison du signalement :
        </p>
        <div class="mb-3">
          <label class="form-label small" for="motifSelect">Motif du signalement :</label>
          <select id="motifSelect" class="form-select form-select-sm mb-2" onchange="document.getElementById('motifText').value = this.value">
            <option value="">-- Choisir une raison --</option>
            <option value="Conseil médical dangereux sans validation officielle">Conseil médical dangereux</option>
            <option value="Propos insultants, agressifs ou discriminatoires">Propos agressifs ou injurieux</option>
            <option value="Publicité, vente non autorisée ou spam">Publicité commerciale ou spam</option>
            <option value="Autre motif inapproprié">Autre motif</option>
          </select>
          <textarea id="motifText" name="motif" rows="3" class="form-control" placeholder="Précisez pourquoi ce commentaire pose problème..."></textarea>
          <div class="invalid-feedback" id="err-motif"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-sm btn-danger">Confirmer le signalement</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleReplyComm(id) {
  var form = document.getElementById('reply-form-' + id);
  if (form) form.classList.toggle('d-none');
}

function toggleEditComm(id) {
  var form = document.getElementById('edit-form-' + id);
  var text = document.getElementById('text-comm-' + id);
  if (form && text) {
    form.classList.toggle('d-none');
    text.classList.toggle('d-none');
  }
}

function ouvrirSignalement(id) {
  document.getElementById('signalement-id').value = id;
  var modalEl = document.getElementById('modalSignalement');
  if (modalEl) {
    var modal = new bootstrap.Modal(modalEl);
    modal.show();
  }
}
</script>
