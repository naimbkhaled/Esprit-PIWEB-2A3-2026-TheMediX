<?php
/** Expects: $pg, $search, $csrfToken */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$query = ['action' => 'admin_notes', 'q' => $search];
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="h5 mb-0">Notes de consultation</h2>
    <form method="GET" action="index.php" class="d-flex gap-2">
      <input type="hidden" name="page" value="naim_doissier_medicale">
      <input type="hidden" name="action" value="admin_notes">
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Motif, patient ou médecin" value="<?= $e($search) ?>">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>Date</th><th>Motif</th><th>Patient</th><th>Médecin</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($pg['rows'] as $r): ?>
        <tr>
          <td class="text-nowrap"><?= $e($r['created_at']) ?></td>
          <td class="fw-semibold"><?= $e($r['motif']) ?></td>
          <td><a href="index.php?page=naim_doissier_medicale&action=admin_dossier&id=<?= (int) $r['dossier_id'] ?>"><?= $e($r['patient']) ?></a></td>
          <td>Dr <?= $e($r['doctor']) ?></td>
          <td class="text-end">
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=admin_note_delete" class="d-inline js-confirm-delete"
                  data-title="Confirmation"
                  data-text="Supprimer la note « <?= $e($r['motif']) ?> » ?"
                  data-confirm="Confirmer">
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($pg['rows'])): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucune note trouvée.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php require __DIR__ . '/admin_pagination.php'; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Notes de consultation';
require __DIR__ . '/layout_admin_pro.php';
