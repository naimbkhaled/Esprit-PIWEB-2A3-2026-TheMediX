<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$masked = (string) ($info['masked_email'] ?? '');
$remaining = (int) ($info['remaining_sec'] ?? 300);
$cooldown = (int) ($info['cooldown_sec'] ?? 0);
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vérification en deux étapes - The MediX</title>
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
      <h1>Vérification en deux étapes</h1>
      <p>Saisissez le code à 6 chiffres envoyé à <strong><?= $escape($masked) ?></strong>.</p>
    </div>

    <?php if (!empty($infoMessage)): ?>
      <div class="alert ok" role="status"><?= $escape((string) $infoMessage) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
      <div class="alert err" role="alert">
        <?php foreach ($errors as $error): ?>
          <div><?= $escape((string) $error) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <p class="muted" style="text-align:center;margin-bottom:.75rem">
      Temps restant : <strong id="otpCountdown" data-seconds="<?= $remaining ?>">5:00</strong>
    </p>

    <form id="otpForm" method="POST" action="index.php?page=verify2fa&amp;action=verify2fa" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <input type="hidden" name="do" value="verify">
      <input type="hidden" name="code" id="fullCode" value="">

      <div class="otp-row" role="group" aria-label="Code à 6 chiffres">
        <input class="otp-box" type="text" inputmode="numeric" maxlength="1" autocomplete="one-time-code" aria-label="Chiffre 1" autofocus>
        <input class="otp-box" type="text" inputmode="numeric" maxlength="1" aria-label="Chiffre 2">
        <input class="otp-box" type="text" inputmode="numeric" maxlength="1" aria-label="Chiffre 3">
        <input class="otp-box" type="text" inputmode="numeric" maxlength="1" aria-label="Chiffre 4">
        <input class="otp-box" type="text" inputmode="numeric" maxlength="1" aria-label="Chiffre 5">
        <input class="otp-box" type="text" inputmode="numeric" maxlength="1" aria-label="Chiffre 6">
      </div>

      <button class="btn pri" style="width:100%" type="submit">Vérifier</button>
    </form>

    <div style="display:flex;flex-direction:column;gap:.55rem;margin-top:.9rem">
      <form method="POST" action="index.php?page=verify2fa&amp;action=verify2fa">
        <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
        <input type="hidden" name="do" value="resend">
        <button id="resendBtn" class="btn" style="width:100%" type="submit"
                data-cooldown="<?= $cooldown ?>" data-label="Renvoyer le code">
          Renvoyer le code
        </button>
      </form>

      <a class="btn bad" style="width:100%" href="index.php?page=logout">Annuler</a>
    </div>
  </section>
</main>
<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/auth-2fa.js" defer></script>
</body>
</html>
