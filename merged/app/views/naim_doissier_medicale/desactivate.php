<?php
/**
 * views/desactivate.php
 * Expects: $errors (array), $csrfToken (string)
 */
ob_start();
?>
<div class="container">
    <h1>Désactiver mon compte</h1>
    <p>Votre compte sera désactivé et vous serez déconnecté. Vous ne pourrez plus vous connecter.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?page=naim_doissier_medicale&action=deactivate" class="js-confirm-delete"
          novalidate data-naim-validate="deactivate"
          data-title="Confirmation"
          data-text="Voulez-vous vraiment désactiver votre compte ?"
          data-confirm="Confirmer">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

        <label for="password">Confirmez votre mot de passe</label>
        <input type="password" id="password" name="password" autocomplete="current-password">

        <button type="submit">Désactiver mon compte</button>
    </form>

    <div class="switch-link"><a href="index.php?page=naim_doissier_medicale&action=dashboard">Annuler</a></div>
</div>
<?php
$content = ob_get_clean();
$title = 'Désactiver le compte - The MediX';
require __DIR__ . '/layout.php';
