<div class="card print-sheet">
    <div class="card-h">
        <div>
            <div class="eyebrow">Administration — Fiche de préparation</div>
            <h2>Rendez-vous du <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></h2>
        </div>
        <div class="actions-row no-print">
            <button type="button" class="btn pri" onclick="window.print()">
                <svg class="ic" aria-hidden="true"><use href="#ic-printer"></use></svg>
                <span>Imprimer</span>
            </button>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn">Retour</a>
        </div>
    </div>

    <dl class="detail-list" style="margin-bottom:1.25rem; padding-bottom:1rem; border-bottom:1px solid var(--bd);">
        <div class="detail-item">
            <dt>Patient</dt>
            <dd><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></dd>
        </div>
        <div class="detail-item">
            <dt>Médecin</dt>
            <dd>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></dd>
        </div>
    </dl>

    <?php if ($fiche): ?>
        <dl class="detail-list">
            <div class="detail-item" style="grid-column: 1 / -1;">
                <dt>Symptômes</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['symptomes'])) ?></dd>
            </div>
            <div class="detail-item">
                <dt>Antécédents</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['antecedents'] ?: 'Aucun')) ?></dd>
            </div>
            <div class="detail-item">
                <dt>Médicaments en cours</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['medicaments_en_cours'] ?: 'Aucun')) ?></dd>
            </div>
            <div class="detail-item">
                <dt>Allergies</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['allergies'] ?: 'Aucune')) ?></dd>
            </div>
            <div class="detail-item">
                <dt>Questions au médecin</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['questions_au_medecin'] ?: 'Aucune')) ?></dd>
            </div>
            <div class="detail-item" style="grid-column: 1 / -1;">
                <dt>Remarques</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['remarques'] ?: 'Aucune')) ?></dd>
            </div>
        </dl>
    <?php else: ?>
        <div class="empty-state"><p>Aucune fiche disponible.</p></div>
    <?php endif; ?>
</div>
