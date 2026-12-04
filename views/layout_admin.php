<?php
/**
* views/layout_admin.php
* Espace BACKOFFICE dédié
* Expects: $title (string), $content (string), $activePage (string), $user (UserModel)
*/
$activePage = $activePage ?? 'dashboard';
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$username = (string) ($user->getUsername() ?? 'Admin');
$initials = strtoupper(mb_substr($username, 0, 2));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $e($title ?? 'Espace Admin') ?></title>
<script src="assets/js/theme-toggle.js?v=3"></script>
<link href="assets/libs/bootstrap-icons/font/bootstrap-icons.min.css" rel="stylesheet" />
<link rel="stylesheet" href="assets/css/nebula.css?v=3">
<style>
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.25rem;
}
.stat-card {
  background: var(--card);
  border: 1px solid var(--bd);
  border-radius: 20px;
  padding: 1.25rem;
  box-shadow: var(--sh);
}
.stat-card .label { font-size: 13px; color: var(--mu); }
.stat-card .value { font-size: 28px; font-weight: 700; margin-top: 6px; color: var(--fg); }
.stat-card .value.accent { color: var(--p2); }
html.d .stat-card .value.accent { color: var(--p); }
.stat-card .value.red { color: var(--bad); }
.card { padding: 1.25rem; }
.card h2 { font-size: 1rem; margin: 0 0 1rem; }
table { width: 100%; border-collapse: collapse; }
th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--bd); font-size: 14px; }
th { color: var(--mu); font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
tr:last-child td { border-bottom: none; }
.badge-admin { background: color-mix(in oklab, var(--bad) 13%, transparent); color: var(--bad); }
.badge-user { background: color-mix(in oklab, var(--p2) 14%, transparent); color: var(--p2); }
html.d .badge-user { color: var(--p); }
</style>
</head>
<body>
<div class="shell">
  <aside class="side">
    <a class="brand" href="index.php?action=admin_overview">
      <span class="logo"><i class="bi bi-heart-pulse-fill"></i></span>
      <span class="brand-text">The MediX <small>Admin</small></span>
    </a>
    <nav class="nav">
      <a href="index.php?action=admin_overview" class="<?= $activePage === 'dashboard' ? 'on' : '' ?>">
        <i class="bi bi-speedometer2"></i><span>Statistiques</span>
      </a>
      <a href="index.php?action=admin_users" class="<?= $activePage === 'users' ? 'on' : '' ?>">
        <i class="bi bi-people"></i><span>Utilisateurs</span>
      </a>
      <a href="index.php?action=admin_dossiers">
        <i class="bi bi-folder2-open"></i><span>Dossiers médicaux</span>
      </a>
    </nav>
    <div class="side-footer">
      <div class="who-meta" style="padding: 0 .5rem;">
        <div style="font-size:13px;font-weight:600;color:var(--fg)"><?= $e($username) ?></div>
        <small style="text-transform:uppercase;letter-spacing:.06em;font-size:11px">Administrateur</small>
      </div>
      <nav class="nav">
        <a href="index.php?action=logout">
          <i class="bi bi-box-arrow-right"></i><span>Déconnexion</span>
        </a>
      </nav>
    </div>
  </aside>

  <div class="wrap">
    <header class="top">
      <h1><?= $e($title ?? 'Espace Admin') ?></h1>
      <span class="chip retard">BACKOFFICE</span>
      <button class="ib" id="theme" type="button" title="Mode clair / sombre" aria-label="Mode clair / sombre">
        <i class="bi bi-moon m"></i>
        <i class="bi bi-sun s"></i>
      </button>
      <span class="me">
        <span class="av"><?= $e($initials) ?></span>
        <span><b><?= $e($username) ?></b><small>Administrateur</small></span>
      </span>
    </header>
    <main class="pg">
      <?= $content ?>
    </main>
  </div>
</div>
</body>
</html>
