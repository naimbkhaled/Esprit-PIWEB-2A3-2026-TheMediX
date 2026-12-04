<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Préparation de consultation</div>
            <h2>Fiche du rendez-vous du <?= e(formatDateFr($rdv['date_heure'], true)) ?></h2>
        </div>
        <a href="<?= e(url('patient_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn sm">Retour</a>
    </div>

    <p class="muted" style="margin-top:0;">
        Médecin : <strong>Dr <?= e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></strong> (<?= e($rdv['medecin_specialite'] ?? '') ?>) &bull; Motif : <?= e($rdv['motif']) ?>
    </p>

    <form method="post" action="<?= e(url('patient_fiche_save')) ?>" data-validate novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="rendez_vous_id" value="<?= (int) $rdv['id'] ?>">

        <div class="form-grid">
            <div class="field full">
                <label for="f-symptomes">Symptômes actuels</label>
                <textarea id="f-symptomes" name="symptomes" class="input" rows="3" minlength="5" required placeholder="Décrivez vos symptômes, leur durée et leur intensité..."><?= e(oldValue($old, 'symptomes')) ?></textarea>
                <?php if (!empty($errors['symptomes'])): ?><span class="field-err"><?= e($errors['symptomes']) ?></span><?php endif; ?>
            </div>

            <div class="field">
                <label for="f-antecedents">Antécédents médicaux</label>
                <textarea id="f-antecedents" name="antecedents" class="input" rows="3" placeholder="Opérations, maladies chroniques, antécédents familiaux..."><?= e(oldValue($old, 'antecedents')) ?></textarea>
            </div>

            <div class="field">
                <label for="f-meds">Médicaments en cours</label>
                <textarea id="f-meds" name="medicaments_en_cours" class="input" rows="3" placeholder="Traitements pris actuellement et dosages..."><?= e(oldValue($old, 'medicaments_en_cours')) ?></textarea>
            </div>

            <div class="field">
                <label for="f-allergies">Allergies signalées</label>
                <textarea id="f-allergies" name="allergies" class="input" rows="2" placeholder="Médicaments, aliments, substances..."><?= e(oldValue($old, 'allergies')) ?></textarea>
            </div>

            <div class="field">
                <label for="f-questions">Questions au médecin</label>
                <textarea id="f-questions" name="questions_au_medecin" class="input" rows="2" placeholder="Points que vous souhaitez aborder..."><?= e(oldValue($old, 'questions_au_medecin')) ?></textarea>
            </div>

            <div class="field full">
                <label for="f-remarques">Remarques complémentaires</label>
                <textarea id="f-remarques" name="remarques" class="input" rows="2" placeholder="Examens apportés, informations utiles..."><?= e(oldValue($old, 'remarques')) ?></textarea>
            </div>

            <div class="field full">
                <button type="submit" class="btn pri">Enregistrer la fiche</button>
            </div>
        </div>
    </form>
</div>
