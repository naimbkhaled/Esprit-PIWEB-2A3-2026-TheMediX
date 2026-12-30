<?php
$title = 'Toutes les vaccinations'; $opt = fn($n, $v, $l) => '<option value="' . $v . '"' . (($_GET[$n] ?? '') === $v ? ' selected' : '') . '>' . $l . '</option>';
?>
<form class="filters" method="get" action="index.php">
    <input type="hidden" name="page" value="thamer_vaccination"><input type="hidden" name="space" value="<?= $space ?>"><input type="hidden" name="tache_page" value="vaccinations">
    <input type="text" name="q" placeholder="Patient ou vaccin…" value="<?= h($q) ?>">
    <select name="statut"><?= $opt('statut', '', 'Tous les statuts') . $opt('statut', 'fait', 'Effectuées') . $opt('statut', 'prog', 'Programmées') . $opt('statut', 'retard', 'En retard') ?></select>
    <select name="tri"><?= $opt('tri', 'desc', 'Date ↓ (récentes)') . $opt('tri', 'asc', 'Date ↑ (anciennes)') ?></select>
    <button class="btn pri">Filtrer</button>
    <?php if ($space === 'doctor'): ?><button type="button" class="btn" data-open="dlg-vac"><?= icon('plus') ?>Ajouter</button><?php endif; ?>
</form>
<section class="card"><div class="card-h"><h2><?= count($rows) ?> vaccination<?= count($rows) > 1 ? 's' : '' ?></h2></div><?php require __DIR__ . '/partials/vac_table.php'; ?></section>
