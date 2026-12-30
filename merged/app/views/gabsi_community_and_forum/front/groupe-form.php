<p class="crumb">
  <a href="<?= gabsi_community_and_forum_e($id ? gabsi_community_and_forum_url('groupe-detail', ['id' => $id]) : gabsi_community_and_forum_url('groupes')) ?>">
    <svg class="ic"><use href="#i-arrow-left"/></svg> Retour
  </a>
</p>

<section class="card" style="max-width:780px;width:100%;margin:0 auto;">
  <div class="card-h">
    <div>
      <small class="eyebrow">Espace Patient · THE MEDIX</small>
      <h2 style="font-size:1.3rem;margin-top:.15rem;"><?= $id ? 'Modifier mon groupe' : 'Créer un nouveau groupe' ?></h2>
    </div>
    <?php if ($id && !empty($groupe)): ?>
      <?= gabsi_community_and_forum_statut_badge($groupe->getStatut()) ?>
    <?php else: ?>
      <span class="chip warn"><i></i>Approbation admin requise</span>
    <?php endif; ?>
  </div>

  <form action="<?= gabsi_community_and_forum_e(gabsi_community_and_forum_url('groupe-save')) ?>" method="post" enctype="multipart/form-data"
        onsubmit="return validateAndConfirm(this, validerGroupe, 'Confirmation', '<?= $id ? 'Enregistrer les modifications de ce groupe ?' : 'Créer ce groupe et le soumettre pour approbation ?' ?>', 'Confirmer')"
        novalidate>
    <?= gabsi_community_and_forum_csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$id ?>">

    <!-- Logo du groupe (PC ou Galerie mobile) -->
    <div class="field">
      <label class="f-lbl" for="logo">Logo du groupe (facultatif — PC ou Galerie mobile)</label>
      <div class="dropzone">
        <div class="logo-prev" id="logoPreview">
          <?php if (!empty($old['logo']) && is_file(PUBLIC_PATH . '/' . $old['logo'])): ?>
            <img src="<?= gabsi_community_and_forum_e(BASE_URL . '/' . $old['logo']) ?>" alt="Logo actuel">
          <?php else: ?>
            <svg class="ic" style="width:1.8rem;height:1.8rem;"><use href="#i-image"/></svg>
          <?php endif; ?>
        </div>
        <div style="flex:1;min-width:200px;display:grid;gap:.45rem;">
          <div class="acts">
            <label for="logo" class="btn sm pri" style="cursor:pointer;">
              <svg class="ic"><use href="#i-upload"/></svg> Choisir une image / Galerie
            </label>
            <small id="logoFileName"><?= !empty($old['logo']) ? 'Logo actuel enregistré' : 'Aucun fichier choisi' ?></small>
          </div>
          <input type="file" id="logo" name="logo" accept="image/*" style="display:none"
                 onchange="previewUploadImage(this, 'logoPreview', 'logoFileName')">
          <small>Formats acceptés : JPG, PNG, GIF, WEBP (max 3 Mo). Sur mobile, ouvre directement la galerie photo.</small>
          <?php if (!empty($old['logo'])): ?>
            <label style="display:inline-flex;align-items:center;gap:.4rem;font-size:12px;color:var(--bad);cursor:pointer;">
              <input type="checkbox" name="remove_logo" value="1"> Supprimer le logo actuel
            </label>
          <?php endif; ?>
        </div>
      </div>
      <div class="err-msg" id="err-logo"><?= gabsi_community_and_forum_e($errors['logo'] ?? '') ?></div>
    </div>

    <?= gabsi_community_and_forum_champ('nom', 'Nom du groupe', 'input', $old, $errors, 'Ex: Vivre avec le diabète, Cuisine équilibrée...') ?>
    <p class="f-help" style="margin-bottom:1rem;">Entre 3 et 50 caractères. Un titre clair et engageant.</p>

    <?= gabsi_community_and_forum_champ('description', 'Description du groupe', 'area', $old, $errors, 'Présentez la mission du groupe, les objectifs et les sujets abordés...') ?>
    <p class="f-help" style="margin-bottom:1rem;">Entre 10 et 300 caractères.</p>

    <?= gabsi_community_and_forum_champ('regles', 'Règles de bienveillance et de modération', 'area', $old, $errors, 'Ex: Respect mutuel, confidentialité des échanges, aucun avis médical non validé...') ?>
    <p class="f-help" style="margin-bottom:1.25rem;">Entre 10 et 500 caractères.</p>

    <div class="nextbox" style="margin-bottom:1.25rem;">
      <svg class="ic"><use href="#i-clock"/></svg>
      <span>
        <?php if ($id): ?>
          Si votre groupe avait été rejeté, sa modification le repassera automatiquement en statut <strong>« En attente »</strong> pour une nouvelle validation.
        <?php else: ?>
          Tout nouveau groupe est créé avec le statut <strong>« En attente »</strong> puis est <strong>approuvé ou rejeté</strong> par l’administrateur.
        <?php endif; ?>
      </span>
    </div>

    <div class="acts">
      <button type="submit" class="btn pri">
        <svg class="ic"><use href="#i-check"/></svg> <?= $id ? 'Enregistrer les modifications' : 'Créer le groupe' ?>
      </button>
      <a href="<?= gabsi_community_and_forum_e($id ? gabsi_community_and_forum_url('groupe-detail', ['id' => $id]) : gabsi_community_and_forum_url('groupes')) ?>" class="btn">Annuler</a>
    </div>
  </form>
</section>
