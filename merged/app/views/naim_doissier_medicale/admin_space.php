<?php
/**
* views/admin_space.php
* Expects: $user (NaimUserModel), $allUsers (NaimUserModel[]), $totalUsers (int),
* $totalAdmins (int), $totalRegular (int)
*/
ob_start();
?>
<div class="stats-grid">
<div class="stat-card">
<div class="label">Total des comptes</div>
<div class="value"><?= $totalUsers ?></div>
</div>
<div class="stat-card">
<div class="label">Patients</div>
<div class="value accent"><?= $totalRegular ?></div>
</div>
<div class="stat-card">
<div class="label">Administrateurs</div>
<div class="value red"><?= $totalAdmins ?></div>
</div>
</div>
<div class="card">
<h2>Tous les utilisateurs</h2>
<table>
<thead>
<tr>
<th>ID</th>
<th>Nom d'utilisateur</th>
<th>Adresse e-mail</th>
<th>Rôle</th>
<th>Créé le</th>
</tr>
</thead>
<tbody>
<?php foreach ($allUsers as $u): /** @var NaimUserModel $u */ ?>
<tr>
<td><?= $u->getId() ?></td>
<td><?= htmlspecialchars($u->getUsername(), ENT_QUOTES, 'UTF-8') ?></td>
<td><?= htmlspecialchars($u->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
<td>
<span class="badge <?= $u->getRole() === 'admin' ? 'badge-admin' : 'badge-user' ?>">
<?= htmlspecialchars($u->getRole(), ENT_QUOTES, 'UTF-8') ?>
</span>
</td>
<td><?= htmlspecialchars($u->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php
$content = ob_get_clean();
$title = 'Tableau de bord';
$activePage = 'dashboard';
require __DIR__ . '/layout_admin.php';
