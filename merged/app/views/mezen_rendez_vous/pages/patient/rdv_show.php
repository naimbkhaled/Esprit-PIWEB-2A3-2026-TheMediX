<div class="grid">
    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Rendez-vous #<?= (int) $rdv['id'] ?></div>
                    <h2>Détails de la consultation</h2>
                </div>
                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>Date et heure</dt>
                    <dd><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Médecin</dt>
                    <dd>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Spécialité</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['medecin_specialite'] ?? '—') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Cabinet</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['medecin_cabinet'] ?? '—') ?></dd>
                </div>
                <?php
                    $mode = (string) ($rdv['mode_consultation'] ?? 'presentiel');
                    $inviteUrl = mezen_rendez_vous_calendarInviteUrl($rdv);
                ?>
                <div class="detail-item">
                    <dt>Mode de consultation</dt>
                    <dd><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_modeChipClass($mode)) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_modeLabel($mode)) ?></span></dd>
                </div>
                <?php if ($mode !== 'presentiel'): ?>
                    <div class="detail-item">
                        <dt>E-mail visioconférence</dt>
                        <dd><?= mezen_rendez_vous_e($rdv['email_meet'] ?: '—') ?></dd>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <dt>Accès visioconférence</dt>
                        <dd>
                            <div class="actions-row" style="margin-top:.25rem;">
                                <?php if (!empty($rdv['lien_meet'])): ?>
                                    <a href="<?= mezen_rendez_vous_e($rdv['lien_meet']) ?>" target="_blank" rel="noopener noreferrer" class="btn pri sm">
                                        Rejoindre la réunion (<?= $mode === 'teams_outlook' ? 'Microsoft Teams' : 'Google Meet' ?>)
                                    </a>
                                <?php endif; ?>
                                <?php if ($inviteUrl !== ''): ?>
                                    <a href="<?= mezen_rendez_vous_e($inviteUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn sm">
                                        <?= $mode === 'teams_outlook' ? 'Planifier via Outlook / Teams' : 'Planifier via Gmail / Google Meet' ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </dd>
                    </div>
                <?php endif; ?>
                <div class="detail-item" style="grid-column: 1 / -1;">
                    <dt>Motif</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['motif']) ?></dd>
                </div>
                <?php if ($rdv['statut'] === 'refuse' && !empty($rdv['motif_refus'])): ?>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <dt>Motif du refus</dt>
                        <dd style="color:var(--bad);"><?= mezen_rendez_vous_e($rdv['motif_refus']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <div class="actions-row" style="margin-top:1.35rem;">
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv')) ?>" class="btn">Retour à la liste</a>
                <?php if (in_array($rdv['statut'], ['en_attente', 'confirme'], true)): ?>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_edit', ['id' => (int) $rdv['id']])) ?>" class="btn pri">Modifier / Replanifier</a>
                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_cancel')) ?>" class="inline-form" data-confirm="Confirmer l'annulation de ce rendez-vous ?">
                        <?= mezen_rendez_vous_csrfField() ?>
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
                    Dernière mise à jour : <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($fiche['updated_at'], true)) ?>
                </p>
                <p><strong>Symptômes :</strong> <?= mezen_rendez_vous_e($fiche['symptomes']) ?></p>
                <div class="actions-row">
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn">Consulter / Imprimer</a>
                    <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">Modifier</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="muted">Préparez votre visite en indiquant vos symptômes, antécédents et questions pour le médecin.</p>
                <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">Remplir ma fiche</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
