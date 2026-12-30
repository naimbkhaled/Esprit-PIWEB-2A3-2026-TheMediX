<div class="card-h">
    <div>
        <div class="eyebrow">Espace sécurisé</div>
        <h2>Connexion à Medix</h2>
    </div>
</div>

<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-error" role="alert"><?= mezen_rendez_vous_e($errors['general']) ?></div>
<?php endif; ?>

<form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('login_submit')) ?>" data-validate novalidate>
    <?= mezen_rendez_vous_csrfField() ?>
    <div class="form-grid">
        <div class="field full">
            <label for="login-email">Adresse e-mail</label>
            <input type="email" id="login-email" name="email" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'email')) ?>" required autocomplete="email" placeholder="exemple@medix.fr">
            <?php if (!empty($errors['email'])): ?>
                <span class="field-err"><?= mezen_rendez_vous_e($errors['email']) ?></span>
            <?php endif; ?>
        </div>
        <div class="field full">
            <label for="login-password">Mot de passe</label>
            <input type="password" id="login-password" name="mot_de_passe" class="input" required autocomplete="current-password" placeholder="Votre mot de passe">
            <?php if (!empty($errors['mot_de_passe'])): ?>
                <span class="field-err"><?= mezen_rendez_vous_e($errors['mot_de_passe']) ?></span>
            <?php endif; ?>
        </div>
        <div class="field full">
            <button type="submit" class="btn pri" style="width:100%;">Se connecter</button>
        </div>
    </div>
</form>

<p class="muted" style="margin-top:1.25rem; text-align:center; font-size:.9rem;">
    Vous n'avez pas encore de compte ?
    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('register')) ?>" style="color:var(--p); font-weight:600;">Créer un compte</a>
</p>
