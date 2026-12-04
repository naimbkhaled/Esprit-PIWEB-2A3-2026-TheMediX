<div class="grid">
    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Rendez-vous #<?= (int) $rdv['id'] ?></div>
                    <h2>Détails de la consultation</h2>
                </div>
                <span class="chip <?= e(statutChipClass($rdv['statut'])) ?>"><?= e(statutLabel($rdv['statut'])) ?></span>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>Date et heure</dt>
                    <dd><?= e(formatDateFr($rdv['date_heure'], true)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Médecin</dt>
                    <dd>Dr <?= e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Spécialité</dt>
                    <dd><?= e($rdv['medecin_specialite'] ?? '—') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Cabinet</dt>
                    <dd><?= e($rdv['medecin_cabinet'] ?? '—') ?></dd>
                </div>
                <div class="detail-item" style="grid-column: 1 / -1;">
                    <dt>Motif</dt>
                    <dd><?= e($rdv['motif']) ?></dd>
                </div>
                <?php if ($rdv['statut'] === 'refuse' && !empty($rdv['motif_refus'])): ?>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <dt>Motif du refus</dt>
                        <dd style="color:var(--bad);"><?= e($rdv['motif_refus']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <div class="actions-row" style="margin-top:1.35rem;">
                <a href="<?= e(url('patient_rdv')) ?>" class="btn">Retour à la liste</a>
                <?php if (in_array($rdv['statut'], ['en_attente', 'confirme'], true)): ?>
                    <a href="<?= e(url('patient_rdv_edit', ['id' => (int) $rdv['id']])) ?>" class="btn pri">Modifier / Replanifier</a>
                    <form method="post" action="<?= e(url('patient_rdv_cancel')) ?>" class="inline-form" data-confirm="Confirmer l'annulation de ce rendez-vous ?">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                        <button type="submit" class="btn bad">Annuler le rendez-vous</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-5">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Préparation</div>
                    <h3>Fiche de rendez-vous</h3>
                </div>
                <?php if ($fiche): ?>
                    <span class="chip fait">Complétée</span>
                <?php else: ?>
                    <span class="chip warn">Non remplie</span>
                <?php endif; ?>
            </div>

            <?php if ($fiche): ?>
                <p class="muted" style="font-size:.9rem;">
                    Dernière mise à jour : <?= e(formatDateFr($fiche['updated_at'], true)) ?>
                </p>
                <p><strong>Symptômes :</strong> <?= e($fiche['symptomes']) ?></p>
                <div class="actions-row">
                    <a href="<?= e(url('patient_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn">Consulter / Imprimer</a>
                    <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                        <a href="<?= e(url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">Modifier</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="muted">Préparez votre visite en indiquant vos symptômes, antécédents et questions pour le médecin.</p>
                <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                    <a href="<?= e(url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">Remplir ma fiche</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
