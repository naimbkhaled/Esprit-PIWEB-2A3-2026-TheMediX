<?php
$roleLabels = [
    'admin' => 'Administrateur',
    'doctor' => 'Médecin',
    'patient' => 'Patient',
];
$roleLabel = $roleLabels[$userRole] ?? ucfirst($userRole);
$roleClass = $userRole === 'admin' ? 'bad' : 'prog';
$taskDescriptions = [
    'abdo_article' => 'Articles médicaux publiés et outils adaptés à votre rôle.',
    'gabsi_community_and_forum' => 'Groupes de soutien, publications et modération.',
    'mezen_rendez_vous' => 'Gestion des rendez-vous, fiches et ordonnances.',
    'naim_doissier_medicale' => 'Dossier médical, antécédents et sécurité 2FA.',
    'ramez_glycimie' => 'Carnets glycémiques et mesures quotidiennes.',
    'thamer_vaccination' => 'Carnets de vaccination, rappels et statistiques.',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Applications · The MediX</title>
  <script src="js/dashboard-theme-init.js"></script>
  <link rel="stylesheet" href="css/dashboard-ui.css">
  <?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>
<?php require __DIR__ . '/icons.php'; ?>
<div class="mx-shell">
  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="app-main">
    <header class="topbar">
      <div class="topbar-left">
        <h1 class="topbar-title">Applications</h1>
      </div>
      <div class="topbar-right">
        <span class="chip <?= $roleClass ?>"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
        <button type="button" class="theme-btn" id="themeToggle" aria-pressed="false" aria-label="Changer de thème">
          <svg class="ico" width="15" height="15" aria-hidden="true"><use href="#i-moon"></use></svg>
          <span data-theme-label>Sombre</span>
        </button>
        <details class="profile-menu">
          <summary class="profile-trigger" aria-label="Menu du profil"><?= htmlspecialchars(strtoupper(substr($userName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></summary>
          <div class="profile-dropdown">
            <div class="profile-head">
              <strong><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></strong>
              <span><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <a href="index.php?page=logout" class="danger">Déconnexion</a>
          </div>
        </details>
      </div>
    </header>
    <main class="page-wrap">
      <section class="card">
        <div class="card-head">
          <div>
            <span class="eyebrow">The MediX Santé</span>
            <h2>Bienvenue, <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></h2>
          </div>
          <span class="chip <?= $roleClass ?>"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <p class="muted">
          <?= count($tasks) ?> application(s) sont disponibles pour votre rôle. Sélectionnez un espace ci-dessous ou via la barre latérale.
        </p>
      </section>

      <section class="grid-3">
        <?php foreach ($tasks as $task): ?>
          <a class="hub-card" href="<?= htmlspecialchars($task['url'], ENT_QUOTES, 'UTF-8') ?>">
            <span class="eyebrow"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
            <h3 style="font-size:1.05rem;font-weight:700;display:flex;align-items:center;gap:.5rem;">
              <svg class="ico" width="18" height="18" aria-hidden="true"><use href="#i-<?= htmlspecialchars($task['icon'], ENT_QUOTES, 'UTF-8') ?>"></use></svg>
              <span><?= htmlspecialchars($task['label'], ENT_QUOTES, 'UTF-8') ?></span>
            </h3>
            <p class="muted"><?= htmlspecialchars($taskDescriptions[$task['task']] ?? 'Accéder à cet espace.', ENT_QUOTES, 'UTF-8') ?></p>
          </a>
        <?php endforeach; ?>
      </section>
    </main>
    <footer class="app-footer">
      <span>The MediX Santé</span>
      <span>Les espaces affichés sont adaptés à votre rôle.</span>
    </footer>
  </div>
</div>
<script src="js/dashboard-ui.js" defer></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
