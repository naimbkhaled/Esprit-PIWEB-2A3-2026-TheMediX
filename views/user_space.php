<?php
/**
* views/user_space.php
* Expects: $user (UserModel)
*/
ob_start();
?>
<div class="container wide">
<h1>Bienvenue, <?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></h1>
<p><span class="badge badge-user">Rôle : Patient</span></p>
<table>
<tr><th>ID</th><td><?= $user->getId() ?></td></tr>
<tr><th>Nom d'utilisateur</th><td><?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></td></tr>
<tr><th>Adresse e-mail</th><td><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></td></tr>
<tr><th>Membre depuis</th><td><?= htmlspecialchars($user->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td></tr>
</table>
<p style="margin-top:20px; color:var(--mu); font-size:14px;">
Ceci est votre espace personnel (frontoffice). Accédez à votre dossier médical ou gérez la sécurité de votre compte ci-dessous.
</p>
<div class="quick-links">
  <a class="btn btn-primary" href="index.php?action=dossier"><i class="bi bi-journal-medical"></i> Mon dossier médical</a>
  <a class="btn btn-outline-primary" href="index.php?action=antecedents"><i class="bi bi-clock-history"></i> Mes antécédents</a>
  <a class="btn btn-outline-secondary" href="index.php?action=2fa"><i class="bi bi-shield-lock"></i> Authentification 2FA</a>
  <a class="btn btn-outline-danger" href="index.php?action=deactivate"><i class="bi bi-person-slash"></i> Désactiver mon compte</a>
</div>
</div>
<?php
$content = ob_get_clean();
$title = 'Mon espace - The MediX';
require __DIR__ . '/layout.php';
