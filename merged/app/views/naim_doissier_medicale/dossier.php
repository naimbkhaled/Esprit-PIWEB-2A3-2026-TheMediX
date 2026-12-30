<?php
/**
 * views/dossier.php
 * Expects: $user, $dossier (?NaimDossierMedicalModel), $antecedentCount (int),
 *          $errors (array), $csrfToken (string)
 */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$saved = $_GET['saved'] ?? '';

// Âge et IMC (affichage uniquement)
$age = null;
if ($dossier && $dossier->getDateNaissance()) {
    $age = (new DateTime($dossier->getDateNaissance()))->diff(new DateTime('today'))->y;
}
$bmi = null;
if ($dossier && $dossier->getTailleCm() && $dossier->getPoidsKg()) {
    $h = $dossier->getTailleCm() / 100;
    $bmi = round($dossier->getPoidsKg() / ($h * $h), 1);
}
$v = fn($getter) => $dossier ? $e($dossier->$getter()) : '';
?>

<?php if (!empty($errors)): ?>
  <div id="flash" data-icon="error" data-title="Veuillez vérifier le formulaire"
       data-text="<?= $e(implode("\n", $errors)) ?>"></div>
<?php elseif ($saved === 'dossier'): ?>
  <div id="flash" data-icon="success" data-title="Dossier enregistré"
       data-text="Votre dossier médical a bien été enregistré."></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="fw-bold mb-1">Dossier médical</h1>
    <p class="text-muted mb-0">Patient : <strong><?= $e($user->getUsername()) ?></strong></p>
  </div>
  <?php if ($dossier): ?>
    <a href="index.php?page=naim_doissier_medicale&action=antecedents" class="btn btn-primary">
      <i class="bi bi-clock-history"></i> Antécédents médicaux
      <span class="badge bg-light text-primary ms-1"><?= (int) $antecedentCount ?></span>
    </a>
  <?php endif; ?>
</div>

<?php if (!$dossier): ?>
  <div class="alert alert-info d-flex align-items-center gap-2">
    <i class="bi bi-info-circle fs-4"></i>
    <div>Vous n'avez pas encore de dossier médical. Remplissez le formulaire ci-dessous pour le créer, puis vous pourrez ajouter vos antécédents médicaux.</div>
  </div>
