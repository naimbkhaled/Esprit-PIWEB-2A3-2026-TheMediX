<?php
/**
 * views/register.php
 * Expects: $errors (array), $old (array), $csrfToken (string)
 */
$old = $old ?? [];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Inscription - The MediX</title>

    <script src="<?= BASE_URL ?>/js/naim_doissier_medicale/theme-toggle.js?v=3"></script>
    <link href="<?= BASE_URL ?>/fonts/naim_doissier_medicale/feather/feather.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/simplebar/dist/simplebar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/theme.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/nebula.css?v=3">
</head>
<body>
<div class="auth-theme-wrap">
  <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
    <i class="bi bi-moon m"></i>
    <i class="bi bi-sun s"></i>
  </button>
</div>
<main>
  <section class="container d-flex flex-column vh-100">
    <div class="row align-items-center justify-content-center g-0 h-lg-100 py-8">
      <div class="col-lg-5 col-md-8 py-8 py-xl-0">
        <div class="card shadow">
          <div class="card-body p-6 d-flex flex-column gap-4">

            <div class="d-flex flex-column gap-1">
              <div class="d-flex align-items-center gap-2 mb-2">
                <span class="logo"><i class="bi bi-heart-pulse-fill"></i></span>
                <span class="fw-bold fs-5">The MediX <small class="fw-medium">Santé</small></span>
              </div>
              <h1 class="mb-0 fw-bold">Inscription</h1>
              <span>
                Vous avez déjà un compte ?
                <a href="index.php?page=naim_doissier_medicale&action=login" class="ms-1">Se connecter</a>
              </span>
            </div>

            <!-- Erreurs -->
            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger mb-0">
                <?php foreach ($errors as $error): ?>
                  <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Formulaire -->
            <form method="POST" action="index.php?page=naim_doissier_medicale&action=register">
              <input type="hidden" name="csrf_token"
                     value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

              <div class="mb-3">
                <label for="username" class="form-label">Nom d'utilisateur</label>
                <input type="text" id="username" class="form-control" name="username"
                       placeholder="Nom d'utilisateur"
                       value="<?= htmlspecialchars($old['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
              </div>

              <div class="mb-3">
                <label for="email" class="form-label">Adresse e-mail</label>
                <input type="text" id="email" class="form-control" name="email"
                       placeholder="exemple@domaine.com" autocomplete="email"
                       value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
              </div>

              <div class="mb-3">
                <label for="password" class="form-label">Mot de passe (8 caractères min.)</label>
                <input type="password" id="password" class="form-control" name="password"
                       placeholder="**************" autocomplete="new-password" />
              </div>

              <div class="mb-3">
                <label for="password_confirm" class="form-label">Confirmer le mot de passe</label>
                <input type="password" id="password_confirm" class="form-control" name="password_confirm"
                       placeholder="**************" autocomplete="new-password" />
              </div>

              <div class="d-grid">
                <button type="submit" class="btn btn-primary">Créer un compte</button>
              </div>
            </form>

          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/@popperjs/core/dist/umd/popper.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/simplebar/dist/simplebar.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/theme.min.js"></script>
</body>
</html>
