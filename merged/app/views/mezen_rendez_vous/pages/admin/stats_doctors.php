<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Statistiques</div>
            <h2>Activité par médecin</h2>
        </div>
    </div>

    <?php if ($doctorsStats): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Médecin</th>
                        <th>Spécialité</th>
                        <th>Total RDV</th>
                        <th>Terminés</th>
                        <th>Confirmés</th>
                        <th>En attente</th>
                        <th>Ordonnances</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctorsStats as $doc): ?>
                        <tr>
                            <td><strong>Dr <?= mezen_rendez_vous_e($doc['prenom'] . ' ' . $doc['nom']) ?></strong></td>
                            <td><?= mezen_rendez_vous_e($doc['specialite']) ?></td>
                            <td><strong><?= (int) $doc['total_rdv'] ?></strong></td>
                            <td><span class="chip fait"><?= (int) $doc['termines'] ?></span></td>
                            <td><span class="chip prog"><?= (int) $doc['confirmes'] ?></span></td>
                            <td><span class="chip warn"><?= (int) $doc['en_attente'] ?></span></td>
                            <td><?= (int) $doc['total_ordonnances'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><p>Aucun médecin enregistré.</p></div>
    <?php endif; ?>
</div>