<?php else: ?>
  <div class="row g-3 mb-4">
    <?php
    $cards = [
      ['bi-droplet-fill text-danger', 'Groupe sanguin', $dossier->getGroupeSanguin() ?: '-'],
      ['bi-calendar-heart text-primary', 'Âge', $age !== null ? $age . ' ans' : '-'],
      ['bi-rulers text-primary', 'Taille', $dossier->getTailleCm() ? $dossier->getTailleCm() . ' cm' : '-'],
      ['bi-speedometer2 text-success', 'Poids', $dossier->getPoidsKg() ? $dossier->getPoidsKg() . ' kg' : '-'],
      ['bi-activity text-warning', 'IMC', $bmi !== null ? $bmi : '-'],
    ];
    foreach ($cards as [$icon, $label, $value]): ?>
      <div class="col-6 col-lg">
        <div class="card h-100 shadow-sm"><div class="card-body">
          <div class="text-muted small"><i class="bi <?= $e($icon) ?>"></i> <?= $e($label) ?></div>
          <div class="fs-4 fw-bold"><?= $e($value) ?></div>
        </div></div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="POST" action="index.php?page=naim_doissier_medicale&action=dossier" novalidate data-naim-validate="dossier">
  <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

  <!-- ===== Identité ===== -->
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="bi bi-person-vcard me-1"></i> Identité</h2></div>
    <div class="card-body row g-3">
      <div class="col-md-3">
        <label for="date_naissance" class="form-label">Date de naissance</label>
        <input type="date" id="date_naissance" name="date_naissance" class="form-control"
               value="<?= $v('getDateNaissance') ?>">
      </div>
      <div class="col-md-3">
        <label for="sexe" class="form-label">Sexe</label>
        <select id="sexe" name="sexe" class="form-select">
          <option value="">Non précisé</option>
          <option value="M" <?= $dossier && $dossier->getSexe() === 'M' ? 'selected' : '' ?>>Homme</option>
          <option value="F" <?= $dossier && $dossier->getSexe() === 'F' ? 'selected' : '' ?>>Femme</option>
        </select>
      </div>
      <div class="col-md-3">
        <label for="telephone" class="form-label">Téléphone</label>
        <input type="text" id="telephone" name="telephone" class="form-control"
               value="<?= $v('getTelephone') ?>">
      </div>
      <div class="col-md-3">
        <label for="profession" class="form-label">Profession</label>
        <input type="text" id="profession" name="profession" class="form-control"
               value="<?= $v('getProfession') ?>">
      </div>
    </div>
  </div>

  <!-- ===== Informations médicales ===== -->
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="bi bi-heart-pulse me-1"></i> Informations médicales</h2></div>
    <div class="card-body row g-3">
      <div class="col-md-3">
        <label for="groupe_sanguin" class="form-label">Groupe sanguin</label>
        <select id="groupe_sanguin" name="groupe_sanguin" class="form-select">
          <option value="">Non précisé</option>
          <?php foreach (NaimDossierMedicalModel::BLOOD_GROUPS as $g): ?>
            <option value="<?= $e($g) ?>" <?= $dossier && $dossier->getGroupeSanguin() === $g ? 'selected' : '' ?>><?= $e($g) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label for="taille_cm" class="form-label">Taille (cm)</label>
        <input type="text" id="taille_cm" name="taille_cm" class="form-control" inputmode="numeric"
               value="<?= $dossier ? $e($dossier->getTailleCm() ?? '') : '' ?>">
      </div>
      <div class="col-md-3">
        <label for="poids_kg" class="form-label">Poids (kg)</label>
        <input type="text" id="poids_kg" name="poids_kg" class="form-control" inputmode="decimal"
               value="<?= $dossier ? $e($dossier->getPoidsKg() ?? '') : '' ?>">
      </div>
      <div class="col-md-3">
        <label for="medecin_traitant" class="form-label">Médecin traitant</label>
        <input type="text" id="medecin_traitant" name="medecin_traitant" class="form-control"
               value="<?= $v('getMedecinTraitant') ?>">
      </div>
      <div class="col-md-6">
        <label for="allergies" class="form-label">Allergies</label>
        <textarea id="allergies" name="allergies" rows="3" class="form-control"
                  placeholder="Ex. : Pénicilline, arachides..."><?= $v('getAllergies') ?></textarea>
      </div>
      <div class="col-md-6">
        <label for="traitements_en_cours" class="form-label">Traitements en cours</label>
        <textarea id="traitements_en_cours" name="traitements_en_cours" rows="3" class="form-control"
                  placeholder="Ex. : Metformine 500 mg, 2 fois par jour"><?= $v('getTraitementsEnCours') ?></textarea>
      </div>
      <div class="col-md-6">
        <label for="numero_assurance" class="form-label">Numéro d'assurance</label>
        <input type="text" id="numero_assurance" name="numero_assurance" class="form-control"
               value="<?= $v('getNumeroAssurance') ?>">
      </div>
    </div>
  </div>

  <!-- ===== Contact d'urgence ===== -->
  <div class="card shadow-sm mb-4">
    <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="bi bi-telephone-outbound me-1"></i> Contact d'urgence</h2></div>
    <div class="card-body row g-3">
      <div class="col-md-6">
        <label for="contact_urgence_nom" class="form-label">Nom</label>
        <input type="text" id="contact_urgence_nom" name="contact_urgence_nom" class="form-control"
               value="<?= $v('getContactUrgenceNom') ?>">
      </div>
      <div class="col-md-6">
        <label for="contact_urgence_tel" class="form-label">Téléphone</label>
        <input type="text" id="contact_urgence_tel" name="contact_urgence_tel" class="form-control"
               value="<?= $v('getContactUrgenceTel') ?>">
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn-primary btn-lg">
    <i class="bi bi-check2-circle"></i> <?= $dossier ? 'Mettre à jour le dossier' : 'Créer mon dossier' ?>
  </button>
</form>

<?php if ($dossier && !empty($consultations)): ?>
  <div class="card shadow-sm mt-4">
    <div class="card-header bg-white"><h2 class="h5 mb-0"><i class="bi bi-journal-medical me-1"></i> Notes de mes médecins</h2></div>
    <div class="list-group list-group-flush">
      <?php foreach ($consultations as $n): ?>
        <div class="list-group-item">
          <strong><?= $e($n['motif']) ?></strong>
          <div class="text-muted small">Dr <?= $e($n['doctor_name']) ?> · <?= $e($n['created_at']) ?></div>
          <?php if ($n['diagnostic']): ?><div class="mt-2"><span class="text-muted small">Diagnostic :</span> <?= nl2br($e($n['diagnostic'])) ?></div><?php endif; ?>
          <?php if ($n['prescription']): ?><div class="mt-1"><span class="text-muted small">Ordonnance :</span> <?= nl2br($e($n['prescription'])) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php

$content = ob_get_clean();
$title = 'Dossier médical - The MediX';
require __DIR__ . '/layout_app.php';
