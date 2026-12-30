<div class="grid">
    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Consultation #<?= (int) $rdv['id'] ?></div>
                    <h2><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></h2>
                </div>
                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>Date et heure</dt>
                    <dd><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Téléphone patient</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['patient_telephone'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Groupe sanguin</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['patient_groupe'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Allergies connues</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['patient_allergies'] ?: 'Aucune connue') ?></dd>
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
                        <dt>E-mail patient (visio)</dt>
                        <dd><?= mezen_rendez_vous_e($rdv['email_meet'] ?: '—') ?></dd>
                    </div>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <dt>Visioconférence</dt>
                        <dd>
                            <div class="actions-row" style="margin-top:.25rem;">
                                <?php if (!empty($rdv['lien_meet'])): ?>
                                    <a href="<?= mezen_rendez_vous_e($rdv['lien_meet']) ?>" target="_blank" rel="noopener noreferrer" class="btn pri sm">
                                        Ouvrir la réunion
                                    </a>
                                <?php endif; ?>
                                <?php if ($inviteUrl !== ''): ?>
                                    <a href="<?= mezen_rendez_vous_e($inviteUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn sm">
                                        <?= $mode === 'teams_outlook' ? 'Créer / Inviter via Outlook Teams' : 'Créer / Inviter via Google Meet' ?>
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
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_history')) ?>" class="btn">Retour</a>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_patient_show', ['id' => (int) $rdv['patient_id']])) ?>" class="btn">Dossier patient</a>
                <?php if (in_array($rdv['statut'], ['confirme', 'termine'], true)): ?>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_create', ['patient_id' => (int) $rdv['patient_id'], 'rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">
                        <svg class="ic" aria-hidden="true"><use href="#ic-pill"></use></svg>
                        <span>Créer une ordonnance</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)): ?>
            <div class="card" style="margin-top:1.25rem;">
                <div class="card-h">
                    <div>
                        <div class="eyebrow">Décision</div>
                        <h3>Gérer ce rendez-vous</h3>
                    </div>
                </div>

                <div class="actions-row" style="margin-bottom:1.1rem;">
                    <?php if ($rdv['statut'] === 'en_attente'): ?>
                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form">
                            <?= mezen_rendez_vous_csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                            <input type="hidden" name="statut" value="confirme">
                            <button type="submit" class="btn ok">Accepter le rendez-vous</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($rdv['statut'] === 'confirme'): ?>
                        <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form">
                            <?= mezen_rendez_vous_csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                            <input type="hidden" name="statut" value="termine">
                            <button type="submit" class="btn pri">Marquer comme terminé</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form" data-confirm="Annuler ce rendez-vous ?">
                        <?= mezen_rendez_vous_csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                        <input type="hidden" name="statut" value="annule">
                        <button type="submit" class="btn bad">Annuler</button>
                    </form>
                </div>

                <?php if ($rdv['statut'] === 'en_attente'): ?>
                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" data-validate novalidate style="padding-top:1rem; border-top:1px solid var(--bd); margin-bottom:1rem;">
                        <?= mezen_rendez_vous_csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                        <input type="hidden" name="statut" value="refuse">
                        <div class="form-grid">
                            <div class="field full">
                                <label for="refus-motif">Refuser avec un motif</label>
                                <input type="text" id="refus-motif" name="motif_refus" class="input" data-required="1" placeholder="Indiquez la raison du refus au patient...">
                            </div>
                            <div class="field full">
                                <button type="submit" class="btn bad">Refuser la demande</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>

                <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_reschedule')) ?>" data-validate novalidate style="padding-top:1rem; border-top:1px solid var(--bd);">
                    <?= mezen_rendez_vous_csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="doc-date">Replanifier : Date</label>
                            <input type="date" id="doc-date" name="date" class="input" data-min-date="<?= date('Y-m-d') ?>" value="<?= mezen_rendez_vous_e(date('Y-m-d', strtotime($rdv['date_heure']))) ?>" data-required="1">
                        </div>
                        <div class="field">
                            <label for="doc-heure">Nouveau créneau</label>
                            <select id="doc-heure" name="heure" class="input" data-required="1">
                                <?php $curTime = date('H:i', strtotime($rdv['date_heure'])); ?>
                                <?php foreach ($slots as $slot): ?>
                                    <option value="<?= mezen_rendez_vous_e($slot) ?>" <?= $curTime === $slot ? 'selected' : '' ?>><?= mezen_rendez_vous_e($slot) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field full">
                            <button type="submit" class="btn">Replanifier l'horaire</button>
                        </div>
                    </div>
                </form>

                <?php if (($rdv['mode_consultation'] ?? 'presentiel') !== 'presentiel'): ?>
                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_meet')) ?>" data-validate novalidate style="padding-top:1rem; margin-top:1rem; border-top:1px solid var(--bd);">
                        <?= mezen_rendez_vous_csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                        <div class="form-grid">
                            <div class="field full">
                                <label for="doc-lien-meet">Lien de réunion (<?= ($rdv['mode_consultation'] ?? '') === 'teams_outlook' ? 'Microsoft Teams' : 'Google Meet' ?>)</label>
                                <input type="text" id="doc-lien-meet" name="lien_meet" class="input" data-vtype="url"
                                       value="<?= mezen_rendez_vous_e($rdv['lien_meet'] ?? '') ?>"
                                       placeholder="<?= ($rdv['mode_consultation'] ?? '') === 'teams_outlook' ? 'https://teams.microsoft.com/l/meetup-join/...' : 'https://meet.google.com/xxx-yyyy-zzz' ?>">
                            </div>
                            <div class="field full">
                                <button type="submit" class="btn pri">Enregistrer le lien de visioconférence</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-5">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Préparation patient</div>
                    <h3>Fiche de rendez-vous</h3>
                </div>
                <?php if ($fiche): ?>
                    <span class="chip fait">Complétée</span>
                <?php else: ?>
                    <span class="chip warn">Non remplie</span>
                <?php endif; ?>
            </div>
            <?php if ($fiche): ?>
                <dl class="detail-list" style="grid-template-columns:1fr;">
                    <div class="detail-item">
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
                        <dt>Questions au médecin</dt>
                        <dd><?= nl2br(mezen_rendez_vous_e($fiche['questions_au_medecin'] ?: 'Aucune')) ?></dd>
                    </div>
                </dl>
                <div style="margin-top:1rem;">
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri sm">Ouvrir la fiche complète</a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Le patient n'a pas encore rempli de fiche de préparation pour cette consultation.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
