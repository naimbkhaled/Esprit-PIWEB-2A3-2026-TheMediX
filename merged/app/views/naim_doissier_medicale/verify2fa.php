<?php
/** Expects: $errors (array), $csrfToken (string) */
ob_start();
?>
<div class="container">
    <h1>Vérification à deux facteurs</h1>
    <p>Saisissez le code à 6 chiffres généré par votre application d'authentification.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?page=naim_doissier_medicale&action=verify2fa">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <label for="code">Code de vérification</label>
        <input type="text" id="code" name="code" inputmode="numeric"
               autocomplete="one-time-code" autofocus>
        <button type="submit">Vérifier</button>
    </form>

    <div class="switch-link"><a href="index.php?page=naim_doissier_medicale&action=logout">Annuler</a></div>
</div>
<?php
$content = ob_get_clean();
$title = 'Vérification - The MediX';
require __DIR__ . '/layout.php';
