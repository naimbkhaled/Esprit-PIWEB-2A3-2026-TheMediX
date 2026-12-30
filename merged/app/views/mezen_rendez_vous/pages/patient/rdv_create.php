<div class="grid">
    <div class="col-8">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Nouvelle consultation</div>
                    <h2>Prendre un rendez-vous</h2>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv')) ?>" class="btn sm">Retour</a>
            </div>

            <form method="get" action="index.php" class="filter-bar">
                <input type="hidden" name="page" value="mezen_rendez_vous">
                <input type="hidden" name="controller" value="rendezvous">
                <input type="hidden" name="action" value="patientCreateForm">
                <div class="field">
                    <label for="filter-spec">Filtrer les médecins par spécialité</label>
                    <select id="filter-spec" name="specialite" class="input">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach ($specialties as $spec): ?>
                            <option value="<?= mezen_rendez_vous_e($spec) ?>" <?= $selectedSpecialite === $spec ? 'selected' : '' ?>><?= mezen_rendez_vous_e($spec) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn">Filtrer</button>
            </form>

            <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_store')) ?>" data-validate novalidate>
                <?= mezen_rendez_vous_csrfField() ?>
                <div class="form-grid">
                    <div class="field full">
                        <label for="rdv-medecin">Médecin</label>
                        <select id="rdv-medecin" name="medecin_id" class="input" data-required="1">
                            <option value="">Sélectionnez un praticien</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= (int) $doc['id'] ?>" <?= mezen_rendez_vous_oldValue($old, 'medecin_id') === (string) $doc['id'] ? 'selected' : '' ?>>
                                    Dr <?= mezen_rendez_vous_e($doc['prenom'] . ' ' . $doc['nom']) ?> — <?= mezen_rendez_vous_e($doc['specialite']) ?> (<?= mezen_rendez_vous_e($doc['cabinet']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['medecin_id'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['medecin_id']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="rdv-date">Date souhaitée</label>
                        <input type="date" id="rdv-date" name="date" class="input" data-min-date="<?= date('Y-m-d') ?>" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'date', date('Y-m-d', strtotime('+1 day')))) ?>" data-required="1">
                        <?php if (!empty($errors['date'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['date']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="rdv-heure">Créneau horaire</label>
                        <select id="rdv-heure" name="heure" class="input" data-required="1">
                            <option value="">Choisir un créneau</option>
                            <?php foreach ($slots as $slot): ?>
                                <option value="<?= mezen_rendez_vous_e($slot) ?>" <?= mezen_rendez_vous_oldValue($old, 'heure') === $slot ? 'selected' : '' ?>><?= mezen_rendez_vous_e($slot) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['heure'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['heure']) ?></span><?php endif; ?>
                    </div>

                    <div class="field full">
                        <label for="rdv-mode">Mode de rendez-vous</label>
                        <?php $selectedMode = mezen_rendez_vous_oldValue($old, 'mode_consultation', 'presentiel'); ?>
                        <select id="rdv-mode" name="mode_consultation" class="input" data-required="1" data-meet-mode>
                            <option value="presentiel" <?= $selectedMode === 'presentiel' ? 'selected' : '' ?>>Au cabinet (Présentiel)</option>
                            <option value="teams_outlook" <?= $selectedMode === 'teams_outlook' ? 'selected' : '' ?>>À distance · Microsoft Teams / Outlook</option>
                            <option value="google_meet_gmail" <?= $selectedMode === 'google_meet_gmail' ? 'selected' : '' ?>>À distance · Google Meet / Gmail</option>
                        </select>
                        <?php if (!empty($errors['mode_consultation'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['mode_consultation']) ?></span><?php endif; ?>
                    </div>

                    <div class="field full <?= $selectedMode === 'presentiel' ? 'hidden' : '' ?>" data-meet-email-wrap>
                        <label for="rdv-email-meet" data-meet-email-label>
                            <?= $selectedMode === 'teams_outlook' ? 'Adresse e-mail Outlook / Teams' : 'Adresse Gmail / Google Meet' ?>
                        </label>
                        <input type="text" id="rdv-email-meet" name="email_meet" class="input" data-required="1" data-vtype="email"
                               value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'email_meet', (string) ($_SESSION['user_email'] ?? ''))) ?>"
                               placeholder="exemple@outlook.com ou exemple@gmail.com">
                        <?php if (!empty($errors['email_meet'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['email_meet']) ?></span><?php endif; ?>
                    </div>

                    <div class="field full">
                        <label for="rdv-motif">Motif de la consultation</label>
                        <textarea id="rdv-motif" name="motif" class="input" rows="3" data-minlen="5" data-required="1" placeholder="Décrivez brièvement la raison de votre visite..."><?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'motif')) ?></textarea>
                        <?php if (!empty($errors['motif'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['motif']) ?></span><?php endif; ?>
                    </div>

                    <div class="field full">
                        <button type="submit" class="btn pri">Envoyer la demande de rendez-vous</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-4">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Informations</div>
                    <h3>Praticiens disponibles</h3>
                </div>
            </div>
            <?php if ($doctors): ?>
                <ul class="tl">
                    <?php foreach ($doctors as $doc): ?>
                        <li class="tl-item">
                            <span class="tl-dot"></span>
                            <div>
                                <strong>Dr <?= mezen_rendez_vous_e($doc['prenom'] . ' ' . $doc['nom']) ?></strong>
                                <div class="muted" style="font-size:.82rem;"><?= mezen_rendez_vous_e($doc['specialite']) ?></div>
                                <div class="muted" style="font-size:.8rem;"><?= mezen_rendez_vous_e($doc['cabinet']) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><p>Aucun médecin trouvé pour cette spécialité.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
