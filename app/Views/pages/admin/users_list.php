<?php
$heading = match ($currentAction) {
    'admin_doctors' => 'Médecins inscrits',
    'admin_patients' => 'Patients inscrits',
    default => 'Tous les utilisateurs',
};
?>
<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Gestion des comptes</div>
            <h2><?= e($heading) ?></h2>
        </div>
        <a href="<?= e(url('admin_user_create')) ?>" class="btn pri">
            <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
            <span>Ajouter un utilisateur</span>
        </a>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="<?= e($currentAction) ?>">
        <div class="field">
            <label for="au-q">Recherche</label>
            <input type="text" id="au-q" name="q" class="input" value="<?= e($search) ?>" placeholder="Nom, prénom ou e-mail...">
        </div>
        <?php if (!$lockRole): ?>
            <div class="field">
                <label for="au-role">Rôle</label>
                <select id="au-role" name="role" class="input">
                    <option value="">Tous</option>
                    <option value="patient" <?= $roleFilter === 'patient' ? 'selected' : '' ?>>Patient</option>
                    <option value="medecin" <?= $roleFilter === 'medecin' ? 'selected' : '' ?>>Médecin</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                </select>
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="au-statut">Statut</label>
            <select id="au-statut" name="statut" class="input">
                <option value="">Tous</option>
                <option value="actif" <?= $statutFilter === 'actif' ? 'selected' : '' ?>>Actif</option>
                <option value="suspendu" <?= $statutFilter === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
            </select>
        </div>
        <button type="submit" class="btn pri">Filtrer</button>
        <a href="<?= e(url($currentAction)) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($users): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Détails</th>
                        <th>Téléphone</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:.65rem;">
                                    <span class="av"><?= e(initials($u['prenom'], $u['nom'])) ?></span>
                                    <div>
                                        <strong><?= e($u['prenom'] . ' ' . $u['nom']) ?></strong>
                                        <div class="muted" style="font-size:.8rem;"><?= e($u['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e(roleLabel($u['role'])) ?></td>
                            <td>
                                <?php if ($u['role'] === 'medecin'): ?>
                                    <span><?= e($u['specialite'] ?? '—') ?></span>
                                    <div class="muted" style="font-size:.8rem;"><?= e($u['numero_ordre'] ?? '') ?></div>
                                <?php elseif ($u['role'] === 'patient'): ?>
                                    <span>Groupe <?= e($u['groupe_sanguin'] ?: '—') ?></span>
                                    <div class="muted" style="font-size:.8rem;"><?= e(formatDateFr($u['date_naissance'] ?? null)) ?></div>
                                <?php else: ?>
                                    <span class="muted">Accès complet</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($u['telephone'] ?: '—') ?></td>
                            <td><span class="chip <?= e(statutChipClass($u['statut'])) ?>"><?= e(statutLabel($u['statut'])) ?></span></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= e(url('admin_user_edit', ['id' => (int) $u['id']])) ?>" class="ib warn" title="Modifier" aria-label="Modifier">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-edit"></use></svg>
                                    </a>
                                    <?php if ((int) $u['id'] !== (int) $_SESSION['user_id']): ?>
                                        <form method="post" action="<?= e(url('admin_user_toggle')) ?>" class="inline-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <button type="submit" class="ib <?= $u['statut'] === 'actif' ? 'warn' : 'ok' ?>" title="<?= $u['statut'] === 'actif' ? 'Suspendre' : 'Réactiver' ?>" aria-label="<?= $u['statut'] === 'actif' ? 'Suspendre' : 'Réactiver' ?>">
                                                <svg class="ic" aria-hidden="true"><use href="#ic-shield"></use></svg>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= e(url('admin_user_delete')) ?>" class="inline-form" data-confirm="Supprimer définitivement cet utilisateur et toutes ses données ?">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                            <button type="submit" class="ib bad" title="Supprimer" aria-label="Supprimer">
                                                <svg class="ic" aria-hidden="true"><use href="#ic-trash"></use></svg>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pg['total_pages'] > 1): ?>
            <div class="pagination">
                <span>Page <?= (int) $pg['current_page'] ?> sur <?= (int) $pg['total_pages'] ?> (<?= (int) $pg['total'] ?> résultats)</span>
                <div class="pagination-links">
                    <?php for ($i = 1; $i <= $pg['total_pages']; $i++): ?>
                        <a href="<?= e(url($currentAction, array_filter([
                            'role' => $lockRole ? null : $roleFilter,
                            'statut' => $statutFilter,
                            'q' => $search,
                            'p' => $i,
                        ]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state"><p>Aucun utilisateur trouvé.</p></div>
    <?php endif; ?>
</div>
