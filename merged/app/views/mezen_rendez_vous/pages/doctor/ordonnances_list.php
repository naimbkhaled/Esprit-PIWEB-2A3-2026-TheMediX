<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Prescriptions</div>
            <h2>Toutes mes ordonnances</h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_create')) ?>" class="btn pri">
            <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
            <span>Nouvelle ordonnance</span>
        </a>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="mezen_rendez_vous">
        <input type="hidden" name="controller" value="ordonnance">
        <input type="hidden" name="action" value="doctorList">
        <div class="field">
            <label for="do-q">Recherche (patient ou diagnostic)</label>
            <input type="text" id="do-q" name="q" class="input" value="<?= mezen_rendez_vous_e($filters['search']) ?>" placeholder="Nom du patient, diagnostic...">
        </div>
        <div class="field">
            <label for="do-date">Date d'émission</label>
            <input type="date" id="do-date" name="date" class="input" value="<?= mezen_rendez_vous_e($filters['date']) ?>">
        </div>
        <button type="submit" class="btn pri">Filtrer</button>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnances')) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($ordonnances): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Diagnostic</th>
                        <th>Lignes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordonnances as $ord): ?>
                        <tr>
                            <td><strong><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($ord['date_emission'])) ?></strong></td>
                            <td><?= mezen_rendez_vous_e($ord['patient_prenom'] . ' ' . $ord['patient_nom']) ?></td>
                            <td><?= mezen_rendez_vous_e($ord['diagnostic']) ?></td>
                            <td><span class="chip prog"><?= (int) $ord['nb_lignes'] ?> médicament(s)</span></td>
                            <td>
                                <div class="actions-row">
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="ib" title="Voir / Imprimer" aria-label="Voir">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                    </a>
                                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_edit', ['id' => (int) $ord['id']])) ?>" class="ib warn" title="Modifier" aria-label="Modifier">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-edit"></use></svg>
                                    </a>
                                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_delete')) ?>" class="inline-form" data-confirm="Supprimer cette ordonnance et toutes ses lignes ?">
                                        <?= mezen_rendez_vous_csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $ord['id'] ?>">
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
                <span>Page <?= (int) $pg['current_page'] ?> sur <?= (int) $pg['total_pages'] ?></span>
                <div class="pagination-links">
                    <?php for ($i = 1; $i <= $pg['total_pages']; $i++): ?>
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnances', array_filter(['q' => $filters['search'], 'date' => $filters['date'], 'p' => $i]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>Aucune ordonnance trouvée.</p>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_create')) ?>" class="btn pri">Rédiger une ordonnance</a>
        </div>
    <?php endif; ?>
</div>
