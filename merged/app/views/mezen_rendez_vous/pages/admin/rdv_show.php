<div class="grid">
    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Rendez-vous #<?= (int) $rdv['id'] ?></div>
                    <h2>Détails administratifs</h2>
                </div>
                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>Date et heure</dt>
                    <dd><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Patient</dt>
                    <dd><?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?> (<?= mezen_rendez_vous_e($rdv['patient_email']) ?>)</dd>
                </div>
                <div class="detail-item">
                    <dt>Médecin</dt>
                    <dd>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?> — <?= mezen_rendez_vous_e($rdv['medecin_specialite'] ?? '') ?></dd>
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
                                    <a href="<?= mezen_rendez_vous_e($rdv['lien_meet']) ?>" target="_blank" rel="noopener noreferrer" class="btn pri sm">Ouvrir la réunion</a>
                                <?php endif; ?>
                                <?php if ($inviteUrl !== ''): ?>
                                    <a href="<?= mezen_rendez_vous_e($inviteUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn sm">
                                        <?= $mode === 'teams_outlook' ? 'Planifier via Outlook / Teams' : 'Planifier via Google Meet' ?>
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
                <?php if (!empty($rdv['motif_refus'])): ?>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <dt>Motif de refus</dt>
                        <dd style="color:var(--bad);"><?= mezen_rendez_vous_e($rdv['motif_refus']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_status')) ?>" style="margin-top:1.35rem; padding-top:1rem; border-top:1px solid var(--bd);">
                <?= mezen_rendez_vous_csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="adm-st">Changer le statut</label>
                        <select id="adm-st" name="statut" class="input">
                            <?php foreach (['en_attente', 'confirme', 'termine', 'annule', 'refuse'] as $st): ?>
                                <option value="<?= mezen_rendez_vous_e($st) ?>" <?= $rdv['statut'] === $st ? 'selected' : '' ?>><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="adm-refus">Motif de refus (si refusé)</label>
                        <input type="text" id="adm-refus" name="motif_refus" class="input" value="<?= mezen_rendez_vous_e($rdv['motif_refus'] ?? '') ?>">
                    </div>
                    <div class="field full">
                        <div class="actions-row">
                            <button type="submit" class="btn pri">Mettre à jour le statut</button>
                            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv')) ?>" class="btn">Retour</a>
                        </div>
                    </div>
                </div>
            </form>

            <?php if (($rdv['mode_consultation'] ?? 'presentiel') !== 'presentiel'): ?>
                <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_meet')) ?>" data-validate novalidate style="margin-top:1rem; padding-top:1rem; border-top:1px solid var(--bd);">
                    <?= mezen_rendez_vous_csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                    <div class="form-grid">
                        <div class="field full">
                            <label for="adm-lien-meet">Lien de réunion (<?= ($rdv['mode_consultation'] ?? '') === 'teams_outlook' ? 'Microsoft Teams' : 'Google Meet' ?>)</label>
                            <input type="text" id="adm-lien-meet" name="lien_meet" class="input" data-vtype="url"
                                   value="<?= mezen_rendez_vous_e($rdv['lien_meet'] ?? '') ?>"
                                   placeholder="https://...">
                        </div>
                        <div class="field full">
                            <button type="submit" class="btn pri sm">Enregistrer le lien</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>

            <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_delete')) ?>" style="margin-top:1rem;" data-confirm="Supprimer définitivement ce rendez-vous ?">
                <?= mezen_rendez_vous_csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                <button type="submit" class="btn bad sm">Supprimer ce rendez-vous</button>
            </form>
        </div>
    </div>

    <div class="col-5">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Préparation</div>
                    <h3>Fiche associée</h3>
                </div>
                <?php if ($fiche): ?>
                    <span class="chip fait">Complétée</span>
                <?php else: ?>
                    <span class="chip warn">Aucune</span>
                <?php endif; ?>
            </div>
            <?php if ($fiche): ?>
                <p><strong>Symptômes :</strong> <?= mezen_rendez_vous_e($fiche['symptomes']) ?></p>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri sm">Voir la fiche complète</a>
            <?php else: ?>
                <div class="empty-state"><p>Aucune fiche de préparation n'a été saisie pour ce rendez-vous.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
