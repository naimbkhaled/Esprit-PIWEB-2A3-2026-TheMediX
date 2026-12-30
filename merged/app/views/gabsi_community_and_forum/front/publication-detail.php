<?php
$isPubAuthor = $publication->getIdUtilisateur() === $currentUid;
$aIni = gabsi_community_and_forum_initials($publication->getNomAuteur());
$aHue = gabsi_community_and_forum_avatar_hue($publication->getNomAuteur());

$renderComment = function ($comm, $depth = 0) use (&$renderComment, $publication, $currentUid) {
    $isCommAuthor = $comm->getIdUtilisateur() === $currentUid;
    $cIni = gabsi_community_and_forum_initials($comm->getNomAuteur());
    $cHue = gabsi_community_and_forum_avatar_hue($comm->getNomAuteur());
    $reponses = $comm->getReponses();
?>
  <div class="comment-item <?= $depth > 0 ? 'reply' : '' ?>" id="comm-<?= $comm->getId() ?>">
    <span class="av" style="--h:<?= $cHue ?>"><?= gabsi_community_and_forum_e($cIni) ?></span>
    <div style="min-width:0;">
      <div class="comment-head">
        <div class="acts" style="gap:.4rem;">
          <strong><?= $isCommAuthor ? 'Vous' : gabsi_community_and_forum_e($comm->getNomAuteur()) ?></strong>
          <?php if ($isCommAuthor): ?>
            <span class="chip prog"><i></i>Auteur</span>
          <?php endif; ?>
          <?php if ($comm->getStatut() === 'signale'): ?>
            <span class="chip warn"><i></i>Signalé</span>
          <?php endif; ?>
        </div>
        <small><?= gabsi_community_and_forum_e(substr($comm->getDateCommentaire(), 0, 16)) ?></small>
      </div>

      <div id="text-comm-<?= $comm->getId() ?>" class="comment-body"><?= gabsi_community_and_forum_e($comm->getContenu()) ?></div>

      <?php if ($isCommAuthor): ?>
        <form id="edit-form-<?= $comm->getId() ?>" method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('commentaire-save')) ?>"
              class="hidden" style="margin-bottom:.65rem;"
              onsubmit="return validateAndConfirm(this, validerInlineText, 'Confirmation', 'Enregistrer la modification de ce commentaire ?', 'Enregistrer')">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
          <input type="hidden" name="id_commentaire" value="<?= $comm->getId() ?>">
          <textarea name="contenu" class="f-ctrl" rows="2" style="margin-bottom:.45rem;"><?= gabsi_community_and_forum_e($comm->getContenu()) ?></textarea>
          <div class="acts">
            <button type="submit" class="btn sm pri">Enregistrer</button>
            <button type="button" class="btn sm" onclick="toggleEditComm(<?= $comm->getId() ?>)">Annuler</button>
          </div>
        </form>
      <?php endif; ?>

      <div class="comment-actions">
        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('commentaire-like')) ?>">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id_commentaire" value="<?= $comm->getId() ?>">
          <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
          <button type="submit" class="btn sm <?= $comm->getEstLike() ? 'ok' : '' ?>">
            <svg class="ic"><use href="#i-thumb-up"/></svg> <?= $comm->getNbLikes() ?>
          </button>
        </form>

        <button type="button" class="btn sm pri" onclick="toggleReplyComm(<?= $comm->getId() ?>)">
          <svg class="ic"><use href="#i-reply"/></svg> Répondre
        </button>

        <button type="button" class="btn sm" onclick="ouvrirSignalement(<?= $comm->getId() ?>)">
          <svg class="ic"><use href="#i-flag"/></svg> Signaler
        </button>

        <?php if ($isCommAuthor): ?>
          <button type="button" class="ib" title="Modifier" onclick="toggleEditComm(<?= $comm->getId() ?>)">
            <svg class="ic"><use href="#i-edit"/></svg>
          </button>
          <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('commentaire-delete')) ?>"
                onsubmit="return confirmSubmit(this, 'Confirmation', 'Supprimer ce commentaire définitivement ?', 'Supprimer')">
            <?= gabsi_community_and_forum_csrf_field() ?>
            <input type="hidden" name="id_commentaire" value="<?= $comm->getId() ?>">
            <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
            <button type="submit" class="ib bad" title="Supprimer">
              <svg class="ic"><use href="#i-trash"/></svg>
            </button>
          </form>
        <?php endif; ?>
      </div>

      <!-- Zone de réponse directe au commentaire -->
      <form id="reply-form-<?= $comm->getId() ?>" method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('commentaire-save')) ?>"
            class="reply-box hidden"
            onsubmit="return validateAndConfirm(this, validerInlineText, 'Confirmation', 'Publier cette réponse ?', 'Répondre')">
        <?= gabsi_community_and_forum_csrf_field() ?>
        <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
        <input type="hidden" name="id_parent" value="<?= $comm->getId() ?>">
        <label class="f-lbl" style="font-size:12px;margin-bottom:.35rem;display:block;">
          En réponse à <strong><?= gabsi_community_and_forum_e($comm->getNomAuteur()) ?></strong> :
        </label>
        <textarea name="contenu" class="f-ctrl" rows="2" placeholder="Écrivez votre réponse ici..." style="margin-bottom:.5rem;"></textarea>
        <div class="acts">
          <button type="submit" class="btn sm pri"><svg class="ic"><use href="#i-send"/></svg> Envoyer la réponse</button>
          <button type="button" class="btn sm" onclick="toggleReplyComm(<?= $comm->getId() ?>)">Annuler</button>
        </div>
      </form>

      <?php if (!empty($reponses)): ?>
        <div class="comment-replies">
          <?php foreach ($reponses as $rep): ?>
            <?php $renderComment($rep, $depth + 1); ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
