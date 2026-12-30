<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Préparation</div>
            <h2>Fiches de préparation des rendez-vous</h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv')) ?>" class="btn sm">Mes rendez-vous</a>
    </div>

    <?php if ($items): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Rendez-vous</th>
                        <th>Médecin</th>
                        <th>Statut du RDV</th>
                        <th>État de la fiche</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <strong><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($item['date_heure'], true)) ?></strong>
                                <div class="muted" style="font-size:.82rem;"><?= mezen_rendez_vous_e($item['motif']) ?></div>
                            </td>
                            <td>
                                Dr <?= mezen_rendez_vous_e($item['medecin_prenom'] . ' ' . $item['medecin_nom']) ?>
                                <div class="muted" style="font-size:.82rem;"><?= mezen_rendez_vous_e($item['medecin_specialite'] ?? '') ?></div>
                            </td>
                            <td><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($item['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($item['statut'])) ?></span></td>
                            <td>
                                <?php if (!empty($item['fiche_id'])): ?>
                                    <span class="chip fait">Complétée</span>
                                <?php else: ?>
                                    <span class="chip warn">À remplir</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions-row">
                                    <?php if (!empty($item['fiche_id'])): ?>
                                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_show', ['rdv_id' => (int) $item['rendez_vous_id']])) ?>" class="btn sm">Voir / Imprimer</a>
                                    <?php endif; ?>
                                    <?php if (!in_array($item['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $item['rendez_vous_id']])) ?>" class="btn sm pri">
                                            <?= !empty($item['fiche_id']) ? 'Modifier' : 'Remplir' ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <p>Vous n'avez aucun rendez-vous pour le moment.</p>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_create')) ?>" class="btn pri">Prendre un rendez-vous</a>
        </div>
    <?php endif; ?>
</div>
