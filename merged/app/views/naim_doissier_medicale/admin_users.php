<?php
/** Expects: $users, $search, $roleFilter, $csrfToken */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$roleBadge = ['admin' => 'danger', 'doctor' => 'success', 'user' => 'primary'];
$roleLabel = ['admin' => 'Admin', 'doctor' => 'Médecin', 'user' => 'Patient'];
$me = (int) ($_SESSION['user_id'] ?? 0);
?>
<div class="card shadow-sm">
  <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="h5 mb-0">Comptes <span class="badge bg-secondary"><?= count($users) ?></span></h2>
    <form method="GET" action="index.php" class="d-flex gap-2">
      <input type="hidden" name="page" value="naim_doissier_medicale">
      <input type="hidden" name="action" value="admin_users">
      <select name="role" class="form-select form-select-sm">
        <option value="">Tous les rôles</option>
        <?php foreach ($roleLabel as $k => $l): ?>
          <option value="<?= $e($k) ?>" <?= $roleFilter === $k ? 'selected' : '' ?>><?= $e($l) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Rechercher" value="<?= $e($search) ?>">
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>ID</th><th>Nom d'utilisateur</th><th>Adresse e-mail</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($users as $u):
        $protected = $u['role'] === 'admin' || (int) $u['id'] === $me;
        $toDoctor  = $u['role'] !== 'doctor'; ?>
        <tr>
          <td><?= (int) $u['id'] ?></td>
          <td class="fw-semibold"><?= $e($u['username']) ?></td>
          <td><?= $e($u['email']) ?></td>
          <td><span class="badge bg-<?= $e($roleBadge[$u['role']] ?? 'secondary') ?>"><?= $e($roleLabel[$u['role']] ?? $u['role']) ?></span></td>
          <td><?= $u['is_active'] ? '<span class="badge bg-success-subtle text-success">Actif</span>' : '<span class="badge bg-secondary">Inactif</span>' ?></td>
          <td class="text-nowrap"><?= $e($u['created_at']) ?></td>
          <td class="text-end text-nowrap">
            <?php if ($protected): ?>
              <span class="text-muted small"><i class="bi bi-lock"></i> Protégé</span>
            <?php else: ?>
              <form method="POST" action="index.php?page=naim_doissier_medicale&action=admin_user_role" class="d-inline js-confirm-delete"
                    data-title="<?= $toDoctor ? 'Promouvoir en médecin ?' : 'Revenir en patient ?' ?>"
                    data-text="<?= $e($toDoctor
                        ? $u['username'] . ' pourra consulter tous les dossiers patients.'
                        : $u['username'] . " n'aura plus accès aux dossiers patients.") ?>"
                    data-icon="question" data-confirm="Confirmer">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <input type="hidden" name="role" value="<?= $toDoctor ? 'doctor' : 'user' ?>">
                <button class="btn btn-sm btn-outline-success"><i class="bi bi-person-gear"></i> <?= $toDoctor ? 'Passer médecin' : 'Passer patient' ?></button>
              </form>
              <form method="POST" action="index.php?page=naim_doissier_medicale&action=admin_user_active" class="d-inline js-confirm-delete"
                    data-title="<?= $u['is_active'] ? 'Désactiver ce compte ?' : 'Réactiver ce compte ?' ?>"
                    data-text="<?= $e($u['username']) ?>" data-icon="warning" data-confirm="Confirmer">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <input type="hidden" name="active" value="<?= $u['is_active'] ? '0' : '1' ?>">
                <button class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'danger' : 'primary' ?>">
                  <i class="bi bi-<?= $u['is_active'] ? 'person-slash' : 'person-check' ?>"></i> <?= $u['is_active'] ? 'Désactiver' : 'Activer' ?>
                </button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($users)): ?><tr><td colspan="7" class="text-center text-muted py-4">Aucun compte trouvé.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Utilisateurs & rôles';
require __DIR__ . '/layout_admin_pro.php';
