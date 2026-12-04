<?php $title = 'Carnets de vaccination'; ?>
<div class="sub"><p><?= count($rows) ?> carnet<?= count($rows) > 1 ? 's' : '' ?><?= $q ? ' pour « ' . h($q) . ' »' : '' ?>. Ouvrez un carnet pour voir et gérer ses vaccinations.</p></div>
<div class="cards"><?php foreach ($rows as $r) require __DIR__ . '/partials/carnet_card.php'; ?>
<?php if (!$rows) echo '<div class="card empty">Aucun carnet trouvé.</div>'; ?></div>
