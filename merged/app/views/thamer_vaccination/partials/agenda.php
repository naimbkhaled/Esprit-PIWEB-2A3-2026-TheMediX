<?php /* needs $agenda from StatsController::agenda() */ $dn = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam']; ?>
<div class="agenda">
<?php foreach ($agenda as $day): $today = date('Y-m-d', $day['ts']) === date('Y-m-d'); ?>
    <div class="ag-col <?= $today ? 'today' : '' ?>">
        <div class="ag-h"><small><?= $dn[date('w', $day['ts'])] ?></small><b><?= date('d', $day['ts']) ?></b></div>
        <?php foreach ($day['items'] as $it): ?>
            <div class="ag-chip <?= $it['fait'] ? 'fait' : 'prog' ?>" title="<?= h($it['pname'] . ' · ' . $it['vaccin']) ?>"><b><?= h($it['vaccin']) ?></b><span><?= h($it['pname']) ?></span></div>
        <?php endforeach; if (!$day['items']) echo '<div class="ag-empty">—</div>'; ?>
    </div>
<?php endforeach; ?>
</div>
