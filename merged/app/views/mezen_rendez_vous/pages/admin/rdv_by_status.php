<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Supervision par statut</div>
            <h2>Rendez-vous : <?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($activeStatut)) ?></h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv')) ?>" class="btn sm">Tous les rendez-vous</a>
    </div>

    <div class="actions-row" style="margin-bottom:1.25rem;">
        <?php foreach (['en_attente', 'confirme', 'termine', 'annule', 'refuse'] as $st): ?>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_by_status', ['statut' => $st])) ?>" class="btn sm <?= $activeStatut === $st ? 'pri' : '' ?>">
                <span><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($st)) ?></span>
                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($st)) ?>" style="padding:.1rem .45rem;"><?= (int) ($statusCounts[$st] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($appointments): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date &amp; heure</th>
                        <th>Patient</th>
                        <th>Médecin</th>
                        <th>Motif</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <tr>
                            <td><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></td>
                            <td><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></td>
                            <td>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></td>
                            <td><?= mezen_rendez_vous_e($rdv['motif']) ?></td>
                            <td>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn sm">Détails</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pg['total_pages'] > 1): ?>
            <div class="pagination">
                <span>Page <?= (int) $pg['current_page'] ?> sur <?= (int) $pg['total_pages'] ?></span>
                <div class="pagination-links">
                    <?php for ($i = 1; $i <= $pg['total_pages']; $i++): ?>
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_by_status', ['statut' => $activeStatut, 'p' => $i])) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state"><p>Aucun rendez-vous avec ce statut.</p></div>
    <?php endif; ?>
</div>
