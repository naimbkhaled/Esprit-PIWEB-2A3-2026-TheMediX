<?php
/** Expects: $errors (array), $csrfToken (string), $token (string), $validToken (bool) */
ob_start();
?>
<div class="container">
    <h1>Choisir un nouveau mot de passe</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($validToken): ?>
        <form method="POST" action="index.php?page=naim_doissier_medicale&action=reset">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

            <label for="password">Nouveau mot de passe (8 caractères min.)</label>
            <input type="password" id="password" name="password" autocomplete="new-password">

            <label for="password_confirm">Confirmer le mot de passe</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">

            <button type="submit">Changer le mot de passe</button>
        </form>
    <?php else: ?>
        <div class="alert alert-error">Ce lien est invalide ou a expiré.</div>
        <div class="switch-link"><a href="index.php?page=naim_doissier_medicale&action=forgot">Demander un nouveau lien</a></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Réinitialiser le mot de passe - The MediX';
require __DIR__ . '/layout.php';
