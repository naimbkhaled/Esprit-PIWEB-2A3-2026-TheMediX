<?php
/** Expects: $patient (dossier, username, email), $antecedents, $notes, $csrfToken */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$d = $patient['dossier'];
$badge = ['maladie_chronique'=>'danger','chirurgie'=>'primary','hospitalisation'=>'warning','familial'=>'info','autre'=>'secondary'];
$age = $d->getDateNaissance() ? (new DateTime($d->getDateNaissance()))->diff(new DateTime('today'))->y : null;
$info = [
  'Âge' => $age !== null ? $age . ' ans' : '-',
  'Sexe' => $d->getSexe() === 'M' ? 'Homme' : ($d->getSexe() === 'F' ? 'Femme' : '-'),
  'Groupe sanguin' => $d->getGroupeSanguin() ?: '-',
  'Taille' => $d->getTailleCm() ? $d->getTailleCm() . ' cm' : '-',
  'Poids' => $d->getPoidsKg() ? $d->getPoidsKg() . ' kg' : '-',
  'Téléphone' => $d->getTelephone() ?: '-',
  'Profession' => $d->getProfession() ?: '-',
  'Médecin traitant' => $d->getMedecinTraitant() ?: '-',
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h2 class="fw-bold mb-0"><?= $e($patient['username']) ?></h2>
    <span class="text-muted"><?= $e($patient['email']) ?></span>
  </div>
  <a href="index.php?page=naim_doissier_medicale&action=admin_dossiers" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Tous les dossiers</a>
</div>

<div class="alert alert-secondary py-2 small"><i class="bi bi-eye"></i> Mode lecture seule. L'ouverture de ce dossier a été enregistrée dans le journal d'audit.</div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-white"><h3 class="h6 mb-0">Informations du patient</h3></div>
  <div class="card-body row g-3">
    <?php foreach ($info as $label => $value): ?>
      <div class="col-6 col-lg-3"><div class="text-muted small"><?= $e($label) ?></div><div class="fw-semibold"><?= $e($value) ?></div></div>
    <?php endforeach; ?>
    <div class="col-md-6"><div class="text-muted small">Allergies</div><div class="fw-semibold text-danger"><?= nl2br($e($d->getAllergies() ?: '-')) ?></div></div>
    <div class="col-md-6"><div class="text-muted small">Traitements en cours</div><div class="fw-semibold"><?= nl2br($e($d->getTraitementsEnCours() ?: '-')) ?></div></div>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-white"><h3 class="h6 mb-0">Antécédents médicaux <span class="badge bg-secondary"><?= count($antecedents) ?></span></h3></div>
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
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=admin_antecedent_delete" class="d-inline js-confirm-delete"
                  data-title="Confirmation"
                  data-text="Supprimer l'antécédent « <?= $e($a->getTitre()) ?> » ?"
                  data-confirm="Confirmer">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= $a->getId() ?>">
              <input type="hidden" name="dossier_id" value="<?= $d->getId() ?>">
              <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($antecedents)): ?><tr><td colspan="5" class="text-center text-muted py-3">Aucun antécédent.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white"><h3 class="h6 mb-0">Notes de consultation <span class="badge bg-secondary"><?= count($notes) ?></span></h3></div>
  <div class="list-group list-group-flush">
    <?php foreach ($notes as $n): ?>
      <div class="list-group-item">
        <div class="d-flex justify-content-between">
          <div>
            <strong><?= $e($n['motif']) ?></strong>
            <div class="text-muted small">Dr <?= $e($n['doctor_name']) ?> · <?= $e($n['created_at']) ?></div>
          </div>
          <form method="POST" action="index.php?page=naim_doissier_medicale&action=admin_note_delete" class="js-confirm-delete"
                data-title="Confirmation"
                data-text="Supprimer la note « <?= $e($n['motif']) ?> » ?"
                data-confirm="Confirmer">
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
            <input type="hidden" name="dossier_id" value="<?= $d->getId() ?>">
            <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
          </form>
        </div>
        <?php if ($n['diagnostic']): ?><div class="mt-2"><span class="text-muted small">Diagnostic :</span> <?= nl2br($e($n['diagnostic'])) ?></div><?php endif; ?>
        <?php if ($n['prescription']): ?><div class="mt-1"><span class="text-muted small">Ordonnance :</span> <?= nl2br($e($n['prescription'])) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (empty($notes)): ?><div class="list-group-item text-center text-muted py-3">Aucune note de consultation.</div><?php endif; ?>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Dossier médical';
require __DIR__ . '/layout_admin_pro.php';
