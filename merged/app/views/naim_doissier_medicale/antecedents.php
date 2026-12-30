<?php
/**
 * views/antecedents.php
 * Expects: $user, $dossier, $antecedents (array), $errors (array), $csrfToken (string)
 */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$messages = [
    'added'   => ['Antécédent ajouté',    "L'antécédent a été ajouté à votre historique médical."],
    'updated' => ['Antécédent modifié',   'Vos modifications ont bien été enregistrées.'],
    'deleted' => ['Antécédent supprimé',  "L'antécédent a été retiré de votre historique."],
];
$saved = $_GET['saved'] ?? '';

$badge = [
    'maladie_chronique' => 'danger',
    'chirurgie'         => 'primary',
    'hospitalisation'   => 'warning',
    'familial'          => 'info',
    'autre'             => 'secondary',
];
?>

<?php if (!empty($errors)): ?>
  <div id="flash" data-icon="error" data-title="Veuillez vérifier le formulaire"
       data-text="<?= $e(implode("\n", $errors)) ?>"></div>
<?php elseif (isset($messages[$saved])): ?>
  <div id="flash" data-icon="success" data-title="<?= $e($messages[$saved][0]) ?>"
       data-text="<?= $e($messages[$saved][1]) ?>"></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="fw-bold mb-1">Antécédents médicaux</h1>
    <p class="text-muted mb-0">Patient : <strong><?= $e($user->getUsername()) ?></strong></p>
  </div>
  <div class="d-flex gap-2">
    <a href="index.php?page=naim_doissier_medicale&action=dossier" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Retour au dossier
    </a>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
      <i class="bi bi-plus-lg"></i> Ajouter un antécédent
    </button>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white">
    <h2 class="h5 mb-0"><i class="bi bi-clock-history me-1"></i> Antécédents
      <span class="badge bg-secondary ms-1"><?= count($antecedents) ?></span></h2>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>Date</th><th>Type</th><th>Titre</th><th>Description</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach ($antecedents as $a): ?>
        <tr>
          <td class="text-nowrap"><?= $e($a->getDateEvenement() ?: '-') ?></td>
          <td>
            <span class="badge bg-<?= $e($badge[$a->getType()] ?? 'secondary') ?>">
              <?= $e(NaimAntecedentMedicalModel::TYPES[$a->getType()] ?? $a->getType()) ?>
            </span>
          </td>
          <td class="fw-semibold"><?= $e($a->getTitre()) ?></td>
          <td class="text-muted"><?= nl2br($e($a->getDescription())) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="index.php?page=naim_doissier_medicale&action=antecedent_edit&id=<?= $a->getId() ?>" title="Modifier">
              <i class="bi bi-pencil"></i>
            </a>
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=antecedent_delete" class="d-inline js-confirm-delete"
                  data-title="Confirmation"
                  data-text="Supprimer l'antécédent « <?= $e($a->getTitre()) ?> » ?"
                  data-confirm="Confirmer">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= $a->getId() ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($antecedents)): ?>
        <tr><td colspan="5" class="text-center text-muted py-4">
          <i class="bi bi-inbox fs-3 d-block mb-1"></i>Aucun antécédent enregistré. Cliquez sur « Ajouter un antécédent ».
        </td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ========== FENÊTRE D'AJOUT ========== -->
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" action="index.php?page=naim_doissier_medicale&action=antecedent_save" novalidate data-naim-validate="antecedent">
        <div class="modal-header">
          <h5 class="modal-title">Ajouter un antécédent</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
          <input type="hidden" name="id" value="0">

          <div class="mb-3">
            <label for="type" class="form-label">Type</label>
            <select id="type" name="type" class="form-select">
              <?php foreach (NaimAntecedentMedicalModel::TYPES as $k => $label): ?>
                <option value="<?= $e($k) ?>"><?= $e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label for="titre" class="form-label">Titre</label>
            <input type="text" id="titre" name="titre" class="form-control"
                   placeholder="Ex. : Diabète de type 2">
          </div>
          <div class="mb-3">
            <label for="date_evenement" class="form-label">Date</label>
            <input type="date" id="date_evenement" name="date_evenement" class="form-control">
          </div>
          <div class="mb-0">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" rows="3" class="form-control"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Antécédents médicaux - The MediX';
require __DIR__ . '/layout_app.php';
