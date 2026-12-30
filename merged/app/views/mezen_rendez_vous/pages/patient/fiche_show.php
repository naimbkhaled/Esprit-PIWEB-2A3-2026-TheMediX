<div class="card print-sheet">
    <div class="card-h">
        <div>
            <div class="eyebrow">Fiche de préparation</div>
            <h2>Rendez-vous du <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></h2>
        </div>
        <div class="actions-row no-print">
            <button type="button" class="btn pri" onclick="window.print()">
                <svg class="ic" aria-hidden="true"><use href="#ic-printer"></use></svg>
                <span>Imprimer</span>
            </button>
            <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn">Modifier</a>
                <?php if ($fiche): ?>
                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_delete')) ?>" class="inline-form" data-confirm="Supprimer cette fiche de préparation ?">
                        <?= mezen_rendez_vous_csrfField() ?>
                        <input type="hidden" name="rendez_vous_id" value="<?= (int) $rdv['id'] ?>">
                        <button type="submit" class="btn bad">Supprimer</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn">Retour</a>
        </div>
    </div>

    <dl class="detail-list" style="margin-bottom:1.25rem; padding-bottom:1rem; border-bottom:1px solid var(--bd);">
        <div class="detail-item">
            <dt>Patient</dt>
            <dd><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></dd>
        </div>
        <div class="detail-item">
            <dt>Médecin</dt>
            <dd>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?> (<?= mezen_rendez_vous_e($rdv['medecin_specialite'] ?? '') ?>)</dd>
        </div>
        <div class="detail-item">
            <dt>Motif de consultation</dt>
            <dd><?= mezen_rendez_vous_e($rdv['motif']) ?></dd>
        </div>
        <div class="detail-item">
            <dt>Statut du rendez-vous</dt>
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
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['antecedents'] ?: 'Aucun renseigné')) ?></dd>
            </div>
            <div class="detail-item">
                <dt>Médicaments en cours</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['medicaments_en_cours'] ?: 'Aucun renseigné')) ?></dd>
            </div>
            <div class="detail-item">
                <dt>Allergies</dt>
                <dd><?= nl2br(mezen_rendez_vous_e($fiche['allergies'] ?: 'Aucune renseignée')) ?></dd>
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
            <p>Aucune fiche de préparation n'a encore été remplie pour ce rendez-vous.</p>
            <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">Remplir la fiche</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
