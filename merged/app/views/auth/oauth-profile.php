<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$old = $old ?? [];
$errors = $errors ?? [];
$oldVal = static fn(string $key): string => $escape((string) ($old[$key] ?? ''));
$errVal = static fn(string $key): string => $escape((string) ($errors[$key] ?? ''));
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Compléter le profil - The MediX</title>
  <script src="<?= BASE_URL ?>/js/dashboard-theme-init.js"></script>
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/dashboard-ui.css">
</head>
<body>
<?php require ROOT . '/app/views/dashboard/icons.php'; ?>
<main class="auth-bg">
  <section class="glass wide">
    <div class="auth-head">
      <img class="auth-logo" src="<?= BASE_URL ?>/img/medix-login.png" alt="The MediX">
      <h1>Compléter votre profil patient</h1>
      <p>Ces informations sont nécessaires pour préparer vos espaces MediX. Elles ne seront pas remplacées par des données fictives.</p>
    </div>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert err" role="alert"><?= $errVal('general') ?></div>
    <?php endif; ?>

    <form id="oauthProfileForm" method="POST" action="index.php?page=oauthprofile&amp;action=complete" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
      <div class="form-grid">
        <div class="field">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= $oldVal('prenom') ?>">
          <small class="err-msg" data-for="prenom"><?= $errVal('prenom') ?></small>
        </div>
        <div class="field">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= $oldVal('nom') ?>">
          <small class="err-msg" data-for="nom"><?= $errVal('nom') ?></small>
        </div>
        <div class="field">
          <label for="date_naissance">Date de naissance</label>
          <input type="date" id="date_naissance" name="date_naissance" value="<?= $oldVal('date_naissance') ?>">
          <small class="err-msg" data-for="date_naissance"><?= $errVal('date_naissance') ?></small>
        </div>
        <div class="field">
          <label for="genre">Genre</label>
          <select id="genre" name="genre">
            <option value="">Choisir</option>
            <option value="homme" <?= ($old['genre'] ?? '') === 'homme' ? 'selected' : '' ?>>Homme</option>
            <option value="femme" <?= ($old['genre'] ?? '') === 'femme' ? 'selected' : '' ?>>Femme</option>
          </select>
          <small class="err-msg" data-for="genre"><?= $errVal('genre') ?></small>
        </div>
        <div class="field">
          <label for="telephone">Téléphone</label>
          <input type="tel" id="telephone" name="telephone" placeholder="12345678 ou +21612345678" value="<?= $oldVal('telephone') ?>">
          <small class="err-msg" data-for="telephone"><?= $errVal('telephone') ?></small>
        </div>
        <div class="field full">
          <label for="hebergement">Lieu d'hébergement (facultatif)</label>
          <input type="text" id="hebergement" name="hebergement" value="<?= $oldVal('hebergement') ?>">
          <small class="err-msg" data-for="hebergement"><?= $errVal('hebergement') ?></small>
        </div>
      </div>
      <button class="btn pri" style="width:100%;margin-top:.75rem" type="submit">Continuer vers mes applications</button>
    </form>

    <p class="muted" style="text-align:center;margin-top:1rem">
      <a href="index.php?page=logout">Se déconnecter</a>
    </p>
  </section>
</main>
<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/auth-forms.js" defer></script>
</body>
</html>
