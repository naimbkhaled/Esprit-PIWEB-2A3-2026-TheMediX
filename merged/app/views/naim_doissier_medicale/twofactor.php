<?php
/**
 * Expects: $errors, $csrfToken, $user (NaimUserModel), $secret (string|null), $otpauth (string|null)
 */
ob_start();
?>
<div class="container">
    <h1>Authentification à deux facteurs (2FA)</h1>

    <?php if (!empty($_GET['done'])): ?>
        <div class="alert alert-success">Paramètres mis à jour.</div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($user->isTwoFactorEnabled()): ?>
        <p><span class="badge badge-user">2FA activée</span></p>
        <form method="POST" action="index.php?page=naim_doissier_medicale&action=2fa">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="do" value="disable">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="current-password">
            <label for="code">Code à 6 chiffres actuel</label>
            <input type="text" id="code" name="code" inputmode="numeric">
            <button type="submit">Désactiver la 2FA</button>
        </form>
    <?php else: ?>
        <p>1. Ouvrez votre application d'authentification et ajoutez un compte <strong>manuellement</strong> avec cette clé :</p>
        <p><code><?= htmlspecialchars(implode(' ', str_split($secret, 4)), ENT_QUOTES, 'UTF-8') ?></code></p>
        <p style="font-size:12px">Type : basé sur le temps (TOTP). Lien : <?= htmlspecialchars($otpauth, ENT_QUOTES, 'UTF-8') ?></p>
        <p>2. Saisissez le code affiché par l'application pour confirmer :</p>
        <form method="POST" action="index.php?page=naim_doissier_medicale&action=2fa">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="do" value="enable">
            <label for="code">Code à 6 chiffres</label>
            <input type="text" id="code" name="code" inputmode="numeric">
            <button type="submit">Activer la 2FA</button>
        </form>
    <?php endif; ?>

    <div class="switch-link"><a href="index.php?page=naim_doissier_medicale&action=<?= htmlspecialchars(NaimAuthController::homeAction(), ENT_QUOTES, 'UTF-8') ?>">Retour</a></div>
</div>
<?php
$content = ob_get_clean();
$title = 'Double authentification - The MediX';
require __DIR__ . '/layout.php';
