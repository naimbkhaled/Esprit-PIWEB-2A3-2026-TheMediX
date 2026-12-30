<?php
/** Expects: $errors (array), $csrfToken (string), $sent (bool) */
ob_start();
?>
<div class="container">
    <h1>Mot de passe oublié</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($sent)): ?>
        <div class="alert alert-success">
            Si cette adresse e-mail correspond à un compte, un lien de réinitialisation vient d'être envoyé.
        </div>
    <?php else: ?>
        <form method="POST" action="index.php?page=naim_doissier_medicale&action=forgot">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label for="email">Adresse e-mail</label>
            <input type="text" id="email" name="email" autocomplete="email" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Envoyer le lien de réinitialisation</button>
        </form>
    <?php endif; ?>

    <div class="switch-link"><a href="index.php?page=naim_doissier_medicale&action=login">Retour à la connexion</a></div>
</div>
<?php
$content = ob_get_clean();
$title = 'Mot de passe oublié - The MediX';
require __DIR__ . '/layout.php';
