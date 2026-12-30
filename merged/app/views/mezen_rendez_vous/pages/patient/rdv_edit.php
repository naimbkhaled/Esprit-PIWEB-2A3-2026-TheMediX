<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Modification</div>
            <h2>Modifier le rendez-vous #<?= (int) $rdv['id'] ?></h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn sm">Retour</a>
    </div>

    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_update')) ?>" data-validate novalidate>
        <?= mezen_rendez_vous_csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">

        <div class="form-grid">
            <div class="field full">
                <label for="edit-medecin">Médecin</label>
                <select id="edit-medecin" name="medecin_id" class="input" data-required="1">
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= (int) $doc['id'] ?>" <?= mezen_rendez_vous_oldValue($old, 'medecin_id') === (string) $doc['id'] ? 'selected' : '' ?>>
                            Dr <?= mezen_rendez_vous_e($doc['prenom'] . ' ' . $doc['nom']) ?> — <?= mezen_rendez_vous_e($doc['specialite']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['medecin_id'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['medecin_id']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="edit-date">Date</label>
                <input type="date" id="edit-date" name="date" class="input" data-min-date="<?= date('Y-m-d') ?>" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'date')) ?>" data-required="1">
                <?php if (!empty($errors['date'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['date']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="edit-heure">Créneau horaire</label>
                <select id="edit-heure" name="heure" class="input" data-required="1">
                    <?php foreach ($slots as $slot): ?>
                        <option value="<?= mezen_rendez_vous_e($slot) ?>" <?= mezen_rendez_vous_oldValue($old, 'heure') === $slot ? 'selected' : '' ?>><?= mezen_rendez_vous_e($slot) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['heure'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['heure']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <label for="edit-mode">Mode de rendez-vous</label>
                <?php $selectedMode = mezen_rendez_vous_oldValue($old, 'mode_consultation', 'presentiel'); ?>
                <select id="edit-mode" name="mode_consultation" class="input" data-required="1" data-meet-mode>
                    <option value="presentiel" <?= $selectedMode === 'presentiel' ? 'selected' : '' ?>>Au cabinet (Présentiel)</option>
                    <option value="teams_outlook" <?= $selectedMode === 'teams_outlook' ? 'selected' : '' ?>>À distance · Microsoft Teams / Outlook</option>
                    <option value="google_meet_gmail" <?= $selectedMode === 'google_meet_gmail' ? 'selected' : '' ?>>À distance · Google Meet / Gmail</option>
                </select>
                <?php if (!empty($errors['mode_consultation'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['mode_consultation']) ?></span><?php endif; ?>
            </div>

            <div class="field full <?= $selectedMode === 'presentiel' ? 'hidden' : '' ?>" data-meet-email-wrap>
                <label for="edit-email-meet" data-meet-email-label>
                    <?= $selectedMode === 'teams_outlook' ? 'Adresse e-mail Outlook / Teams' : 'Adresse Gmail / Google Meet' ?>
                </label>
                <input type="text" id="edit-email-meet" name="email_meet" class="input" data-required="1" data-vtype="email"
                       value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'email_meet', (string) ($_SESSION['user_email'] ?? ''))) ?>"
                       placeholder="exemple@outlook.com ou exemple@gmail.com">
                <?php if (!empty($errors['email_meet'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['email_meet']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <label for="edit-motif">Motif</label>
                <textarea id="edit-motif" name="motif" class="input" rows="3" data-minlen="5" data-required="1"><?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'motif')) ?></textarea>
                <?php if (!empty($errors['motif'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['motif']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <button type="submit" class="btn pri">Enregistrer les modifications</button>
            </div>
        </div>
    </form>
</div>
