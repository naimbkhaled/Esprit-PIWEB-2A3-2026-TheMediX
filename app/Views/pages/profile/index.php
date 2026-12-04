<div class="card">
    <div class="card-h">
        <div style="display:flex; align-items:center; gap:.9rem;">
            <span class="av lg"><?= e(initials($user['prenom'], $user['nom'])) ?></span>
            <div>
                <div class="eyebrow"><?= e(roleLabel($user['role'])) ?></div>
                <h2>Mon profil</h2>
            </div>
        </div>
        <a href="<?= e(url('profile_password')) ?>" class="btn sm">Changer le mot de passe</a>
    </div>

    <form method="post" action="<?= e(url('profile_update')) ?>" data-validate novalidate>
        <?= csrfField() ?>
        <div class="form-grid">
            <div class="field">
                <label for="p-prenom">Prénom</label>
                <input type="text" id="p-prenom" name="prenom" class="input" value="<?= e(oldValue($old, 'prenom')) ?>" required>
                <?php if (!empty($errors['prenom'])): ?><span class="field-err"><?= e($errors['prenom']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="p-nom">Nom</label>
                <input type="text" id="p-nom" name="nom" class="input" value="<?= e(oldValue($old, 'nom')) ?>" required>
                <?php if (!empty($errors['nom'])): ?><span class="field-err"><?= e($errors['nom']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="p-email">Adresse e-mail</label>
                <input type="email" id="p-email" name="email" class="input" value="<?= e(oldValue($old, 'email')) ?>" required>
                <?php if (!empty($errors['email'])): ?><span class="field-err"><?= e($errors['email']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="p-tel">Téléphone</label>
                <input type="text" id="p-tel" name="telephone" class="input" value="<?= e(oldValue($old, 'telephone')) ?>">
            </div>

            <?php if ($user['role'] === 'patient'): ?>
                <div class="field">
                    <label for="p-naissance">Date de naissance</label>
                    <input type="date" id="p-naissance" name="date_naissance" class="input" value="<?= e(oldValue($old, 'date_naissance')) ?>" max="<?= date('Y-m-d') ?>">
                    <?php if (!empty($errors['date_naissance'])): ?><span class="field-err"><?= e($errors['date_naissance']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="p-groupe">Groupe sanguin</label>
                    <select id="p-groupe" name="groupe_sanguin" class="input">
                        <option value="">Non renseigné</option>
                        <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $grp): ?>
                            <option value="<?= e($grp) ?>" <?= oldValue($old, 'groupe_sanguin') === $grp ? 'selected' : '' ?>><?= e($grp) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field full">
                    <label for="p-allergies">Allergies connues</label>
                    <textarea id="p-allergies" name="allergies" class="input" rows="2"><?= e(oldValue($old, 'allergies')) ?></textarea>
                </div>
            <?php elseif ($user['role'] === 'medecin'): ?>
                <div class="field">
                    <label for="p-spec">Spécialité</label>
                    <input type="text" id="p-spec" name="specialite" class="input" value="<?= e(oldValue($old, 'specialite')) ?>" required>
                    <?php if (!empty($errors['specialite'])): ?><span class="field-err"><?= e($errors['specialite']) ?></span><?php endif; ?>
                </div>
                <div class="field">
                    <label for="p-ordre">Numéro d'ordre</label>
                    <input type="text" id="p-ordre" name="numero_ordre" class="input" value="<?= e(oldValue($old, 'numero_ordre')) ?>" required>
                    <?php if (!empty($errors['numero_ordre'])): ?><span class="field-err"><?= e($errors['numero_ordre']) ?></span><?php endif; ?>
                </div>
                <div class="field full">
                    <label for="p-cab">Cabinet</label>
                    <input type="text" id="p-cab" name="cabinet" class="input" value="<?= e(oldValue($old, 'cabinet')) ?>" required>
                    <?php if (!empty($errors['cabinet'])): ?><span class="field-err"><?= e($errors['cabinet']) ?></span><?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="field full">
                <button type="submit" class="btn pri">Enregistrer le profil</button>
            </div>
        </div>
    </form>
</div>