<?php }; ?>

<p class="crumb">
  <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-detail', ['id' => $publication->getIdGroupe()])) ?>">
    <svg class="ic"><use href="#i-arrow-left"/></svg> Retour au groupe : <?= gabsi_community_and_forum_e($publication->getNomGroupe()) ?>
  </a>
</p>

<!-- Article de la publication -->
<article class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.85rem;">
    <div class="acts">
      <?= gabsi_community_and_forum_categorie_badge($publication->getCategorie()) ?>
      <?= gabsi_community_and_forum_type_badge($publication->getTypePublication()) ?>
      <span class="chip"><i></i><?= gabsi_community_and_forum_e($publication->getNomGroupe()) ?></span>
    </div>
    <small><svg class="ic"><use href="#i-clock"/></svg> Publié le <?= gabsi_community_and_forum_e(substr($publication->getDatePublication(), 0, 16)) ?></small>
  </div>

  <h2 style="font-size:1.5rem;margin-bottom:.85rem;"><?= gabsi_community_and_forum_e($publication->getTitre()) ?></h2>

  <div style="font-size:14.5px;line-height:1.7;white-space:pre-line;margin-bottom:1rem;">
    <?= gabsi_community_and_forum_e($publication->getContenu()) ?>
  </div>

  <?php if ($publication->getImagePath() && is_file(PUBLIC_PATH . '/' . $publication->getImagePath())): ?>
    <div class="pub-media-img" style="max-height:480px;margin-bottom:1rem;">
      <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $publication->getImagePath()) ?>" alt="Image de <?= gabsi_community_and_forum_e($publication->getTitre()) ?>" style="max-height:480px;">
    </div>
  <?php endif; ?>

  <?php if ($publication->getFichierPath() || $publication->getLienExterne()): ?>
    <div class="pub-attach-row" style="margin-bottom:1rem;">
      <?php if ($publication->getFichierPath() && is_file(PUBLIC_PATH . '/' . $publication->getFichierPath())): ?>
        <a href="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $publication->getFichierPath()) ?>" download="<?= gabsi_community_and_forum_e($publication->getFichierNom() ?? 'fichier') ?>" class="attach-pill">
          <svg class="ic"><use href="#i-clip"/></svg> Télécharger : <?= gabsi_community_and_forum_e($publication->getFichierNom() ?: 'Document joint') ?>
        </a>
      <?php endif; ?>
      <?php if ($publication->getLienExterne()): ?>
        <a href="<?= gabsi_community_and_forum_e($publication->getLienExterne()) ?>" target="_blank" rel="noopener noreferrer" class="attach-pill">
          <svg class="ic"><use href="#i-link"/></svg> Ouvrir le lien : <?= gabsi_community_and_forum_e($publication->getLienExterne()) ?>
        </a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div style="display:flex;justify-content:space-between;align-items:center;gap:.75rem;flex-wrap:wrap;padding-top:1rem;border-top:1px solid var(--bd);">
    <div style="display:flex;align-items:center;gap:.55rem;">
      <span class="av" style="--h:<?= $aHue ?>"><?= gabsi_community_and_forum_e($aIni) ?></span>
      <div>
        <strong style="font-size:13.5px;display:block;"><?= $isPubAuthor ? 'Vous' : gabsi_community_and_forum_e($publication->getNomAuteur()) ?></strong>
        <small>Auteur de la publication</small>
      </div>
    </div>

    <div class="acts">
      <!-- Like / Dislike segmenté -->
      <div class="react-bar">
        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-like')) ?>" onsubmit="return submitReactionAjax(this, event)">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
          <input type="hidden" name="reaction" value="like">
          <button type="submit" data-react="like" class="react-btn <?= $publication->getEstLike() ? 'on-like' : '' ?>">
            <svg class="ic"><use href="#i-thumb-up"/></svg>
            <span>J’aime</span>
            <span class="react-count"><?= $publication->getNbLikes() ?></span>
          </button>
        </form>
        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-like')) ?>" onsubmit="return submitReactionAjax(this, event)">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
          <input type="hidden" name="reaction" value="dislike">
          <button type="submit" data-react="dislike" class="react-btn <?= $publication->getEstDislike() ? 'on-dislike' : '' ?>">
            <svg class="ic"><use href="#i-thumb-down"/></svg>
            <span>Je n’aime pas</span>
            <span class="react-count"><?= $publication->getNbDislikes() ?></span>
          </button>
        </form>
      </div>

      <button type="button" class="btn sm" onclick="ouvrirSignalementPub(<?= $publication->getId() ?>)" title="Signaler cette publication">
        <svg class="ic"><use href="#i-flag"/></svg> Signaler
      </button>

      <?php if ($isPubAuthor): ?>
        <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-form', ['id' => $publication->getId()])) ?>" class="btn sm">
          <svg class="ic"><use href="#i-edit"/></svg> Modifier
        </a>
        <form method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-delete')) ?>"
              onsubmit="return confirmSubmit(this, 'Confirmation', 'Supprimer cette publication définitivement ?', 'Supprimer')">
          <?= gabsi_community_and_forum_csrf_field() ?>
          <input type="hidden" name="id" value="<?= $publication->getId() ?>">
          <button type="submit" class="btn sm bad">
            <svg class="ic"><use href="#i-trash"/></svg> Supprimer
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</article>

