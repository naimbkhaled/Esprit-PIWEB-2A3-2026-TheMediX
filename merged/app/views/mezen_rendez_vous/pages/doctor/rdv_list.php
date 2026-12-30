<?php
$heading = match ($mode) {
    'today' => 'Agenda du jour',
    'pending' => 'Demandes en attente',
    default => 'Historique des rendez-vous',
};
$currentAction = match ($mode) {
    'today' => 'doctor_rdv_today',
    'pending' => 'doctor_rdv_pending',
    default => 'doctor_rdv_history',
};
$rdvControllerAction = match ($mode) {
    'today' => 'doctorToday',
    'pending' => 'doctorPending',
    default => 'doctorHistory',
};
?>
<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Consultations</div>
            <h2><?= mezen_rendez_vous_e($heading) ?></h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_create')) ?>" class="btn pri sm">
            <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
            <span>Nouvelle ordonnance</span>
        </a>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="mezen_rendez_vous">
        <input type="hidden" name="controller" value="rendezvous">
        <input type="hidden" name="action" value="<?= mezen_rendez_vous_e($rdvControllerAction) ?>">
        <div class="field">
            <label for="d-q">Recherche</label>
            <input type="text" id="d-q" name="q" class="input" value="<?= mezen_rendez_vous_e($filters['search']) ?>" placeholder="Patient ou motif...">
        </div>
        <?php if ($mode === 'history'): ?>
            <div class="field">
                <label for="d-statut">Statut</label>
                <select id="d-statut" name="statut" class="input">
                    <option value="">Tous</option>
                    <?php foreach (['en_attente', 'confirme', 'termine', 'annule', 'refuse'] as $st): ?>
                        <option value="<?= mezen_rendez_vous_e($st) ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($st)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="d-date">Date</label>
                <input type="date" id="d-date" name="date" class="input" value="<?= mezen_rendez_vous_e($filters['date']) ?>">
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="d-pat">Patient</label>
            <select id="d-pat" name="patient_id" class="input">
                <option value="0">Tous</option>
                <?php foreach ($patients as $pat): ?>
                    <option value="<?= (int) $pat['id'] ?>" <?= (int) $filters['patient_id'] === (int) $pat['id'] ? 'selected' : '' ?>>
                        <?= mezen_rendez_vous_e($pat['prenom'] . ' ' . $pat['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn pri">Filtrer</button>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url($currentAction)) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($appointments): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; heure</th>
                        <th>Patient</th>
                        <th>Mode</th>
                        <th>Motif</th>
                        <th>Fiche</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <tr>
                            <td><strong><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></strong></td>
                            <td>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_patient_show', ['id' => (int) $rdv['patient_id']])) ?>" style="font-weight:600; color:var(--p);">
                                    <?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                                </a>
                            </td>
                            <td>
                                <?php $mode = (string) ($rdv['mode_consultation'] ?? 'presentiel'); ?>
                                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_modeChipClass($mode)) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_modeLabel($mode)) ?></span>
                            </td>
                            <td><?= mezen_rendez_vous_e($rdv['motif']) ?></td>
                            <td>
                                <?php if (!empty($rdv['fiche_id'])): ?>
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="chip fait">Disponible</a>
                                <?php else: ?>
                                    <span class="muted" style="font-size:.82rem;">Aucune</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="ib" title="Détails" aria-label="Détails">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                    </a>
                                    <?php if ($rdv['statut'] === 'en_attente'): ?>
                                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form">
                                            <?= mezen_rendez_vous_csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                                            <input type="hidden" name="statut" value="confirme">
                                            <input type="hidden" name="redirect_to" value="<?= mezen_rendez_vous_e($currentAction) ?>">
                                            <button type="submit" class="ib ok" title="Accepter" aria-label="Accepter">
                                                <svg class="ic" aria-hidden="true"><use href="#ic-check"></use></svg>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form" data-confirm="Refuser ce rendez-vous ?">
                                            <?= mezen_rendez_vous_csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                                            <input type="hidden" name="statut" value="refuse">
                                            <input type="hidden" name="motif_refus" value="Créneau indisponible">
                                            <input type="hidden" name="redirect_to" value="<?= mezen_rendez_vous_e($currentAction) ?>">
                                            <button type="submit" class="ib bad" title="Refuser" aria-label="Refuser">
                                                <svg class="ic" aria-hidden="true"><use href="#ic-x"></use></svg>
                                            </button>
                                        </form>
                                    <?php elseif ($rdv['statut'] === 'confirme'): ?>
                                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form">
                                            <?= mezen_rendez_vous_csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                                            <input type="hidden" name="statut" value="termine">
                                            <input type="hidden" name="redirect_to" value="<?= mezen_rendez_vous_e($currentAction) ?>">
                                            <button type="submit" class="ib ok" title="Marquer terminé" aria-label="Marquer terminé">
                                                <svg class="ic" aria-hidden="true"><use href="#ic-check"></use></svg>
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
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url($currentAction, array_filter([
                            'statut' => $mode === 'history' ? $filters['statut'] : null,
                            'date' => $mode === 'history' ? $filters['date'] : null,
                            'patient_id' => $filters['patient_id'] ?: null,
                            'q' => $filters['search'],
                            'p' => $i,
                        ]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>Aucun rendez-vous trouvé.</p>
        </div>
    <?php endif; ?>
</div>
