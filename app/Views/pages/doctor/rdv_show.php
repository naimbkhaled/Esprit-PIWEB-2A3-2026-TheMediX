<div class="grid">
    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Consultation #<?= (int) $rdv['id'] ?></div>
                    <h2><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?></h2>
                </div>
                <span class="chip <?= e(statutChipClass($rdv['statut'])) ?>"><?= e(statutLabel($rdv['statut'])) ?></span>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>Date et heure</dt>
                    <dd><?= e(formatDateFr($rdv['date_heure'], true)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Téléphone patient</dt>
                    <dd><?= e($rdv['patient_telephone'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Groupe sanguin</dt>
                    <dd><?= e($rdv['patient_groupe'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Allergies connues</dt>
                    <dd><?= e($rdv['patient_allergies'] ?: 'Aucune connue') ?></dd>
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
                <a href="<?= e(url('doctor_rdv_history')) ?>" class="btn">Retour</a>
                <a href="<?= e(url('doctor_patient_show', ['id' => (int) $rdv['patient_id']])) ?>" class="btn">Dossier patient</a>
                <?php if (in_array($rdv['statut'], ['confirme', 'termine'], true)): ?>
                    <a href="<?= e(url('doctor_ordonnance_create', ['patient_id' => (int) $rdv['patient_id'], 'rdv_id' => (int) $rdv['id']])) ?>" class="btn pri">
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
                        <form method="post" action="<?= e(url('doctor_rdv_status')) ?>" class="inline-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                            <input type="hidden" name="statut" value="confirme">
                            <button type="submit" class="btn ok">Accepter le rendez-vous</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($rdv['statut'] === 'confirme'): ?>
                        <form method="post" action="<?= e(url('doctor_rdv_status')) ?>" class="inline-form">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                            <input type="hidden" name="statut" value="termine">
                            <button type="submit" class="btn pri">Marquer comme terminé</button>
                        </form>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('doctor_rdv_status')) ?>" class="inline-form" data-confirm="Annuler ce rendez-vous ?">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                        <input type="hidden" name="statut" value="annule">
                        <button type="submit" class="btn bad">Annuler</button>
                    </form>
                </div>

                <?php if ($rdv['statut'] === 'en_attente'): ?>
                    <form method="post" action="<?= e(url('doctor_rdv_status')) ?>" data-validate novalidate style="padding-top:1rem; border-top:1px solid var(--bd); margin-bottom:1rem;">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                        <input type="hidden" name="statut" value="refuse">
                        <div class="form-grid">
                            <div class="field full">
                                <label for="refus-motif">Refuser avec un motif</label>
                                <input type="text" id="refus-motif" name="motif_refus" class="input" required placeholder="Indiquez la raison du refus au patient...">
                            </div>
                            <div class="field full">
                                <button type="submit" class="btn bad">Refuser la demande</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>

                <form method="post" action="<?= e(url('doctor_rdv_reschedule')) ?>" data-validate novalidate style="padding-top:1rem; border-top:1px solid var(--bd);">
                    <?= csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="doc-date">Replanifier : Date</label>
                            <input type="date" id="doc-date" name="date" class="input" min="<?= date('Y-m-d') ?>" value="<?= e(date('Y-m-d', strtotime($rdv['date_heure']))) ?>" required>
                        </div>
                        <div class="field">
                            <label for="doc-heure">Nouveau créneau</label>
                            <select id="doc-heure" name="heure" class="input" required>
                                <?php $curTime = date('H:i', strtotime($rdv['date_heure'])); ?>
                                <?php foreach ($slots as $slot): ?>
                                    <option value="<?= e($slot) ?>" <?= $curTime === $slot ? 'selected' : '' ?>><?= e($slot) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field full">
                            <button type="submit" class="btn">Replanifier l'horaire</button>
                        </div>
                    </div>
                </form>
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
                        <dd><?= nl2br(e($fiche['symptomes'])) ?></dd>
                    </div>
                    <div class="detail-item">
                        <dt>Antécédents</dt>
                        <dd><?= nl2br(e($fiche['antecedents'] ?: 'Aucun')) ?></dd>
                    </div>
                    <div class="detail-item">
                        <dt>Médicaments en cours</dt>
                        <dd><?= nl2br(e($fiche['medicaments_en_cours'] ?: 'Aucun')) ?></dd>
                    </div>
                    <div class="detail-item">
                        <dt>Questions au médecin</dt>
                        <dd><?= nl2br(e($fiche['questions_au_medecin'] ?: 'Aucune')) ?></dd>
                    </div>
                </dl>
                <div style="margin-top:1rem;">
                    <a href="<?= e(url('doctor_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri sm">Ouvrir la fiche complète</a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Le patient n'a pas encore rempli de fiche de préparation pour cette consultation.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
