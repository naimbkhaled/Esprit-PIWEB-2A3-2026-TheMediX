<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nouveau mot de passe - The MediX</title>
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
      <h1>Nouveau mot de passe</h1>
      <p>Choisissez un nouveau mot de passe pour votre compte</p>
    </div>
    <?php if (!empty($errors)): ?>
      <div class="alert err" role="alert">
        <?php foreach ($errors as $error): ?>
          <div><?= $escape((string) $error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($valid): ?>
      <form id="resetForm" method="POST" action="index.php?page=reset&amp;action=reset" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
        <input type="hidden" name="token" value="<?= $escape($token) ?>">
        <div class="field">
          <label for="password">Nouveau mot de passe</label>
          <input type="password" id="password" name="password" autocomplete="new-password">
          <small class="err-msg" data-for="password"></small>
        </div>
        <div class="field">
          <label for="password_confirm">Confirmer le mot de passe</label>
          <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
          <small class="err-msg" data-for="password_confirm"></small>
        </div>
        <button class="btn pri" style="width:100%" type="submit">Modifier le mot de passe</button>
      </form>
    <?php else: ?>
      <div class="alert err" role="alert">Ce lien est invalide ou a expiré. Faites une nouvelle demande.</div>
    <?php endif; ?>
    <p style="text-align:center;margin-top:1.15rem">
      <a href="index.php?page=forgot">Demander un nouveau lien</a>
    </p>
  </section>
</main>
<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/auth-forms.js" defer></script>
</body>
</html>
