<div class="card print-sheet">
    <div class="card-h">
        <div>
            <div class="eyebrow">MezenOrdonnanceRepository #<?= (int) $ord['id'] ?></div>
            <h2>Émise le <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($ord['date_emission'])) ?></h2>
        </div>
        <div class="actions-row no-print">
            <button type="button" class="btn pri" onclick="window.print()">
                <svg class="ic" aria-hidden="true"><use href="#ic-printer"></use></svg>
                <span>Imprimer</span>
            </button>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_edit', ['id' => (int) $ord['id']])) ?>" class="btn">Modifier</a>
            <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_delete')) ?>" class="inline-form" data-confirm="Supprimer définitivement cette ordonnance ?">
                <?= mezen_rendez_vous_csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $ord['id'] ?>">
                <button type="submit" class="btn bad">Supprimer</button>
            </form>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnances')) ?>" class="btn">Retour</a>
        </div>
    </div>

    <dl class="detail-list" style="margin-bottom:1.25rem; padding-bottom:1rem; border-bottom:1px solid var(--bd);">
        <div class="detail-item">
            <dt>Prescripteur</dt>
            <dd>
                <strong>Dr <?= mezen_rendez_vous_e($ord['medecin_prenom'] . ' ' . $ord['medecin_nom']) ?></strong><br>
                <span class="muted"><?= mezen_rendez_vous_e($ord['medecin_specialite'] ?? '') ?> &bull; N° Ordre : <?= mezen_rendez_vous_e($ord['medecin_ordre'] ?? '—') ?></span><br>
                <span class="muted"><?= mezen_rendez_vous_e($ord['medecin_cabinet'] ?? '') ?></span>
            </dd>
        </div>
        <div class="detail-item">
            <dt>Patient</dt>
            <dd>
                <strong><?= mezen_rendez_vous_e($ord['patient_prenom'] . ' ' . $ord['patient_nom']) ?></strong><br>
                <span class="muted">Allergies : <?= mezen_rendez_vous_e($ord['patient_allergies'] ?: 'Aucune connue') ?></span>
            </dd>
        </div>
        <div class="detail-item" style="grid-column: 1 / -1;">
            <dt>Diagnostic</dt>
            <dd><?= mezen_rendez_vous_e($ord['diagnostic']) ?></dd>
        </div>
    </dl>

    <h3 style="margin:0 0 .85rem;">Médicaments prescrits</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Médicament</th>
                    <th>Dosage</th>
                    <th>Forme</th>
                    <th>Fréquence</th>
                    <th>Durée</th>
                    <th>Quantité</th>
                    <th>Instructions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $l): ?>
                    <tr>
                        <td><strong><?= mezen_rendez_vous_e($l['medicament']) ?></strong></td>
                        <td><?= mezen_rendez_vous_e($l['dosage']) ?></td>
                        <td><?= mezen_rendez_vous_e($l['forme']) ?></td>
                        <td><?= mezen_rendez_vous_e($l['frequence']) ?></td>
                        <td><?= mezen_rendez_vous_e($l['duree']) ?></td>
                        <td><?= mezen_rendez_vous_e($l['quantite']) ?></td>
                        <td><?= mezen_rendez_vous_e($l['instructions'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($ord['remarques'])): ?>
        <div style="margin-top:1.25rem; padding:1rem; border-radius:14px; background:var(--surf); border:1px solid var(--bd);">
            <div class="eyebrow" style="margin-bottom:.35rem;">Remarques</div>
            <p style="margin:0;"><?= nl2br(mezen_rendez_vous_e($ord['remarques'])) ?></p>
        </div>
    <?php endif; ?>
</div>
