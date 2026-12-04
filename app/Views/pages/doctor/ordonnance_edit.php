<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Modification</div>
            <h2>Modifier l'ordonnance #<?= (int) $ord['id'] ?></h2>
        </div>
        <a href="<?= e(url('doctor_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="btn sm">Retour</a>
    </div>

    <?php if (!empty($errors['lignes'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['lignes']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('doctor_ordonnance_update')) ?>" data-validate novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $ord['id'] ?>">

        <div class="form-grid" style="margin-bottom:1.35rem;">
            <div class="field">
                <label for="e-ord-pat">Patient</label>
                <select id="e-ord-pat" name="patient_id" class="input" required>
                    <?php foreach ($patients as $pat): ?>
                        <option value="<?= (int) $pat['id'] ?>" <?= oldValue($old, 'patient_id') === (string) $pat['id'] ? 'selected' : '' ?>>
                            <?= e($pat['prenom'] . ' ' . $pat['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['patient_id'])): ?><span class="field-err"><?= e($errors['patient_id']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="e-ord-rdv">Rendez-vous associé</label>
                <select id="e-ord-rdv" name="rendez_vous_id" class="input">
                    <option value="0">Aucun rendez-vous lié</option>
                    <?php foreach ($appointments as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= oldValue($old, 'rendez_vous_id') === (string) $a['id'] ? 'selected' : '' ?>>
                            <?= e(formatDateFr($a['date_heure'], true)) ?> — <?= e($a['patient_prenom'] . ' ' . $a['patient_nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['rendez_vous_id'])): ?><span class="field-err"><?= e($errors['rendez_vous_id']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="e-ord-date">Date d'émission</label>
                <input type="date" id="e-ord-date" name="date_emission" class="input" value="<?= e(oldValue($old, 'date_emission')) ?>" required>
                <?php if (!empty($errors['date_emission'])): ?><span class="field-err"><?= e($errors['date_emission']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="e-ord-diag">Diagnostic</label>
                <input type="text" id="e-ord-diag" name="diagnostic" class="input" value="<?= e(oldValue($old, 'diagnostic')) ?>" minlength="3" required>
                <?php if (!empty($errors['diagnostic'])): ?><span class="field-err"><?= e($errors['diagnostic']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <label for="e-ord-rem">Remarques</label>
                <textarea id="e-ord-rem" name="remarques" class="input" rows="2"><?= e(oldValue($old, 'remarques')) ?></textarea>
            </div>
        </div>

        <div class="card-h">
            <div>
                <div class="eyebrow">Traitement</div>
                <h3>Lignes de médicaments</h3>
            </div>
            <button type="button" id="add-line-btn" class="btn sm pri">
                <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
                <span>Ajouter un médicament</span>
            </button>
        </div>

        <div id="lines-container">
            <?php foreach (($old['lignes'] ?? []) as $idx => $line): ?>
                <div class="line-row">
                    <div class="line-row-head">
                        <strong class="line-title">Médicament #<?= $idx + 1 ?></strong>
                        <button type="button" class="btn sm bad remove-line-btn">Retirer</button>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label>Médicament</label>
                            <input type="text" name="medicament[]" class="input" value="<?= e($line['medicament'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label>Dosage</label>
                            <input type="text" name="dosage[]" class="input" value="<?= e($line['dosage'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label>Forme</label>
                            <input type="text" name="forme[]" class="input" value="<?= e($line['forme'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label>Fréquence</label>
                            <input type="text" name="frequence[]" class="input" value="<?= e($line['frequence'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label>Durée</label>
                            <input type="text" name="duree[]" class="input" value="<?= e($line['duree'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label>Quantité</label>
                            <input type="text" name="quantite[]" class="input" value="<?= e($line['quantite'] ?? '') ?>" required>
                        </div>
                        <div class="field full">
                            <label>Instructions</label>
                            <input type="text" name="instructions[]" class="input" value="<?= e($line['instructions'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top:1.25rem;">
            <button type="submit" class="btn pri">Enregistrer les modifications</button>
        </div>
    </form>
</div>

<template id="line-template">
    <div class="line-row">
        <div class="line-row-head">
            <strong class="line-title">Médicament</strong>
            <button type="button" class="btn sm bad remove-line-btn">Retirer</button>
        </div>
        <div class="form-grid">
            <div class="field">
                <label>Médicament</label>
                <input type="text" name="medicament[]" class="input" required>
            </div>
            <div class="field">
                <label>Dosage</label>
                <input type="text" name="dosage[]" class="input" required>
            </div>
            <div class="field">
                <label>Forme</label>
                <input type="text" name="forme[]" class="input" required>
            </div>
            <div class="field">
                <label>Fréquence</label>
                <input type="text" name="frequence[]" class="input" required>
            </div>
            <div class="field">
                <label>Durée</label>
                <input type="text" name="duree[]" class="input" required>
            </div>
            <div class="field">
                <label>Quantité</label>
                <input type="text" name="quantite[]" class="input" required>
            </div>
            <div class="field full">
                <label>Instructions</label>
                <input type="text" name="instructions[]" class="input">
            </div>
        </div>
    </div>
</template>
