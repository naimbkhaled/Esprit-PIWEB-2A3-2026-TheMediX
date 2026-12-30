<div class="card print-sheet">
    <div class="card-h">
        <div>
            <div class="eyebrow">Fiche de préparation patient</div>
            <h2><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?> — <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></h2>
        </div>
        <div class="actions-row no-print">
            <button type="button" class="btn pri" onclick="window.print()">
                <svg class="ic" aria-hidden="true"><use href="#ic-printer"></use></svg>
                <span>Imprimer</span>
            </button>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn">Retour</a>
        </div>
    </div>

    <dl class="detail-list" style="margin-bottom:1.25rem; padding-bottom:1rem; border-bottom:1px solid var(--bd);">
        <div class="detail-item">
            <dt>Patient</dt>
            <dd><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></dd>
        </div>
        <div class="detail-item">
            <dt>Groupe sanguin</dt>
            <dd><?= mezen_rendez_vous_e($rdv['patient_groupe'] ?: 'Non renseigné') ?></dd>
        </div>
        <div class="detail-item">
            <dt>Motif du rendez-vous</dt>
            <dd><?= mezen_rendez_vous_e($rdv['motif']) ?></dd>
        </div>
        <div class="detail-item">
            <dt>Statut</dt>
            <dd><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span></dd>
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
        <div class="empty-state">
            <p>Aucune fiche de préparation disponible pour ce rendez-vous.</p>
        </div>
    <?php endif; ?>
</div>
