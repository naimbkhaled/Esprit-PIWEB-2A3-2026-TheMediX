<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1 class="h3 mb-1"><?= $id ? 'Modifier ma publication' : 'Créer une publication' ?></h1>
        <p class="text-muted small mb-0">
          Groupe : <strong><?= e($groupe['nom'] ?? 'Groupe de soutien') ?></strong>
        </p>
      </div>
      <a href="<?= e(url('groupe-detail', ['id' => $gid])) ?>" class="text-muted text-decoration-none small">
        &larr; Retour au groupe
      </a>
    </div>

    <form action="<?= e(url('publication-save')) ?>" method="post" class="panel p-4 shadow-sm" onsubmit="return validerPublication()" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int)$id ?>">
      <input type="hidden" name="groupe_id" value="<?= (int)$gid ?>">

      <?= champ('titre', 'Titre de la publication', 'input', $old, $errors, 'Ex: Comment gérer les fringales en soirée ? Mon astuce glycémie...') ?>
      <div class="form-text mt-n2 mb-3 small">Entre 5 et 150 caractères. Formulez une question ou un sujet précis.</div>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="categorie">Catégorie thématique</label>
          <select id="categorie" name="categorie" class="form-select <?= isset($errors['categorie']) ? 'is-invalid' : '' ?>">
            <option value="">-- Sélectionner une catégorie --</option>
            <?php foreach (['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'] as $catOption): ?>
              <option value="<?= e($catOption) ?>" <?= ($old['categorie'] ?? '') === $catOption ? 'selected' : '' ?>>
                <?= e($catOption) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback" id="err-categorie"><?= e($errors['categorie'] ?? '') ?></div>
        </div>

        <div class="col-md-6">
          <label class="form-label" for="type_publication">Type de publication</label>
          <select id="type_publication" name="type_publication" class="form-select <?= isset($errors['type_publication']) ? 'is-invalid' : '' ?>">
            <option value="">-- Sélectionner un type --</option>
            <option value="question" <?= ($old['type_publication'] ?? 'question') === 'question' ? 'selected' : '' ?>>
              Question (demander de l’aide ou un avis)
            </option>
            <option value="experience" <?= ($old['type_publication'] ?? '') === 'experience' ? 'selected' : '' ?>>
              Expérience (partager mon vécu)
            </option>
            <option value="conseil" <?= ($old['type_publication'] ?? '') === 'conseil' ? 'selected' : '' ?>>
              Conseil (partager une astuce ou une routine saine)
            </option>
          </select>
          <div class="invalid-feedback" id="err-type_publication"><?= e($errors['type_publication'] ?? '') ?></div>
        </div>
      </div>

      <?= champ('contenu', 'Contenu détaillé', 'area', $old, $errors, 'Décrivez en détail votre situation, vos interrogations ou les conseils que vous souhaitez partager...') ?>
      <div class="form-text mt-n2 mb-4 small">Minimum 10 caractères. Soyez clair et bienveillant.</div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-hc">
          <i class="bi bi-send"></i> <?= $id ? 'Enregistrer les modifications' : 'Publier dans le groupe' ?>
        </button>
        <a href="<?= e(url('groupe-detail', ['id' => $gid])) ?>" class="btn btn-outline-secondary">
          Annuler
        </a>
      </div>
    </form>
  </div>
</div>
