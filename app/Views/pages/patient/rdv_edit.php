<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Modification</div>
            <h2>Modifier le rendez-vous #<?= (int) $rdv['id'] ?></h2>
        </div>
        <a href="<?= e(url('patient_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn sm">Retour</a>
    </div>

    <form method="post" action="<?= e(url('patient_rdv_update')) ?>" data-validate novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $rdv['id'] ?>">

        <div class="form-grid">
            <div class="field full">
                <label for="edit-medecin">Médecin</label>
                <select id="edit-medecin" name="medecin_id" class="input" required>
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= (int) $doc['id'] ?>" <?= oldValue($old, 'medecin_id') === (string) $doc['id'] ? 'selected' : '' ?>>
                            Dr <?= e($doc['prenom'] . ' ' . $doc['nom']) ?> — <?= e($doc['specialite']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['medecin_id'])): ?><span class="field-err"><?= e($errors['medecin_id']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="edit-date">Date</label>
                <input type="date" id="edit-date" name="date" class="input" min="<?= date('Y-m-d') ?>" value="<?= e(oldValue($old, 'date')) ?>" required>
                <?php if (!empty($errors['date'])): ?><span class="field-err"><?= e($errors['date']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="edit-heure">Créneau horaire</label>
                <select id="edit-heure" name="heure" class="input" required>
                    <?php foreach ($slots as $slot): ?>
                        <option value="<?= e($slot) ?>" <?= oldValue($old, 'heure') === $slot ? 'selected' : '' ?>><?= e($slot) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['heure'])): ?><span class="field-err"><?= e($errors['heure']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <label for="edit-motif">Motif</label>
                <textarea id="edit-motif" name="motif" class="input" rows="3" minlength="5" required><?= e(oldValue($old, 'motif')) ?></textarea>
                <?php if (!empty($errors['motif'])): ?><span class="field-err"><?= e($errors['motif']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <button type="submit" class="btn pri">Enregistrer les modifications</button>
            </div>
        </div>
    </form>
</div>
