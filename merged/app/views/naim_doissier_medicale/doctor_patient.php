<?php
/**
 * Expects: $patient (array: dossier, username, email), $antecedents, $notes (array),
 *          $errors, $csrfToken, $user (the doctor)
 */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$d = $patient['dossier'];

$messages = [
    'added'        => ['Antécédent ajouté',   "L'antécédent a été ajouté au dossier du patient."],
    'deleted'      => ['Antécédent supprimé', "L'antécédent a été supprimé."],
    'note_added'   => ['Note enregistrée',    'La note de consultation a été ajoutée.'],
    'note_deleted' => ['Note supprimée',      'La note de consultation a été supprimée.'],
];
$saved = $_GET['saved'] ?? '';
$badge = ['maladie_chronique'=>'danger','chirurgie'=>'primary','hospitalisation'=>'warning','familial'=>'info','autre'=>'secondary'];
$age = $d->getDateNaissance() ? (new DateTime($d->getDateNaissance()))->diff(new DateTime('today'))->y : null;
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
    <h1 class="fw-bold mb-1"><?= $e($patient['username']) ?></h1>
    <p class="text-muted mb-0"><?= $e($patient['email']) ?></p>
  </div>
  <a href="index.php?page=naim_doissier_medicale&action=doctor" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Tous les patients</a>
</div>

<!-- ===== Informations du patient (lecture seule) ===== -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="bi bi-person-vcard me-1"></i> Informations du patient</h2></div>
  <div class="card-body">
    <div class="row g-3">
      <?php
      $info = [
        'Âge' => $age !== null ? $age . ' ans' : '-',
        'Sexe' => $d->getSexe() === 'M' ? 'Homme' : ($d->getSexe() === 'F' ? 'Femme' : '-'),
        'Groupe sanguin' => $d->getGroupeSanguin() ?: '-',
        'Taille' => $d->getTailleCm() ? $d->getTailleCm() . ' cm' : '-',
        'Poids' => $d->getPoidsKg() ? $d->getPoidsKg() . ' kg' : '-',
        'Téléphone' => $d->getTelephone() ?: '-',
        'Profession' => $d->getProfession() ?: '-',
        'Médecin traitant' => $d->getMedecinTraitant() ?: '-',
        "Contact d'urgence" => trim($d->getContactUrgenceNom() . ' ' . $d->getContactUrgenceTel()) ?: '-',
        "Numéro d'assurance" => $d->getNumeroAssurance() ?: '-',
      ];
      foreach ($info as $label => $value): ?>
        <div class="col-6 col-lg-3">
          <div class="text-muted small"><?= $e($label) ?></div>
          <div class="fw-semibold"><?= $e($value) ?></div>
        </div>
      <?php endforeach; ?>
      <div class="col-md-6">
        <div class="text-muted small">Allergies</div>
        <div class="fw-semibold text-danger"><?= nl2br($e($d->getAllergies() ?: '-')) ?></div>
      </div>
      <div class="col-md-6">
        <div class="text-muted small">Traitements en cours</div>
        <div class="fw-semibold"><?= nl2br($e($d->getTraitementsEnCours() ?: '-')) ?></div>
      </div>
    </div>
  </div>
</div>

