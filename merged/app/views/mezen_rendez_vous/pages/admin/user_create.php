<?php $selectedRole = mezen_rendez_vous_oldValue($old, 'role', 'patient'); ?>
<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Gestion des utilisateurs</div>
            <h2>Ajouter un utilisateur</h2>
        </div>
        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_users')) ?>" class="btn sm">Retour</a>
    </div>

    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_user_store')) ?>" data-validate novalidate>
        <?= mezen_rendez_vous_csrfField() ?>
        <div class="form-grid">
            <div class="field">
                <label for="cu-role">Rôle</label>
                <select id="cu-role" name="role" class="input" data-required="1">
                    <option value="patient" <?= $selectedRole === 'patient' ? 'selected' : '' ?>>Patient</option>
                    <option value="medecin" <?= $selectedRole === 'medecin' ? 'selected' : '' ?>>Médecin</option>
                    <option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                </select>
            </div>
            <div class="field">
                <label for="cu-statut">Statut initial</label>
                <select id="cu-statut" name="statut" class="input">
                    <option value="actif" <?= mezen_rendez_vous_oldValue($old, 'statut', 'actif') === 'actif' ? 'selected' : '' ?>>Actif</option>
                    <option value="suspendu" <?= mezen_rendez_vous_oldValue($old, 'statut') === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                </select>
            </div>
            <div class="field">
                <label for="cu-prenom">Prénom</label>
                <input type="text" id="cu-prenom" name="prenom" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'prenom')) ?>" data-required="1">
                <?php if (!empty($errors['prenom'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['prenom']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="cu-nom">Nom</label>
                <input type="text" id="cu-nom" name="nom" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'nom')) ?>" data-required="1">
                <?php if (!empty($errors['nom'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['nom']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="cu-email">Adresse e-mail</label>
                <input type="text" id="cu-email" name="email" class="input" data-vtype="email" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'email')) ?>" data-required="1">
                <?php if (!empty($errors['email'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['email']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="cu-tel">Téléphone</label>
                <input type="text" id="cu-tel" name="telephone" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'telephone')) ?>">
            </div>
            <div class="field full">
                <label for="cu-pass">Mot de passe (8 caractères min.)</label>
                <input type="password" id="cu-pass" name="mot_de_passe" class="input" data-minlen="8" data-required="1">
                <?php if (!empty($errors['mot_de_passe'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['mot_de_passe']) ?></span><?php endif; ?>
            </div>

            <div class="field patient-fields <?= $selectedRole !== 'patient' ? 'hidden' : '' ?>">
                <label for="cu-naissance">Date de naissance</label>
                <input type="date" id="cu-naissance" name="date_naissance" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'date_naissance')) ?>" data-max-date="<?= date('Y-m-d') ?>">
            </div>
            <div class="field patient-fields <?= $selectedRole !== 'patient' ? 'hidden' : '' ?>">
                <label for="cu-groupe">Groupe sanguin</label>
                <select id="cu-groupe" name="groupe_sanguin" class="input">
                    <option value="">Non renseigné</option>
                    <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $grp): ?>
                        <option value="<?= mezen_rendez_vous_e($grp) ?>" <?= mezen_rendez_vous_oldValue($old, 'groupe_sanguin') === $grp ? 'selected' : '' ?>><?= mezen_rendez_vous_e($grp) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full patient-fields <?= $selectedRole !== 'patient' ? 'hidden' : '' ?>">
                <label for="cu-allergies">Allergies</label>
                <textarea id="cu-allergies" name="allergies" class="input" rows="2"><?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'allergies')) ?></textarea>
            </div>

            <div class="field doctor-fields <?= $selectedRole !== 'medecin' ? 'hidden' : '' ?>">
                <label for="cu-spec">Spécialité</label>
                <input type="text" id="cu-spec" name="specialite" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'specialite')) ?>" <?= $selectedRole === 'medecin' ? 'data-required="1"' : '' ?>>
                <?php if (!empty($errors['specialite'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['specialite']) ?></span><?php endif; ?>
            </div>
            <div class="field doctor-fields <?= $selectedRole !== 'medecin' ? 'hidden' : '' ?>">
                <label for="cu-ordre">Numéro d'ordre</label>
                <input type="text" id="cu-ordre" name="numero_ordre" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'numero_ordre')) ?>" <?= $selectedRole === 'medecin' ? 'data-required="1"' : '' ?>>
                <?php if (!empty($errors['numero_ordre'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['numero_ordre']) ?></span><?php endif; ?>
            </div>
            <div class="field full doctor-fields <?= $selectedRole !== 'medecin' ? 'hidden' : '' ?>">
                <label for="cu-cab">Cabinet</label>
                <input type="text" id="cu-cab" name="cabinet" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'cabinet')) ?>" <?= $selectedRole === 'medecin' ? 'data-required="1"' : '' ?>>
                <?php if (!empty($errors['cabinet'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['cabinet']) ?></span><?php endif; ?>
            </div>

            <div class="field full">
                <button type="submit" class="btn pri">Créer l'utilisateur</button>
            </div>
        </div>
    </form>
</div>
