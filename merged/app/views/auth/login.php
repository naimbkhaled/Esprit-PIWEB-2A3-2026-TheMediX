<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion - The MediX</title>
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
      <h1>Bienvenue</h1>
      <p>Connectez-vous à votre espace santé MediX</p>
    </div>
    <?php if (!empty($_GET['registered'])): ?>
      <div class="alert ok" role="status">Votre compte a été créé. Vous pouvez vous connecter.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['reset'])): ?>
      <div class="alert ok" role="status">Votre mot de passe a été modifié. Vous pouvez vous connecter.</div>
    <?php endif; ?>
    <?php if (!empty($_GET['expired'])): ?>
      <div class="alert warn" role="status">Votre session a expiré. Veuillez vous reconnecter.</div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
      <div class="alert err" role="alert">
        <?php foreach ($errors as $error): ?>
          <div><?= $escape((string) $error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <form id="loginForm" method="POST" action="index.php?page=login&amp;action=login" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="text" id="email" name="email" placeholder="exemple@domaine.fr"
               autocomplete="email"
               value="<?= $escape((string) ($old['email'] ?? '')) ?>">
        <small class="err-msg" data-for="email"></small>
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" placeholder="••••••••"
               autocomplete="current-password">
        <small class="err-msg" data-for="password"></small>
      </div>
      <div style="display:flex;justify-content:flex-end;margin:-.35rem 0 1rem;font-size:.85rem">
        <a href="index.php?page=forgot">Mot de passe oublié ?</a>
      </div>
      <button class="btn pri" style="width:100%" type="submit">Se connecter</button>
    </form>
    <?php require ROOT . '/app/views/auth/social.php'; ?>
    <p class="muted" style="text-align:center;margin-top:1.15rem">
      Pas encore de compte ? <a href="index.php?page=register">Créer un compte</a>
    </p>
  </section>
</main>
<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/auth-forms.js" defer></script>
</body>
</html>
