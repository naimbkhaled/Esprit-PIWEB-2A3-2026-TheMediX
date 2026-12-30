<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié - The MediX</title>
  <script src="<?= BASE_URL ?>/js/dashboard-theme-init.js"></script>
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/dashboard-ui.css">
</head>
<body>
<?php require ROOT . '/app/views/dashboard/icons.php'; ?>
<div class="auth-top">
  <button type="button" class="theme-btn" id="themeToggle" aria-pressed="false" aria-label="Changer de thème">
    <svg class="ico" width="15" height="15" aria-hidden="true"><use href="#i-moon"></use></svg>
    <span data-theme-label>Sombre</span>
  </button>
</div>
<main class="auth-bg">
  <section class="glass">
    <div class="auth-head">
      <img class="auth-logo" src="<?= BASE_URL ?>/img/medix-login.png" alt="The MediX">
      <h1>Mot de passe oublié</h1>
      <p>Recevez un lien de réinitialisation par e-mail</p>
    </div>
    <?php if ($sent): ?>
      <div class="alert ok" role="status">
        Si un compte actif correspond à cette adresse, les instructions de réinitialisation ont été envoyées.
      </div>
    <?php else: ?>
      <?php if (!empty($errors)): ?>
        <div class="alert err" role="alert">
          <?php foreach ($errors as $error): ?>
            <div><?= $escape((string) $error) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form id="forgotForm" method="POST" action="index.php?page=forgot&amp;action=forgot" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
        <div class="field">
          <label for="email">Adresse e-mail</label>
          <input type="text" id="email" name="email" placeholder="exemple@domaine.fr"
                 autocomplete="email">
          <small class="err-msg" data-for="email"></small>
        </div>
        <button class="btn pri" style="width:100%" type="submit">Envoyer le lien</button>
      </form>
    <?php endif; ?>
    <p style="text-align:center;margin-top:1.15rem">
      <a href="index.php?page=login">Retour à la connexion</a>
    </p>
  </section>
</main>
<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/auth-forms.js" defer></script>
</body>
</html>
