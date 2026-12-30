<?php
/** Expects: $pg, $search, $groupe, $csrfToken */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$query = ['action' => 'admin_dossiers', 'q' => $search, 'g' => $groupe];
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="h5 mb-0">Dossiers médicaux</h2>
    <form method="GET" action="index.php" class="d-flex gap-2">
      <input type="hidden" name="page" value="naim_doissier_medicale">
      <input type="hidden" name="action" value="admin_dossiers">
      <select name="g" class="form-select form-select-sm">
        <option value="">Tous les groupes sanguins</option>
        <?php foreach (NaimDossierMedicalModel::BLOOD_GROUPS as $g): ?>
          <option value="<?= $e($g) ?>" <?= $groupe === $g ? 'selected' : '' ?>><?= $e($g) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Nom ou e-mail" value="<?= $e($search) ?>">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Patient</th><th>Adresse e-mail</th><th>Groupe</th><th>Date de naissance</th><th>Antécédents</th><th>Notes</th><th>Créé le</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $r): ?>
        <tr>
          <td class="fw-semibold"><?= $e($r['username']) ?>
            <?php if (!$r['is_active']): ?><span class="badge bg-secondary ms-1">inactif</span><?php endif; ?></td>
          <td><?= $e($r['email']) ?></td>
          <td><?= $r['groupe_sanguin'] ? '<span class="badge bg-danger-subtle text-danger">' . $e($r['groupe_sanguin']) . '</span>' : '-' ?></td>
          <td><?= $e($r['date_naissance'] ?: '-') ?></td>
          <td><span class="badge bg-secondary"><?= (int) $r['nb_ant'] ?></span></td>
          <td><span class="badge bg-secondary"><?= (int) $r['nb_notes'] ?></span></td>
          <td class="text-nowrap"><?= $e($r['created_at']) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-primary" href="index.php?page=naim_doissier_medicale&action=admin_dossier&id=<?= (int) $r['id'] ?>" title="Consulter"><i class="bi bi-eye"></i></a>
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=admin_dossier_delete" class="d-inline js-confirm-delete"
                  data-title="Confirmation"
                  data-text="<?= $e('Tous les antécédents et notes de ' . $r['username'] . ' seront définitivement supprimés.') ?>"
                  data-confirm="Confirmer">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($pg['rows'])): ?><tr><td colspan="8" class="text-center text-muted py-4">Aucun dossier trouvé.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/admin_pagination.php'; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Dossiers médicaux';
require __DIR__ . '/layout_admin_pro.php';