<!-- ===== Antécédents ===== -->
<div class="card shadow-sm mb-4">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h2 class="h5 mb-0"><i class="bi bi-clock-history me-1"></i> Antécédents médicaux
      <span class="badge bg-secondary ms-1"><?= count($antecedents) ?></span></h2>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addAntecedent">
      <i class="bi bi-plus-lg"></i> Ajouter
    </button>
  </div>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th>Date</th><th>Type</th><th>Titre</th><th>Description</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($antecedents as $a): ?>
        <tr>
          <td class="text-nowrap"><?= $e($a->getDateEvenement() ?: '-') ?></td>
          <td><span class="badge bg-<?= $e($badge[$a->getType()] ?? 'secondary') ?>"><?= $e(NaimAntecedentMedicalModel::TYPES[$a->getType()] ?? $a->getType()) ?></span></td>
          <td class="fw-semibold"><?= $e($a->getTitre()) ?></td>
          <td class="text-muted"><?= nl2br($e($a->getDescription())) ?></td>
          <td class="text-end">
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=doctor_antecedent_delete" class="d-inline js-confirm-delete"
                  data-title="Confirmation"
                  data-text="Supprimer l'antécédent « <?= $e($a->getTitre()) ?> » ?"
                  data-confirm="Confirmer">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="dossier_id" value="<?= $d->getId() ?>">
              <input type="hidden" name="id" value="<?= $a->getId() ?>">
              <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($antecedents)): ?>
        <tr><td colspan="5" class="text-center text-muted py-3">Aucun antécédent.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===== Notes de consultation ===== -->
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <h2 class="h5 mb-0"><i class="bi bi-journal-medical me-1"></i> Notes de consultation
      <span class="badge bg-secondary ms-1"><?= count($notes) ?></span></h2>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addNote">
      <i class="bi bi-plus-lg"></i> Nouvelle note
    </button>
  </div>
  <div class="list-group list-group-flush">
    <?php foreach ($notes as $n): ?>
      <div class="list-group-item">
        <div class="d-flex justify-content-between">
          <div>
            <strong><?= $e($n['motif']) ?></strong>
            <div class="text-muted small">Dr <?= $e($n['doctor_name']) ?> · <?= $e($n['created_at']) ?></div>
          </div>
          <?php if ((int) $n['doctor_id'] === $user->getId()): ?>
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=doctor_note_delete" class="js-confirm-delete"
                  data-title="Confirmation"
                  data-text="Supprimer la note « <?= $e($n['motif']) ?> » ?"
                  data-confirm="Confirmer">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="dossier_id" value="<?= $d->getId() ?>">
              <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          <?php endif; ?>
        </div>
        <?php if ($n['diagnostic']): ?><div class="mt-2"><span class="text-muted small">Diagnostic :</span> <?= nl2br($e($n['diagnostic'])) ?></div><?php endif; ?>
        <?php if ($n['prescription']): ?><div class="mt-1"><span class="text-muted small">Ordonnance :</span> <?= nl2br($e($n['prescription'])) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (empty($notes)): ?>
      <div class="list-group-item text-center text-muted py-3">Aucune note de consultation pour le moment.</div>
    <?php endif; ?>
  </div>
</div>

<!-- ===== Modale : ajouter un antécédent ===== -->
<div class="modal fade" id="addAntecedent" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="index.php?page=naim_doissier_medicale&action=doctor_antecedent_save" novalidate data-naim-validate="antecedent">
      <div class="modal-header"><h5 class="modal-title">Ajouter un antécédent</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="dossier_id" value="<?= $d->getId() ?>">
        <input type="hidden" name="id" value="0">
        <div class="mb-3"><label class="form-label">Type</label>
          <select name="type" class="form-select">
            <?php foreach (NaimAntecedentMedicalModel::TYPES as $k => $label): ?>
              <option value="<?= $e($k) ?>"><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select></div>
        <div class="mb-3"><label class="form-label">Titre</label>
          <input type="text" name="titre" class="form-control"></div>
        <div class="mb-3"><label class="form-label">Date</label>
          <input type="date" name="date_evenement" class="form-control"></div>
        <div><label class="form-label">Description</label>
          <textarea name="description" rows="3" class="form-control"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
        <button class="btn btn-primary">Ajouter</button>
      </div>
    </form>
  </div></div>
</div>

<!-- ===== Modale : nouvelle note ===== -->
<div class="modal fade" id="addNote" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form method="POST" action="index.php?page=naim_doissier_medicale&action=doctor_note_save" novalidate data-naim-validate="note">
      <div class="modal-header"><h5 class="modal-title">Nouvelle note de consultation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="dossier_id" value="<?= $d->getId() ?>">
        <div class="mb-3"><label class="form-label">Motif de consultation</label>
          <input type="text" name="motif" class="form-control"></div>
        <div class="mb-3"><label class="form-label">Diagnostic</label>
          <textarea name="diagnostic" rows="3" class="form-control"></textarea></div>
        <div><label class="form-label">Ordonnance</label>
          <textarea name="prescription" rows="3" class="form-control"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
        <button class="btn btn-primary">Enregistrer la note</button>
      </div>
    </form>
  </div></div>
</div>

<?php
$content = ob_get_clean();
$title = 'Patient - The MediX';
require __DIR__ . '/layout_app.php';
