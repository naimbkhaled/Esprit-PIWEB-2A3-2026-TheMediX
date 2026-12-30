<?php
require_once __DIR__ . '/partials/ui.php'; require_once __DIR__ . '/partials/charts.php';
$title = 'Statistiques'; $tauxRetard = $kpi['total'] ? (int) round(100 * $kpi['retard'] / $kpi['total']) : 0;
$sevs = fn($d) => $d > 14 ? ['bad', 'Critique'] : ($d > 7 ? ['warn', 'Élevé'] : ['prog', 'Modéré']);
?>
<div class="g">
    <div class="c12 kpis4">
        <?= kpi('users', 'Patients', $kpi['patients'], 'inscrits') ?><?= kpi('book', 'Carnets', $kpi['carnets'], 'actifs') ?>
        <?= kpi('syringe', 'Vaccinations', $kpi['total'], $kpi['next7'] . ' cette semaine', 'ok') ?><?= kpi('alert', 'Taux de retard', $tauxRetard . '%', $kpi['retard'] . ' à relancer', 'bad') ?>
    </div>
    <section class="card c8">
        <div class="card-h"><h2>Tendance · vaccinations par semaine</h2><div class="legend"><span><i class="dot l1"></i>Planifiées</span><span><i class="dot l2"></i>Effectuées</span></div></div>
        <?= lineChart($weekly) ?>
    </section>
    <section class="card c4 center"><div class="card-h"><h2>Taux d'achèvement</h2></div>
        <div class="rg xl"><?= ring($kpi['pct'], 'effectuées') ?></div>
        <div class="split"><div><b><?= $kpi['fait'] ?></b><small>effectuées</small></div><div><b><?= $kpi['prog'] ?></b><small>programmées</small></div><div><b class="redtx"><?= $kpi['retard'] ?></b><small>en retard</small></div></div>
    </section>
    <section class="card c5"><div class="card-h"><h2>Vaccins les plus fréquents</h2><div class="legend"><span><i class="dot b1"></i>Total</span><span><i class="dot b2"></i>Effectués</span></div></div><?= pillBars($top) ?></section>
    <section class="card c3 center"><div class="card-h"><h2>Répartition</h2></div>
        <div class="rg xl"><?= donut([['Effectuées', $kpi['fait'], 'sg-ok'], ['Programmées', $kpi['prog'], 'sg-p'], ['En retard', $kpi['retard'], 'sg-bad']], $kpi['total']) ?></div>
        <ul class="leg"><li><i class="dotc sg-ok"></i>Effectuées <b><?= $kpi['fait'] ?></b></li><li><i class="dotc sg-p"></i>Programmées <b><?= $kpi['prog'] ?></b></li><li><i class="dotc sg-bad"></i>En retard <b><?= $kpi['retard'] ?></b></li></ul></section>
    <section class="card c4"><div class="card-h"><h2>Agenda · 7 jours</h2></div><?php require __DIR__ . '/partials/agenda.php'; ?></section>
    <section class="card c12"><div class="card-h"><h2>Retards à traiter</h2><a class="lnk" href="index.php?page=thamer_vaccination&space=admin&amp;tache_page=vaccinations&amp;statut=retard">Tout voir <?= icon('arrow') ?></a></div>
        <div class="tw"><table class="tbl"><thead><tr><th>Priorité</th><th>Patient</th><th>Vaccin</th><th>Retard</th><th class="r">Action</th></tr></thead><tbody>
        <?php foreach ($late as $l): [$c, $lab] = $sevs($l['days']); ?>
            <tr><td><span class="chip <?= $c ?>"><i></i><?= $lab ?></span></td><td><span class="who"><?= av($l['pname']) ?><b><?= h($l['pname']) ?></b></span></td>
                <td><?= h($l['vaccin']) ?> <small>dose <?= (int) $l['dose'] ?></small></td><td><b><?= (int) $l['days'] ?></b> jours</td>
                <td class="r"><?= !$l['relance'] ? '<form method="post" action="' . h($here) . '" class="inline">' . csrf() . '<input type="hidden" name="action" value="relance"><input type="hidden" name="id" value="' . $l['id'] . '"><input type="hidden" name="back" value="' . h($here) . '"><button class="btn sm">' . icon('bell') . 'Relancer</button></form>' : '<span class="chip warn"><i></i>Rappel envoyé</span>' ?></td></tr>
        <?php endforeach; if (!$late) echo '<tr><td colspan="5" class="empty">Aucun retard 🎉</td></tr>'; ?></tbody></table></div></section>
</div>
