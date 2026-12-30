<?php
$hasImg = !empty($old['image_path']) || !empty($errors['image']);
$hasFile = !empty($old['fichier_path']) || !empty($errors['fichier']);
$hasLink = !empty($old['lien_externe']) || !empty($errors['lien_externe']);
?>
<p class="crumb">
  <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-detail', ['id' => $gid])) ?>">
    <svg class="ic"><use href="#i-arrow-left"/></svg> Retour au groupe : <?= gabsi_community_and_forum_e($groupe['nom'] ?? 'Groupe') ?>
  </a>
</p>

<section class="card" style="max-width:800px;width:100%;margin:0 auto;">
  <div class="card-h">
    <div>
      <small class="eyebrow">Groupe : <?= gabsi_community_and_forum_e($groupe['nom'] ?? 'Groupe') ?></small>
      <h2 style="font-size:1.3rem;margin-top:.15rem;"><?= $id ? 'Modifier ma publication' : 'Créer une publication' ?></h2>
    </div>
    <span class="chip prog"><i></i>Espace membre</span>
  </div>

  <form action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('publication-save')) ?>" method="post" enctype="multipart/form-data"
        onsubmit="return validateAndConfirm(this, validerPublication, 'Confirmation', '<?= $id ? 'Enregistrer les modifications de cette publication ?' : 'Publier ce message dans le groupe ?' ?>', 'Confirmer')"
        novalidate>
    <?= gabsi_community_and_forum_csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">
    <input type="hidden" name="groupe_id" value="<?= (int)$gid ?>">

    <?= gabsi_community_and_forum_champ('titre', 'Titre de la publication', 'input', $old, $errors, 'Ex: Comment gérer les fringales en soirée ? Mon astuce glycémie...') ?>
    <p class="f-help" style="margin-bottom:1rem;">Entre 5 et 150 caractères.</p>

    <div class="grid-2" style="margin-bottom:.25rem;">
      <div class="field">
        <label class="f-lbl" for="categorie">Catégorie thématique</label>
        <select id="categorie" name="categorie" class="f-ctrl <?= isset($errors['categorie']) ? 'is-invalid' : '' ?>">
          <option value="">-- Sélectionner une catégorie --</option>
          <?php foreach (['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'] as $catOption): ?>
            <option value="<?= gabsi_community_and_forum_e($catOption) ?>" <?= ($old['categorie'] ?? '') === $catOption ? 'selected' : '' ?>>
              <?= gabsi_community_and_forum_e($catOption) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="err-msg" id="err-categorie"><?= gabsi_community_and_forum_e($errors['categorie'] ?? '') ?></div>
      </div>

      <div class="field">
        <label class="f-lbl" for="type_publication">Type de publication</label>
        <select id="type_publication" name="type_publication" class="f-ctrl <?= isset($errors['type_publication']) ? 'is-invalid' : '' ?>">
          <option value="">-- Sélectionner un type --</option>
          <option value="question" <?= ($old['type_publication'] ?? 'question') === 'question' ? 'selected' : '' ?>>
            Question (demander de l’aide ou un avis)
          </option>
          <option value="experience" <?= ($old['type_publication'] ?? '') === 'experience' ? 'selected' : '' ?>>
            Expérience (partager mon vécu)
          </option>
          <option value="conseil" <?= ($old['type_publication'] ?? '') === 'conseil' ? 'selected' : '' ?>>
            Conseil (astuce ou routine saine)
          </option>
        </select>
        <div class="err-msg" id="err-type_publication"><?= gabsi_community_and_forum_e($errors['type_publication'] ?? '') ?></div>
      </div>
    </div>

    <?= gabsi_community_and_forum_champ('contenu', 'Contenu détaillé', 'area', $old, $errors, 'Décrivez votre question, votre expérience ou vos conseils...') ?>
    <p class="f-help" style="margin-bottom:1.25rem;">Minimum 10 caractères.</p>

    <!-- Petite interface de choix des médias / pièces jointes à ajouter -->
    <div class="field" style="margin-bottom:1.25rem;">
      <label class="f-lbl">Enrichir votre publication (options facultatives)</label>
      <div class="attach-toolbar">
        <button type="button" class="attach-btn <?= $hasImg ? 'on' : '' ?>" onclick="toggleAttachPanel('panel-img', this)">
          <svg class="ic"><use href="#i-image"/></svg> Ajouter une image
        </button>
        <button type="button" class="attach-btn <?= $hasFile ? 'on' : '' ?>" onclick="toggleAttachPanel('panel-file', this)">
          <svg class="ic"><use href="#i-clip"/></svg> Joindre un fichier
        </button>
        <button type="button" class="attach-btn <?= $hasLink ? 'on' : '' ?>" onclick="toggleAttachPanel('panel-link', this)">
          <svg class="ic"><use href="#i-link"/></svg> Ajouter un lien externe
        </button>
      </div>

      <!-- Option 1 : Image -->
      <div id="panel-img" class="attach-panel <?= $hasImg ? '' : 'hidden' ?>">
        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
          <div class="logo-prev" id="pubImgPreview">
            <?php if (!empty($old['image_path']) && is_file(PUBLIC_PATH . '/' . $old['image_path'])): ?>
              <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $old['image_path']) ?>" alt="Image jointe">
            <?php else: ?>
              <svg class="ic" style="width:1.6rem;height:1.6rem;"><use href="#i-image"/></svg>
            <?php endif; ?>
          </div>
          <div style="flex:1;display:grid;gap:.35rem;">
            <div class="acts">
              <label for="image" class="btn sm pri" style="cursor:pointer;">
                <svg class="ic"><use href="#i-upload"/></svg> Choisir une image / Galerie
              </label>
              <small id="pubImgName"><?= !empty($old['image_path']) ? 'Image enregistrée' : 'Aucune image' ?></small>
            </div>
            <input type="file" id="image" name="image" accept="image/*" style="display:none"
                   onchange="previewUploadImage(this, 'pubImgPreview', 'pubImgName')">
            <small>JPG, PNG, GIF ou WEBP (max 4 Mo).</small>
            <?php if (!empty($old['image_path'])): ?>
              <label style="display:inline-flex;align-items:center;gap:.35rem;font-size:12px;color:var(--bad);cursor:pointer;">
                <input type="checkbox" name="remove_image" value="1"> Supprimer l’image actuelle
              </label>
            <?php endif; ?>
          </div>
        </div>
        <div class="err-msg" id="err-image"><?= gabsi_community_and_forum_e($errors['image'] ?? '') ?></div>
      </div>

      <!-- Option 2 : Fichier -->
      <div id="panel-file" class="attach-panel <?= $hasFile ? '' : 'hidden' ?>">
        <div class="acts">
          <label for="fichier" class="btn sm" style="cursor:pointer;">
            <svg class="ic"><use href="#i-clip"/></svg> Sélectionner un document
          </label>
          <small id="pubFileName"><?= !empty($old['fichier_nom']) ? gabsi_community_and_forum_e($old['fichier_nom']) : 'Aucun fichier sélectionné' ?></small>
        </div>
        <input type="file" id="fichier" name="fichier" accept=".pdf,.doc,.docx,.txt,.xls,.xlsx,.csv,.zip" style="display:none"
               onchange="previewFileName(this, 'pubFileName')">
        <small>Formats acceptés : PDF, Word, Excel, TXT, CSV, ZIP (max 5 Mo).</small>
        <?php if (!empty($old['fichier_path'])): ?>
          <label style="display:inline-flex;align-items:center;gap:.35rem;font-size:12px;color:var(--bad);cursor:pointer;">
            <input type="checkbox" name="remove_fichier" value="1"> Supprimer le fichier actuel
          </label>
        <?php endif; ?>
        <div class="err-msg" id="err-fichier"><?= gabsi_community_and_forum_e($errors['fichier'] ?? '') ?></div>
      </div>

      <!-- Option 3 : Lien -->
      <div id="panel-link" class="attach-panel <?= $hasLink ? '' : 'hidden' ?>">
        <label class="f-lbl" for="lien_externe" style="font-size:12.5px;">URL d’un article, vidéo ou ressource santé</label>
        <input type="text" id="lien_externe" name="lien_externe" class="f-ctrl <?= isset($errors['lien_externe']) ? 'is-invalid' : '' ?>"
               placeholder="https://www.exemple-sante.fr/article..." value="<?= gabsi_community_and_forum_e($old['lien_externe'] ?? '') ?>">
        <div class="err-msg" id="err-lien_externe"><?= gabsi_community_and_forum_e($errors['lien_externe'] ?? '') ?></div>
      </div>
    </div>

    <div class="acts">
      <button type="submit" class="btn pri">
        <svg class="ic"><use href="#i-send"/></svg> <?= $id ? 'Enregistrer les modifications' : 'Publier dans le groupe' ?>
      </button>
      <a href="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-detail', ['id' => $gid])) ?>" class="btn">Annuler</a>
    </div>
  </form>
</section>

<script>
function toggleAttachPanel(panelId, btn) {
  var panel = document.getElementById(panelId);
  if (panel) {
    panel.classList.toggle('hidden');
    if (btn) btn.classList.toggle('on', !panel.classList.contains('hidden'));
  }
}
</script>
