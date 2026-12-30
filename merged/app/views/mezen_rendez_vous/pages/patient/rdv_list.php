<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Rendez-vous</div>
            <h2>Mes rendez-vous</h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_create')) ?>" class="btn pri">
            <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
            <span>Prendre un rendez-vous</span>
        </a>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="mezen_rendez_vous">
        <input type="hidden" name="controller" value="rendezvous">
        <input type="hidden" name="action" value="patientList">
        <div class="field">
            <label for="f-q">Recherche</label>
            <input type="text" id="f-q" name="q" class="input" value="<?= mezen_rendez_vous_e($filters['search']) ?>" placeholder="Médecin, spécialité, motif...">
        </div>
        <div class="field">
            <label for="f-statut">Statut</label>
            <select id="f-statut" name="statut" class="input">
                <option value="">Tous</option>
                <?php foreach (['en_attente', 'confirme', 'termine', 'annule', 'refuse'] as $st): ?>
                    <option value="<?= mezen_rendez_vous_e($st) ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="f-periode">Période</label>
            <select id="f-periode" name="periode" class="input">
                <option value="">Toutes</option>
                <option value="avenir" <?= $filters['periode'] === 'avenir' ? 'selected' : '' ?>>À venir</option>
                <option value="aujourdhui" <?= $filters['periode'] === 'aujourdhui' ? 'selected' : '' ?>>Aujourd'hui</option>
                <option value="semaine" <?= $filters['periode'] === 'semaine' ? 'selected' : '' ?>>7 prochains jours</option>
                <option value="passe" <?= $filters['periode'] === 'passe' ? 'selected' : '' ?>>Passés</option>
            </select>
        </div>
        <div class="field">
            <label for="f-med">Médecin</label>
            <select id="f-med" name="medecin_id" class="input">
                <option value="0">Tous</option>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?= (int) $doc['id'] ?>" <?= (int) $filters['medecin_id'] === (int) $doc['id'] ? 'selected' : '' ?>>
                        Dr <?= mezen_rendez_vous_e($doc['prenom'] . ' ' . $doc['nom']) ?> (<?= mezen_rendez_vous_e($doc['specialite']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn pri">Filtrer</button>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv')) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($appointments): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; heure</th>
                        <th>Médecin</th>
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
                                <strong>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></strong>
                                <div class="muted" style="font-size:.82rem;"><?= mezen_rendez_vous_e($rdv['medecin_specialite'] ?? '') ?></div>
                            </td>
                            <td>
                                <?php $mode = (string) ($rdv['mode_consultation'] ?? 'presentiel'); ?>
                                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_modeChipClass($mode)) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_modeLabel($mode)) ?></span>
                            </td>
                            <td><?= mezen_rendez_vous_e($rdv['motif']) ?></td>
                            <td>
                                <?php if (!empty($rdv['fiche_id'])): ?>
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="chip fait">Complétée</a>
                                <?php else: ?>
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="chip warn">À remplir</a>
                                <?php endif; ?>
                            </td>
                            <td><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="ib" title="Détails" aria-label="Détails">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                    </a>
                                    <?php if (in_array($rdv['statut'], ['en_attente', 'confirme'], true)): ?>
                                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_edit', ['id' => (int) $rdv['id']])) ?>" class="ib warn" title="Modifier" aria-label="Modifier">
                                            <svg class="ic" aria-hidden="true"><use href="#ic-edit"></use></svg>
                                        </a>
                                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_cancel')) ?>" class="inline-form" data-confirm="Annuler ce rendez-vous ?">
                                            <?= mezen_rendez_vous_csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                                            <button type="submit" class="ib bad" title="Annuler" aria-label="Annuler">
                                                <svg class="ic" aria-hidden="true"><use href="#ic-x"></use></svg>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (in_array($rdv['statut'], ['annule', 'refuse'], true)): ?>
                                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_delete')) ?>" class="inline-form" data-confirm="Supprimer définitivement ce rendez-vous ?">
                                            <?= mezen_rendez_vous_csrfField() ?>
                                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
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
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv', array_filter([
                            'statut' => $filters['statut'],
                            'periode' => $filters['periode'],
                            'medecin_id' => $filters['medecin_id'] ?: null,
                            'q' => $filters['search'],
                            'p' => $i,
                        ]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>Aucun rendez-vous ne correspond à votre recherche.</p>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_create')) ?>" class="btn pri">Prendre un rendez-vous</a>
        </div>
    <?php endif; ?>
</div>
