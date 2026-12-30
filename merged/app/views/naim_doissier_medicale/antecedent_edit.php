<?php
/** Expects: $antecedent (NaimAntecedentMedicalModel), $errors (array), $csrfToken (string) */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<?php if (!empty($errors)): ?>
  <div id="flash" data-icon="error" data-title="Veuillez vérifier le formulaire"
       data-text="<?= $e(implode("\n", $errors)) ?>"></div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card shadow-sm">
      <div class="card-header bg-white">
        <h1 class="h4 mb-0"><i class="bi bi-pencil-square me-1"></i> Modifier l'antécédent</h1>
      </div>
      <div class="card-body">
        <form method="POST" action="index.php?page=naim_doissier_medicale&action=antecedent_save" novalidate data-naim-validate="antecedent">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
          <input type="hidden" name="id" value="<?= $antecedent->getId() ?>">

          <div class="mb-3">
            <label for="type" class="form-label">Type</label>
            <select id="type" name="type" class="form-select">
              <?php foreach (NaimAntecedentMedicalModel::TYPES as $k => $label): ?>
                <option value="<?= $e($k) ?>" <?= $antecedent->getType() === $k ? 'selected' : '' ?>><?= $e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label for="titre" class="form-label">Titre</label>
            <input type="text" id="titre" name="titre" class="form-control"
                   value="<?= $e($antecedent->getTitre()) ?>">
          </div>
          <div class="mb-3">
            <label for="date_evenement" class="form-label">Date</label>
            <input type="date" id="date_evenement" name="date_evenement" class="form-control"
                   value="<?= $e($antecedent->getDateEvenement()) ?>">
          </div>
          <div class="mb-4">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" rows="4" class="form-control"><?= $e($antecedent->getDescription()) ?></textarea>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i> Enregistrer</button>
            <a href="index.php?page=naim_doissier_medicale&action=antecedents" class="btn btn-light">Annuler</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = "Modifier l'antécédent - The MediX";
require __DIR__ . '/layout_app.php';
