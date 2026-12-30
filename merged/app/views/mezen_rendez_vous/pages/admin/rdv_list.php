<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Supervision</div>
            <h2>Tous les rendez-vous</h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_by_status')) ?>" class="btn sm">Vue par statut</a>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="mezen_rendez_vous">
        <input type="hidden" name="controller" value="rendezvous">
        <input type="hidden" name="action" value="adminList">
        <div class="field">
            <label for="a-q">Recherche</label>
            <input type="text" id="a-q" name="q" class="input" value="<?= mezen_rendez_vous_e($filters['search']) ?>" placeholder="Patient, médecin, motif...">
        </div>
        <div class="field">
            <label for="a-st">Statut</label>
            <select id="a-st" name="statut" class="input">
                <option value="">Tous</option>
                <?php foreach (['en_attente', 'confirme', 'termine', 'annule', 'refuse'] as $st): ?>
                    <option value="<?= mezen_rendez_vous_e($st) ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="a-med">Médecin</label>
            <select id="a-med" name="medecin_id" class="input">
                <option value="0">Tous</option>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?= (int) $doc['id'] ?>" <?= (int) $filters['medecin_id'] === (int) $doc['id'] ? 'selected' : '' ?>>
                        Dr <?= mezen_rendez_vous_e($doc['prenom'] . ' ' . $doc['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="a-date">Date</label>
            <input type="date" id="a-date" name="date" class="input" value="<?= mezen_rendez_vous_e($filters['date']) ?>">
        </div>
        <button type="submit" class="btn pri">Filtrer</button>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv')) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($appointments): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; heure</th>
                        <th>Patient</th>
                        <th>Médecin</th>
                        <th>Mode</th>
                        <th>Motif</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <tr>
                            <td><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></td>
                            <td><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></td>
                            <td>
                                Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?>
                                <div class="muted" style="font-size:.8rem;"><?= mezen_rendez_vous_e($rdv['medecin_specialite'] ?? '') ?></div>
                            </td>
                            <td>
                                <?php $mode = (string) ($rdv['mode_consultation'] ?? 'presentiel'); ?>
                                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_modeChipClass($mode)) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_modeLabel($mode)) ?></span>
                            </td>
                            <td><?= mezen_rendez_vous_e($rdv['motif']) ?></td>
                            <td><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="ib" title="Détails" aria-label="Détails">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                    </a>
                                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_delete')) ?>" class="inline-form" data-confirm="Supprimer définitivement ce rendez-vous ?">
                                        <?= mezen_rendez_vous_csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                                        <button type="submit" class="ib bad" title="Supprimer" aria-label="Supprimer">
                                            <svg class="ic" aria-hidden="true"><use href="#ic-trash"></use></svg>
                                        </button>
                                    </form>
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
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv', array_filter([
                            'statut' => $filters['statut'],
                            'medecin_id' => $filters['medecin_id'] ?: null,
                            'date' => $filters['date'],
                            'q' => $filters['search'],
                            'p' => $i,
                        ]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state"><p>Aucun rendez-vous trouvé.</p></div>
    <?php endif; ?>
</div>
