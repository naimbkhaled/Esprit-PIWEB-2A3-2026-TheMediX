<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Patientèle</div>
            <h2>Mes patients</h2>
        </div>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="mezen_rendez_vous">
        <input type="hidden" name="controller" value="user">
        <input type="hidden" name="action" value="doctorPatients">
        <div class="field">
            <label for="dp-q">Recherche</label>
            <input type="text" id="dp-q" name="q" class="input" value="<?= mezen_rendez_vous_e($search) ?>" placeholder="Nom, prénom ou e-mail...">
        </div>
        <button type="submit" class="btn pri">Rechercher</button>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_patients')) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($patients): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Groupe sanguin</th>
                        <th>Allergies</th>
                        <th>Consultations</th>
                        <th>Dernier rendez-vous</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $pat): ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:.65rem;">
                                    <span class="av"><?= mezen_rendez_vous_e(mezen_rendez_vous_initials($pat['prenom'], $pat['nom'])) ?></span>
                                    <div>
                                        <strong><?= mezen_rendez_vous_e($pat['prenom'] . ' ' . $pat['nom']) ?></strong>
                                        <div class="muted" style="font-size:.8rem;"><?= mezen_rendez_vous_e($pat['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= mezen_rendez_vous_e($pat['groupe_sanguin'] ?: '—') ?></td>
                            <td><?= mezen_rendez_vous_e($pat['allergies'] ?: 'Aucune') ?></td>
                            <td><span class="chip prog"><?= (int) $pat['total_rdv'] ?></span></td>
                            <td><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($pat['dernier_rdv'], true)) ?></td>
                            <td>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_patient_show', ['id' => (int) $pat['id']])) ?>" class="btn sm pri">Dossier</a>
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
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_patients', array_filter(['q' => $search, 'p' => $i]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state"><p>Aucun patient suivi pour le moment.</p></div>
    <?php endif; ?>
</div>