<!-- Section Commentaires & Réponses -->
<section class="card">
  <div class="card-h">
    <div>
      <small class="eyebrow">Échanges & entraide</small>
      <h2 style="margin-top:.1rem;">Commentaires & Réponses</h2>
    </div>
    <span class="chip prog"><i></i><?= (int)$totalComms ?> commentaire<?= $totalComms > 1 ? 's' : '' ?></span>
  </div>

  <?php if (empty($commentaires)): ?>
    <div style="text-align:center;padding:2rem 1rem;color:var(--mu);">
      <svg class="ic" style="width:2rem;height:2rem;margin:0 auto .4rem;"><use href="#i-chat"/></svg>
      <p>Aucun commentaire pour le moment. Soyez le premier à répondre !</p>
    </div>
  <?php else: ?>
    <div class="stack" style="margin-bottom:1.5rem;">
      <?php foreach ($commentaires as $cRoot): ?>
        <?php $renderComment($cRoot, 0); ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Formulaire d'ajout de commentaire principal -->
  <div style="padding-top:1.15rem;border-top:1px solid var(--bd);">
    <h3 style="font-size:1rem;margin-bottom:.75rem;">Ajouter un commentaire</h3>
    <form action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('commentaire-save')) ?>" method="post"
          onsubmit="return validateAndConfirm(this, validerCommentaire, 'Confirmation', 'Publier ce commentaire sous la publication ?', 'Publier')"
          novalidate>
      <?= gabsi_community_and_forum_csrf_field() ?>
      <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
      <div class="field">
        <textarea id="commContent" name="contenu" rows="3" class="f-ctrl"
                  placeholder="Partagez votre expérience, répondez à la question ou donnez un conseil bienveillant..."></textarea>
        <div class="err-msg" id="err-comm"></div>
      </div>
      <button type="submit" class="btn pri">
        <svg class="ic"><use href="#i-send"/></svg> Publier le commentaire
      </button>
    </form>
  </div>
