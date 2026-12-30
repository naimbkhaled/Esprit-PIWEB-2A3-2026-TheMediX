<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$old = $old ?? [];
$errors = $errors ?? [];
$oldVal = static fn(string $key): string => $escape((string) ($old[$key] ?? ''));
$errVal = static fn(string $key): string => $escape((string) ($errors[$key] ?? ''));
$role = ($old['role'] ?? 'client') === 'medecin' ? 'medecin' : 'client';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Créer un compte - The MediX</title>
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
  <section class="glass wide">
    <div class="auth-head">
      <img class="auth-logo" src="<?= BASE_URL ?>/img/medix-login.png" alt="The MediX">
      <h1>Créer votre compte</h1>
      <p>Rejoignez The MediX en tant que patient ou professionnel de santé</p>
    </div>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert err" role="alert"><?= $errVal('general') ?></div>
    <?php endif; ?>

    <form id="regForm" method="POST" action="index.php?page=register&amp;action=register" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

      <div class="role-pick" style="display:flex;gap:.75rem;margin-bottom:.75rem;flex-wrap:wrap">
        <label class="btn" style="flex:1;justify-content:flex-start">
          <input type="radio" name="role" value="client" <?= $role === 'client' ? 'checked' : '' ?>> Client / Patient
        </label>
        <label class="btn" style="flex:1;justify-content:flex-start">
          <input type="radio" name="role" value="medecin" <?= $role === 'medecin' ? 'checked' : '' ?>> Médecin
        </label>
      </div>
      <small class="err-msg" data-for="role"><?= $errVal('role') ?></small>

      <div class="form-grid" style="margin-top:.5rem">
        <div class="field">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= $oldVal('nom') ?>">
          <small class="err-msg" data-for="nom"><?= $errVal('nom') ?></small>
        </div>

        <div class="field">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= $oldVal('prenom') ?>">
          <small class="err-msg" data-for="prenom"><?= $errVal('prenom') ?></small>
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
          <label for="email">Adresse e-mail</label>
          <input type="email" id="email" name="email" autocomplete="email" value="<?= $oldVal('email') ?>">
          <small class="err-msg" data-for="email"><?= $errVal('email') ?></small>
        </div>

        <div class="field">
          <label for="telephone">Téléphone</label>
          <input type="tel" id="telephone" name="telephone" placeholder="12345678 ou +21612345678" value="<?= $oldVal('telephone') ?>">
          <small class="err-msg" data-for="telephone"><?= $errVal('telephone') ?></small>
        </div>

        <div class="field full">
          <label for="hebergement">Lieu d'hébergement / Cabinet (facultatif)</label>
          <input type="text" id="hebergement" name="hebergement" value="<?= $oldVal('hebergement') ?>">
          <small class="err-msg" data-for="hebergement"><?= $errVal('hebergement') ?></small>
        </div>
      </div>

      <fieldset id="doctorFields" class="box" <?= $role === 'medecin' ? '' : 'hidden' ?>>
        <legend>Informations professionnelles</legend>
        <div class="field">
          <label for="specialite">Spécialité</label>
          <input type="text" id="specialite" name="specialite" value="<?= $oldVal('specialite') ?>">
          <small class="err-msg" data-for="specialite"><?= $errVal('specialite') ?></small>
        </div>
        <div class="field">
          <label for="preuve_identite">Justificatif de médecin certifié (PDF, JPG, PNG – 5 Mo max)</label>
          <input type="file" id="preuve_identite" name="preuve_identite" accept=".pdf,.jpg,.jpeg,.png">
          <small class="err-msg" data-for="preuve_identite"><?= $errVal('preuve_identite') ?></small>
        </div>
      </fieldset>

      <div class="form-grid">
        <div class="field">
          <label for="password">Mot de passe (8 caractères minimum)</label>
          <input type="password" id="password" name="password" autocomplete="new-password">
          <small class="err-msg" data-for="password"><?= $errVal('password') ?></small>
        </div>
        <div class="field">
          <label for="password_confirm">Confirmer le mot de passe</label>
          <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password">
          <small class="err-msg" data-for="password_confirm"><?= $errVal('password_confirm') ?></small>
        </div>
      </div>

      <button class="btn pri" style="width:100%;margin-top:.5rem" type="submit">Créer mon compte</button>
    </form>

    <p class="muted" style="text-align:center;margin-top:1.15rem">
      Déjà inscrit ? <a href="index.php?page=login">Se connecter</a>
    </p>
  </section>
</main>
<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/auth-register.js" defer></script>
</body>
</html>
