<?php
/**
* views/layout.php
* Mise en page HTML globale pour le FRONTOFFICE
* Expects: $title (string), $content (string, already generated/escaped)
*/
$role = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($title ?? 'The MediX', ENT_QUOTES, 'UTF-8') ?></title>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/theme-toggle.js?v=3"></script>
<link href="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
<link rel="stylesheet" href="<?= BASE_URL ?>/css/naim_doissier_medicale/nebula.css?v=3">
<?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
<style>
nav.topnav {
  position: sticky;
  top: 0;
  z-index: 30;
  background: color-mix(in oklab, var(--bg2) 82%, transparent);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  border-bottom: 1px solid var(--bd);
  padding: .9rem 2rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}
nav.topnav .brand {
  display: flex;
  align-items: center;
  gap: .65rem;
  font-weight: 700;
  font-size: 1.15rem;
  letter-spacing: -.02em;
  color: var(--fg);
}
nav.topnav .links {
  display: flex;
  align-items: center;
  gap: .5rem;
  flex-wrap: wrap;
}
nav.topnav .links a {
  text-decoration: none;
  color: var(--mu);
  font-size: 13px;
  font-weight: 600;
  padding: .5rem .9rem;
  border-radius: 12px;
  transition: .15s;
}
nav.topnav .links a:hover {
  background: color-mix(in oklab, var(--p) 8%, transparent);
  color: var(--fg);
}
nav.topnav .links a.btn-primary {
  background: linear-gradient(135deg, var(--p), var(--p2));
  color: #fff !important;
  box-shadow: 0 10px 22px -10px var(--p);
}
.container {
  max-width: 480px;
  margin: 56px auto;
  background: var(--card);
  border: 1px solid var(--bd);
  border-radius: 20px;
  padding: 2rem;
  box-shadow: var(--sh);
  animation: up .45s both;
}
.container.wide { max-width: 820px; }
h1 { font-size: 1.35rem; margin: 0 0 1rem; font-weight: 700; }
label { display: block; font-size: 13px; font-weight: 500; color: var(--mu); margin: 14px 0 6px; }
input[type=text], input[type=email], input[type=password], input[type=date], select, textarea.field {
  width: 100%;
  padding: .6rem .85rem;
  border: 1px solid var(--bd);
  border-radius: 12px;
  background: var(--card);
  color: var(--fg);
  font-size: 14px;
  font-family: inherit;
  outline: none;
  transition: border-color .15s, box-shadow .15s;
}
input:focus, select:focus, textarea.field:focus {
  border-color: var(--p);
  box-shadow: 0 0 0 3px color-mix(in oklab, var(--p) 18%, transparent);
}
form button[type=submit] {
  margin-top: 20px;
  width: 100%;
  padding: .65rem 1rem;
  border: 0;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
  color: #fff;
  background: linear-gradient(135deg, var(--p), var(--p2));
  box-shadow: 0 10px 22px -10px var(--p);
  cursor: pointer;
  transition: .15s;
}
form button[type=submit]:hover {
  transform: translateY(-1px);
  opacity: .96;
}
.alert {
  padding: 12px 14px;
  border-radius: 14px;
  font-size: 13px;
  margin-bottom: 16px;
  border: 1px solid var(--bd);
}
.alert-error {
  background: color-mix(in oklab, var(--bad) 12%, var(--card));
  color: var(--bad);
  border-color: color-mix(in oklab, var(--bad) 30%, var(--bd));
}
.alert-success {
  background: color-mix(in oklab, var(--ok) 13%, var(--card));
  color: var(--ok);
  border-color: color-mix(in oklab, var(--ok) 30%, var(--bd));
}
.switch-link { text-align: center; margin-top: 18px; font-size: 13px; color: var(--mu); }
.switch-link a { color: var(--p2); font-weight: 600; text-decoration: none; }
html.d .switch-link a { color: var(--p); }
.badge-admin { background: color-mix(in oklab, var(--bad) 13%, transparent); color: var(--bad); }
.badge-user { background: color-mix(in oklab, var(--p2) 14%, transparent); color: var(--p2); }
html.d .badge-user { color: var(--p); }
table { width: 100%; border-collapse: collapse; margin-top: 20px; }
th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--bd); font-size: 14px; }
th { color: var(--mu); font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
.quick-links { display: flex; flex-wrap: wrap; gap: .65rem; margin-top: 1.5rem; }
</style>
</head>
<body>
<?php $mxAuth = class_exists('MergedAuth') && MergedAuth::isAuthenticated(); ?>
<?php if ($mxAuth): ?>
<div class="mx-shell">
<?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>
<div class="mx-main-wrap">
<?php endif; ?>
<nav class="topnav">
<a class="brand" href="index.php?page=naim_doissier_medicale&action=<?= !empty($_SESSION['user_id']) ? htmlspecialchars(NaimAuthController::homeAction(), ENT_QUOTES, 'UTF-8') : 'login' ?>">
  <span class="logo"><i class="bi bi-heart-pulse-fill"></i></span>The MediX
</a>
<div class="links">
<?php if (!empty($_SESSION['user_id'])): ?>
<?php if ($role === 'admin'): ?>
<a href="index.php?page=naim_doissier_medicale&action=admin_overview">Administration</a>
<?php elseif ($role === 'doctor'): ?>
<a href="index.php?page=naim_doissier_medicale&action=doctor">Espace médecin</a>
<?php else: ?>
<a href="index.php?page=naim_doissier_medicale&action=dashboard">Mon espace</a>
<a href="index.php?page=naim_doissier_medicale&action=dossier">Mon dossier</a>
<a href="index.php?page=naim_doissier_medicale&action=antecedents">Antécédents</a>
<?php endif; ?>
<a href="index.php?page=naim_doissier_medicale&action=logout" class="btn-primary">Déconnexion</a>
<?php else: ?>
<a href="index.php?page=naim_doissier_medicale&action=login">Connexion</a>
<a href="index.php?page=naim_doissier_medicale&action=register" class="btn-primary">Inscription</a>
<?php endif; ?>
<button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
  <i class="bi bi-moon m"></i>
  <i class="bi bi-sun s"></i>
</button>
</div>
</nav>
<?= $content ?>
<?php if ($mxAuth): ?>
</div>
</div>
<?php endif; ?>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/libs/sweetalert2/sweetalert2.all.min.js"></script>
<script src="<?= BASE_URL ?>/js/naim_doissier_medicale/medical.js?v=3"></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
