<div class="card" style="max-width:620px;">
    <div class="card-h">
        <div>
            <div class="eyebrow">Sécurité</div>
            <h2>Changer le mot de passe</h2>
        </div>
        <a href="<?= e(url('profile')) ?>" class="btn sm">Mon profil</a>
    </div>

    <form method="post" action="<?= e(url('profile_password_update')) ?>" data-validate novalidate>
        <?= csrfField() ?>
        <div class="form-grid">
            <div class="field full">
                <label for="pw-cur">Mot de passe actuel</label>
                <input type="password" id="pw-cur" name="mot_de_passe_actuel" class="input" required>
                <?php if (!empty($errors['mot_de_passe_actuel'])): ?><span class="field-err"><?= e($errors['mot_de_passe_actuel']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="pw-new">Nouveau mot de passe (8 car. min.)</label>
                <input type="password" id="pw-new" name="nouveau_mot_de_passe" class="input" minlength="8" required>
                <?php if (!empty($errors['nouveau_mot_de_passe'])): ?><span class="field-err"><?= e($errors['nouveau_mot_de_passe']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="pw-conf">Confirmation</label>
                <input type="password" id="pw-conf" name="confirmation" class="input" minlength="8" required>
                <?php if (!empty($errors['confirmation'])): ?><span class="field-err"><?= e($errors['confirmation']) ?></span><?php endif; ?>
            </div>
            <div class="field full">
                <button type="submit" class="btn pri">Mettre à jour le mot de passe</button>
            </div>
        </div>
    </form>
</div>
