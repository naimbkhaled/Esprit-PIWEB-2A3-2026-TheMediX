<div class="grid">
    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Rendez-vous #<?= (int) $rdv['id'] ?></div>
                    <h2>Détails administratifs</h2>
                </div>
                <span class="chip <?= e(statutChipClass($rdv['statut'])) ?>"><?= e(statutLabel($rdv['statut'])) ?></span>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>Date et heure</dt>
                    <dd><?= e(formatDateFr($rdv['date_heure'], true)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Patient</dt>
                    <dd><?= e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?> (<?= e($rdv['patient_email']) ?>)</dd>
                </div>
                <div class="detail-item">
                    <dt>Médecin</dt>
                    <dd>Dr <?= e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?> — <?= e($rdv['medecin_specialite'] ?? '') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Cabinet</dt>
                    <dd><?= e($rdv['medecin_cabinet'] ?? '—') ?></dd>
                </div>
                <div class="detail-item" style="grid-column: 1 / -1;">
                    <dt>Motif</dt>
                    <dd><?= e($rdv['motif']) ?></dd>
                </div>
                <?php if (!empty($rdv['motif_refus'])): ?>
                    <div class="detail-item" style="grid-column: 1 / -1;">
                        <dt>Motif de refus</dt>
                        <dd style="color:var(--bad);"><?= e($rdv['motif_refus']) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <form method="post" action="<?= e(url('admin_rdv_status')) ?>" style="margin-top:1.35rem; padding-top:1rem; border-top:1px solid var(--bd);">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">
                <div class="form-grid">
                    <div class="field">
                        <label for="adm-st">Changer le statut</label>
                        <select id="adm-st" name="statut" class="input">
                            <?php foreach (['en_attente', 'confirme', 'termine', 'annule', 'refuse'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $rdv['statut'] === $st ? 'selected' : '' ?>><?= e(statutLabel($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="adm-refus">Motif de refus (si refusé)</label>
                        <input type="text" id="adm-refus" name="motif_refus" class="input" value="<?= e($rdv['motif_refus'] ?? '') ?>">
                    </div>
                    <div class="field full">
                        <div class="actions-row">
                            <button type="submit" class="btn pri">Mettre à jour le statut</button>
                            <a href="<?= e(url('admin_rdv')) ?>" class="btn">Retour</a>
                        </div>
                    </div>
                </div>
            </form>

            <form method="post" action="<?= e(url('admin_rdv_delete')) ?>" style="margin-top:1rem;" data-confirm="Supprimer définitivement ce rendez-vous ?">
                <?= csrfField() ?>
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
                <p><strong>Symptômes :</strong> <?= e($fiche['symptomes']) ?></p>
                <a href="<?= e(url('admin_fiche_show', ['rdv_id' => (int) $rdv['id']])) ?>" class="btn pri sm">Voir la fiche complète</a>
            <?php else: ?>
                <div class="empty-state"><p>Aucune fiche de préparation n'a été saisie pour ce rendez-vous.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