</section>

<!-- Modale Signalement (Design Nébula Care) -->
<div id="modalSignalement" class="modal-bg hidden" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div class="card-h" style="margin-bottom:.75rem;">
      <h3 style="color:var(--bad);display:flex;align-items:center;gap:.45rem;" id="signalementTitle">
        <svg class="ic"><use href="#i-flag"/></svg> Signaler ce contenu
      </h3>
      <button type="button" class="ib" onclick="fermerSignalement()"><svg class="ic"><use href="#i-x"/></svg></button>
    </div>
    <form id="formSignalement" method="post" action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('commentaire-report')) ?>"
          onsubmit="return validateAndConfirm(this, validerSignalement, 'Confirmation', 'Confirmer l’envoi de ce signalement à l’administrateur ?', 'Signaler')"
          novalidate>
      <?= gabsi_community_and_forum_csrf_field() ?>
      <input type="hidden" name="id_publication" value="<?= $publication->getId() ?>">
      <input type="hidden" name="id_commentaire" id="signalement-id" value="">

      <div class="field">
        <label class="f-lbl" for="motifSelect">Motif rapide</label>
        <select id="motifSelect" class="f-ctrl" onchange="document.getElementById('motifText').value = this.value">
          <option value="">-- Choisir un motif --</option>
          <option value="Conseil médical dangereux sans avis médical">Conseil médical dangereux</option>
          <option value="Propos insultants, agressifs ou inappropriés">Propos insultants ou agressifs</option>
          <option value="Publicité, vente ou spam">Publicité ou spam</option>
          <option value="Autre motif inapproprié">Autre motif</option>
        </select>
      </div>

      <div class="field">
        <label class="f-lbl" for="motifText">Détails du signalement</label>
        <textarea id="motifText" name="motif" rows="3" class="f-ctrl" placeholder="Précisez pourquoi ce contenu pose problème..."></textarea>
        <div class="err-msg" id="err-motif"></div>
      </div>

      <div class="acts" style="justify-content:flex-end;">
        <button type="button" class="btn" onclick="fermerSignalement()">Annuler</button>
        <button type="submit" class="btn bad">Confirmer le signalement</button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleReplyComm(id) {
  var form = document.getElementById('reply-form-' + id);
  if (form) {
    form.classList.toggle('hidden');
    if (!form.classList.contains('hidden')) {
      var ta = form.querySelector('textarea');
      if (ta) ta.focus();
    }
  }
}

function toggleEditComm(id) {
  var form = document.getElementById('edit-form-' + id);
  var text = document.getElementById('text-comm-' + id);
  if (form && text) {
    form.classList.toggle('hidden');
    text.classList.toggle('hidden');
  }
}

function ouvrirSignalement(id) {
  document.getElementById('formSignalement').action = <?= json_encode(gabsi_community_and_forum_url('commentaire-report')) ?>;
  document.getElementById('signalementTitle').innerHTML = '<svg class="ic"><use href="#i-flag"/></svg> Signaler ce commentaire';
  document.getElementById('signalement-id').value = id;
  document.getElementById('motifSelect').value = '';
  document.getElementById('motifText').value = '';
  document.getElementById('modalSignalement').classList.remove('hidden');
}

function ouvrirSignalementPub(id) {
  document.getElementById('formSignalement').action = <?= json_encode(gabsi_community_and_forum_url('publication-report')) ?>;
  document.getElementById('signalementTitle').innerHTML = '<svg class="ic"><use href="#i-flag"/></svg> Signaler cette publication';
  document.getElementById('signalement-id').value = '';
  document.getElementById('motifSelect').value = '';
  document.getElementById('motifText').value = '';
  document.getElementById('modalSignalement').classList.remove('hidden');
}

function fermerSignalement() {
  document.getElementById('modalSignalement').classList.add('hidden');
}
</script>
