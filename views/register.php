<?php
/**
 * views/register.php  (Geeks UI design)
 * Expects: $errors (array), $old (array), $csrfToken (string)
 * Standalone page: it does NOT use layout.php
 */
$old = $old ?? [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Sign up - MyApp</title>

    <script src="assets/js/vendors/darkMode.js"></script>
    <link href="assets/fonts/feather/feather.css" rel="stylesheet" />
    <link href="assets/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link href="assets/libs/simplebar/dist/simplebar.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="assets/css/theme.min.css">
</head>
<body>
<main>
  <section class="container d-flex flex-column vh-100">
    <div class="row align-items-center justify-content-center g-0 h-lg-100 py-8">
      <div class="col-lg-5 col-md-8 py-8 py-xl-0">
        <div class="card shadow">
          <div class="card-body p-6 d-flex flex-column gap-4">

            <div class="d-flex flex-column gap-1">
              <h1 class="mb-0 fw-bold">Sign up</h1>
              <span>
                Already have an account?
                <a href="index.php?action=login" class="ms-1">Sign in</a>
              </span>
            </div>

            <!-- Errors -->
            <?php if (!empty($errors)): ?>
              <div class="alert alert-danger mb-0">
                <?php foreach ($errors as $error): ?>
                  <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" action="index.php?action=register">
              <input type="hidden" name="csrf_token"
                     value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

              <div class="mb-3">
                <label for="username" class="form-label">User Name</label>
                <input type="text" id="username" class="form-control" name="username"
                       placeholder="User Name" required
                       value="<?= htmlspecialchars($old['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
              </div>

              <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" class="form-control" name="email"
                       placeholder="Email address here" required autocomplete="email"
                       value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
              </div>

              <div class="mb-3">
                <label for="password" class="form-label">Password (min. 8 characters)</label>
                <input type="password" id="password" class="form-control" name="password"
                       placeholder="**************" required autocomplete="new-password" />
              </div>

              <div class="mb-3">
                <label for="password_confirm" class="form-label">Confirm password</label>
                <input type="password" id="password_confirm" class="form-control" name="password_confirm"
                       placeholder="**************" required autocomplete="new-password" />
              </div>

              <div class="d-grid">
                <button type="submit" class="btn btn-primary">Create Free Account</button>
              </div>
            </form>

          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<script src="assets/libs/@popperjs/core/dist/umd/popper.min.js"></script>
<script src="assets/libs/bootstrap/dist/js/bootstrap.min.js"></script>
<script src="assets/libs/simplebar/dist/simplebar.min.js"></script>
<script src="assets/js/theme.min.js"></script>
</body>
</html>