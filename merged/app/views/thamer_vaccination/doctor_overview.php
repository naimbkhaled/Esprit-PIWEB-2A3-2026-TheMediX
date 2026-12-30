<?php
require_once __DIR__ . '/partials/ui.php'; require_once __DIR__ . '/partials/charts.php';
$title = 'Bonjour, Dr. Ben Salah';
?>
<div class="g">
    <section class="card hero c5">
        <small class="eyebrow">Couverture vaccinale</small>
        <div class="hero-row"><b class="big"><?= $kpi['pct'] ?><sup>%</sup></b><div class="rg"><?= ring($kpi['pct']) ?></div></div>
        <p><b><?= $kpi['fait'] ?></b> vaccinations effectuées sur <?= $kpi['total'] ?>. <?= $kpi['retard'] ? '<b>' . $kpi['retard'] . ' en retard</b> à relancer.' : 'Aucun retard, bravo !' ?></p>
        <div class="meter"><i style="width:<?= $kpi['pct'] ?>%"></i></div><div class="meter-l"><span>Faible</span><span>Élevée</span></div>
    </section>
    <div class="c7 kpis">
        <?= kpi('users', 'Patients', $kpi['patients'], 'dans la base') ?>
        <?= kpi('book', 'Carnets', $kpi['carnets'], 'suivis') ?>
        <?= kpi('alert', 'En retard', $kpi['retard'], 'à relancer', 'bad') ?>
        <?= kpi('cal', '7 prochains jours', $kpi['next7'], 'vaccinations prévues', 'ok') ?>
    </div>
    <section class="card c8"><div class="card-h"><h2>Agenda de la semaine</h2><a class="lnk" href="index.php?page=thamer_vaccination&space=doctor&amp;tache_page=vaccinations&amp;statut=prog">Tout voir <?= icon('arrow') ?></a></div><?php require __DIR__ . '/partials/agenda.php'; ?></section>
    <section class="card c4"><div class="card-h"><h2>À relancer</h2></div>
        <ul class="list">
        <?php foreach ($late as $l): ?>
            <li><?= av($l['pname']) ?><div><b><?= h($l['pname']) ?></b><small><?= h($l['vaccin']) ?> · <?= (int) $l['days'] ?> j de retard</small></div>
                <?= !$l['relance'] ? act('relance', $l['id'], 'bell', 'Relancer', 'warn') : '<span class="chip warn"><i></i>Envoyé</span>' ?></li>
        <?php endforeach; if (!$late) echo '<li class="empty">Aucun retard 🎉</li>'; ?>
        </ul></section>
    <section class="c12"><div class="card-h"><h2>Derniers carnets</h2><a class="lnk" href="index.php?page=thamer_vaccination&space=doctor&amp;tache_page=carnets">Tous les carnets <?= icon('arrow') ?></a></div>
        <div class="cards"><?php foreach ($recent as $r) require __DIR__ . '/partials/carnet_card.php'; ?></div></section>
</div>
