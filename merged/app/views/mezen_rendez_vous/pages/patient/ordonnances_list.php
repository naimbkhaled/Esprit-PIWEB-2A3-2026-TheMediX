<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Traitements</div>
            <h2>Mes ordonnances</h2>
        </div>
    </div>

    <form method="get" action="index.php" class="filter-bar">
        <input type="hidden" name="page" value="mezen_rendez_vous">
        <input type="hidden" name="controller" value="ordonnance">
        <input type="hidden" name="action" value="patientList">
        <div class="field">
            <label for="po-q">Recherche</label>
            <input type="text" id="po-q" name="q" class="input" value="<?= mezen_rendez_vous_e($search) ?>" placeholder="Médecin ou diagnostic...">
        </div>
        <button type="submit" class="btn pri">Rechercher</button>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_ordonnances')) ?>" class="btn">Réinitialiser</a>
    </form>

    <?php if ($ordonnances): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date d'émission</th>
                        <th>Médecin</th>
                        <th>Diagnostic</th>
                        <th>Médicaments</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordonnances as $ord): ?>
                        <tr>
                            <td><strong><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($ord['date_emission'])) ?></strong></td>
                            <td>
                                Dr <?= mezen_rendez_vous_e($ord['medecin_prenom'] . ' ' . $ord['medecin_nom']) ?>
                                <div class="muted" style="font-size:.82rem;"><?= mezen_rendez_vous_e($ord['medecin_specialite'] ?? '') ?></div>
                            </td>
                            <td><?= mezen_rendez_vous_e($ord['diagnostic']) ?></td>
                            <td><span class="chip prog"><?= (int) $ord['nb_lignes'] ?> ligne(s)</span></td>
                            <td>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="btn sm pri">Consulter / Imprimer</a>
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
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_ordonnances', array_filter(['q' => $search, 'p' => $i]))) ?>" class="page-link <?= $i === $pg['current_page'] ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>Aucune ordonnance trouvée.</p>
        </div>
    <?php endif; ?>
</div>
