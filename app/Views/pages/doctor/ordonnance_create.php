<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Prescription</div>
            <h2>Nouvelle ordonnance</h2>
        </div>
        <a href="<?= e(url('doctor_ordonnances')) ?>" class="btn sm">Retour</a>
    </div>

    <?php if (!empty($errors['lignes'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['lignes']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('doctor_ordonnance_store')) ?>" data-validate novalidate>
        <?= csrfField() ?>
        <div class="form-grid" style="margin-bottom:1.35rem;">
            <div class="field">
                <label for="ord-patient">Patient</label>
                <select id="ord-patient" name="patient_id" class="input" required>
                    <option value="">Sélectionner un patient</option>
                    <?php foreach ($patients as $pat): ?>
                        <option value="<?= (int) $pat['id'] ?>" <?= oldValue($old, 'patient_id') === (string) $pat['id'] ? 'selected' : '' ?>>
                            <?= e($pat['prenom'] . ' ' . $pat['nom']) ?> (<?= e($pat['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['patient_id'])): ?><span class="field-err"><?= e($errors['patient_id']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="ord-rdv">Rendez-vous associé (optionnel)</label>
                <select id="ord-rdv" name="rendez_vous_id" class="input">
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
                <label for="ord-date">Date d'émission</label>
                <input type="date" id="ord-date" name="date_emission" class="input" value="<?= e(oldValue($old, 'date_emission', date('Y-m-d'))) ?>" required>
                <?php if (!empty($errors['date_emission'])): ?><span class="field-err"><?= e($errors['date_emission']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="ord-diag">Diagnostic</label>
                <input type="text" id="ord-diag" name="diagnostic" class="input" value="<?= e(oldValue($old, 'diagnostic')) ?>" minlength="3" required placeholder="Ex : Syndrome grippal aigu">
                <?php if (!empty($errors['diagnostic'])): ?><span class="field-err"><?= e($errors['diagnostic']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <label for="ord-remarques">Remarques et conseils</label>
                <textarea id="ord-remarques" name="remarques" class="input" rows="2" placeholder="Recommandations complémentaires..."><?= e(oldValue($old, 'remarques')) ?></textarea>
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
                            <input type="text" name="medicament[]" class="input" value="<?= e($line['medicament'] ?? '') ?>" required placeholder="Ex : Paracétamol">
                        </div>
                        <div class="field">
                            <label>Dosage</label>
                            <input type="text" name="dosage[]" class="input" value="<?= e($line['dosage'] ?? '') ?>" required placeholder="Ex : 1000 mg">
                        </div>
                        <div class="field">
                            <label>Forme</label>
                            <input type="text" name="forme[]" class="input" value="<?= e($line['forme'] ?? '') ?>" required placeholder="Ex : Comprimé">
                        </div>
                        <div class="field">
                            <label>Fréquence</label>
                            <input type="text" name="frequence[]" class="input" value="<?= e($line['frequence'] ?? '') ?>" required placeholder="Ex : 1 comprimé matin et soir">
                        </div>
                        <div class="field">
                            <label>Durée</label>
                            <input type="text" name="duree[]" class="input" value="<?= e($line['duree'] ?? '') ?>" required placeholder="Ex : 7 jours">
                        </div>
                        <div class="field">
                            <label>Quantité</label>
                            <input type="text" name="quantite[]" class="input" value="<?= e($line['quantite'] ?? '') ?>" required placeholder="Ex : 2 boîtes">
                        </div>
                        <div class="field full">
                            <label>Instructions</label>
                            <input type="text" name="instructions[]" class="input" value="<?= e($line['instructions'] ?? '') ?>" placeholder="Ex : À prendre pendant les repas">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div style="margin-top:1.25rem;">
            <button type="submit" class="btn pri">Enregistrer l'ordonnance</button>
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
                <input type="text" name="medicament[]" class="input" required placeholder="Ex : Paracétamol">
            </div>
            <div class="field">
                <label>Dosage</label>
                <input type="text" name="dosage[]" class="input" required placeholder="Ex : 1000 mg">
            </div>
            <div class="field">
                <label>Forme</label>
                <input type="text" name="forme[]" class="input" required placeholder="Ex : Comprimé">
            </div>
            <div class="field">
                <label>Fréquence</label>
                <input type="text" name="frequence[]" class="input" required placeholder="Ex : 1 comprimé matin et soir">
            </div>
            <div class="field">
                <label>Durée</label>
                <input type="text" name="duree[]" class="input" required placeholder="Ex : 7 jours">
            </div>
            <div class="field">
                <label>Quantité</label>
                <input type="text" name="quantite[]" class="input" required placeholder="Ex : 2 boîtes">
            </div>
            <div class="field full">
                <label>Instructions</label>
                <input type="text" name="instructions[]" class="input" placeholder="Ex : À prendre pendant les repas">
            </div>
        </div>
    </div>
</template>
