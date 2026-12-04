<?php
$selectedRole = oldValue($old, 'role', 'patient');
if (!in_array($selectedRole, ['patient', 'medecin'], true)) {
    $selectedRole = 'patient';
}
?>
<div class="card-h">
    <div>
        <div class="eyebrow">Nouveau compte</div>
        <h2>Inscription sur Medix</h2>
    </div>
</div>

<div class="role-switch" role="tablist" aria-label="Choix du profil">
    <button type="button" class="role-opt <?= $selectedRole === 'patient' ? 'active' : '' ?>" data-role-choice="patient">Patient</button>
    <button type="button" class="role-opt <?= $selectedRole === 'medecin' ? 'active' : '' ?>" data-role-choice="medecin">Médecin</button>
</div>

<form method="post" action="<?= e(url('register_submit')) ?>" data-validate novalidate>
    <?= csrfField() ?>
    <input type="hidden" name="role" id="reg-role" value="<?= e($selectedRole) ?>">

    <div class="form-grid">
        <div class="field">
            <label for="reg-prenom">Prénom</label>
            <input type="text" id="reg-prenom" name="prenom" class="input" value="<?= e(oldValue($old, 'prenom')) ?>" required>
            <?php if (!empty($errors['prenom'])): ?><span class="field-err"><?= e($errors['prenom']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="reg-nom">Nom</label>
            <input type="text" id="reg-nom" name="nom" class="input" value="<?= e(oldValue($old, 'nom')) ?>" required>
            <?php if (!empty($errors['nom'])): ?><span class="field-err"><?= e($errors['nom']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="reg-email">Adresse e-mail</label>
            <input type="email" id="reg-email" name="email" class="input" value="<?= e(oldValue($old, 'email')) ?>" required>
            <?php if (!empty($errors['email'])): ?><span class="field-err"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="reg-tel">Téléphone</label>
            <input type="text" id="reg-tel" name="telephone" class="input" value="<?= e(oldValue($old, 'telephone')) ?>" placeholder="06 00 00 00 00">
        </div>
        <div class="field">
            <label for="reg-pass">Mot de passe (8 caractères min.)</label>
            <input type="password" id="reg-pass" name="mot_de_passe" class="input" minlength="8" required>
            <?php if (!empty($errors['mot_de_passe'])): ?><span class="field-err"><?= e($errors['mot_de_passe']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="reg-conf">Confirmation du mot de passe</label>
            <input type="password" id="reg-conf" name="confirmation" class="input" minlength="8" required>
            <?php if (!empty($errors['confirmation'])): ?><span class="field-err"><?= e($errors['confirmation']) ?></span><?php endif; ?>
        </div>

        <div class="field patient-fields <?= $selectedRole !== 'patient' ? 'hidden' : '' ?>">
            <label for="reg-naissance">Date de naissance</label>
            <input type="date" id="reg-naissance" name="date_naissance" class="input" value="<?= e(oldValue($old, 'date_naissance')) ?>" max="<?= date('Y-m-d') ?>">
            <?php if (!empty($errors['date_naissance'])): ?><span class="field-err"><?= e($errors['date_naissance']) ?></span><?php endif; ?>
        </div>
        <div class="field patient-fields <?= $selectedRole !== 'patient' ? 'hidden' : '' ?>">
            <label for="reg-groupe">Groupe sanguin</label>
            <select id="reg-groupe" name="groupe_sanguin" class="input">
                <option value="">Non renseigné</option>
                <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $grp): ?>
                    <option value="<?= e($grp) ?>" <?= oldValue($old, 'groupe_sanguin') === $grp ? 'selected' : '' ?>><?= e($grp) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!empty($errors['groupe_sanguin'])): ?><span class="field-err"><?= e($errors['groupe_sanguin']) ?></span><?php endif; ?>
        </div>
        <div class="field full patient-fields <?= $selectedRole !== 'patient' ? 'hidden' : '' ?>">
            <label for="reg-allergies">Allergies connues</label>
            <textarea id="reg-allergies" name="allergies" class="input" rows="2" placeholder="Ex : Pénicilline, arachides..."><?= e(oldValue($old, 'allergies')) ?></textarea>
        </div>

        <div class="field doctor-fields <?= $selectedRole !== 'medecin' ? 'hidden' : '' ?>">
            <label for="reg-specialite">Spécialité</label>
            <input type="text" id="reg-specialite" name="specialite" class="input" value="<?= e(oldValue($old, 'specialite')) ?>" <?= $selectedRole === 'medecin' ? 'required' : '' ?> placeholder="Ex : Cardiologie">
            <?php if (!empty($errors['specialite'])): ?><span class="field-err"><?= e($errors['specialite']) ?></span><?php endif; ?>
        </div>
        <div class="field doctor-fields <?= $selectedRole !== 'medecin' ? 'hidden' : '' ?>">
            <label for="reg-ordre">Numéro d'ordre</label>
            <input type="text" id="reg-ordre" name="numero_ordre" class="input" value="<?= e(oldValue($old, 'numero_ordre')) ?>" <?= $selectedRole === 'medecin' ? 'required' : '' ?> placeholder="Ex : ORD-75-12345">
            <?php if (!empty($errors['numero_ordre'])): ?><span class="field-err"><?= e($errors['numero_ordre']) ?></span><?php endif; ?>
        </div>
        <div class="field full doctor-fields <?= $selectedRole !== 'medecin' ? 'hidden' : '' ?>">
            <label for="reg-cabinet">Adresse du cabinet</label>
            <input type="text" id="reg-cabinet" name="cabinet" class="input" value="<?= e(oldValue($old, 'cabinet')) ?>" <?= $selectedRole === 'medecin' ? 'required' : '' ?> placeholder="Ex : 14 rue de Rennes, Paris">
            <?php if (!empty($errors['cabinet'])): ?><span class="field-err"><?= e($errors['cabinet']) ?></span><?php endif; ?>
        </div>

        <div class="field full">
            <button type="submit" class="btn pri" style="width:100%;">Créer mon compte</button>
        </div>
    </div>
</form>

<p class="muted" style="margin-top:1.25rem; text-align:center; font-size:.9rem;">
    Déjà inscrit ?
    <a href="<?= e(url('login')) ?>" style="color:var(--p); font-weight:600;">Se connecter</a>
</p>
