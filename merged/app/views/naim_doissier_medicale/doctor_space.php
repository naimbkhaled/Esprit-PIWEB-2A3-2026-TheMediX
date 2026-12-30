<?php
/** Expects: $user, $patients (array), $search (string), $totalPatients (int), $myNotes (int) */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="mb-4">
  <h1 class="fw-bold mb-1"><i class="bi bi-hospital"></i> Espace médecin</h1>
  <p class="text-muted mb-0">Dr <strong><?= $e($user->getUsername()) ?></strong></p>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="card shadow-sm"><div class="card-body">
    <div class="text-muted small"><i class="bi bi-people text-primary"></i> Patients avec dossier</div>
    <div class="fs-3 fw-bold"><?= (int) $totalPatients ?></div>
  </div></div></div>
  <div class="col-6 col-lg-3"><div class="card shadow-sm"><div class="card-body">
    <div class="text-muted small"><i class="bi bi-journal-text text-success"></i> Mes notes de consultation</div>
    <div class="fs-3 fw-bold"><?= (int) $myNotes ?></div>
  </div></div></div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="h5 mb-0">Patients</h2>
    <form method="GET" action="index.php" class="d-flex gap-2">
      <input type="hidden" name="page" value="naim_doissier_medicale">
      <input type="hidden" name="action" value="doctor">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Rechercher nom ou e-mail"
             value="<?= $e($search) ?>">
      <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>Patient</th><th>Adresse e-mail</th><th>Groupe sanguin</th><th>Date de naissance</th><th>Antécédents</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($patients as $p): ?>
        <tr>
          <td class="fw-semibold"><?= $e($p['username']) ?></td>
          <td><?= $e($p['email']) ?></td>
          <td><?= $e($p['groupe_sanguin'] ?: '-') ?></td>
          <td><?= $e($p['date_naissance'] ?: '-') ?></td>
          <td><span class="badge bg-secondary"><?= (int) $p['nb_antecedents'] ?></span></td>
          <td class="text-end">
            <a class="btn btn-sm btn-primary" href="index.php?page=naim_doissier_medicale&action=doctor_patient&id=<?= (int) $p['dossier_id'] ?>">
              <i class="bi bi-folder2-open"></i> Ouvrir
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($patients)): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Aucun patient trouvé.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Espace médecin - The MediX';
require __DIR__ . '/layout_app.php';
