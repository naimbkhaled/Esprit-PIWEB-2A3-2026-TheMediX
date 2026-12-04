<?php
require_once __DIR__ . '/partials/ui.php'; require_once __DIR__ . '/partials/charts.php';
$title = 'Mon carnet de vaccination'; $acts = false;
if (!$row): ?><div class="card empty">Aucun carnet pour ce patient.</div><?php return; endif;
$sh = $vc->shield($row['done'], $row['total'], $row['late']); $pct = $row['total'] ? (int) round(100 * $row['done'] / $row['total']) : 0;
$lateList = array_values(array_filter($list, fn($v) => $vc->statut($v) === 'retard'));
$next = null; foreach ($list as $v) if (!$v->getFait() && $vc->days($v) >= 0) { $next = $v; break; }
$reminders = array_values(array_filter($list, fn($v) => $v->getRelance() && !$v->getFait() && $vc->days($v) < 0));
?>
<?php foreach ($reminders as $v): $dl = -$vc->days($v); ?><div class="banner" data-swal-alert="Votre médecin vous rappelle : <?= h($v->getVaccin()) ?> (dose <?= (int) $v->getDose() ?>) est en retard de <?= $dl ?> jour<?= $dl > 1 ? 's' : '' ?>. Prenez rendez-vous."><?= icon('bell') ?><span><b>Votre médecin vous rappelle :</b> <?= h($v->getVaccin()) ?> (dose <?= (int) $v->getDose() ?>) est en retard de <?= $dl ?> jour<?= $dl > 1 ? 's' : '' ?>. Prenez rendez-vous.</span></div><?php endforeach; ?>
<div class="g">
    <section class="card hero <?= $lateList ? 'bad ' : '' ?>c7">
        <small class="eyebrow">Bonjour <?= h($row['prenom']) ?></small>
        <?php if ($lateList): $nLate = count($lateList); $fl = $lateList[0]; $dLate = -$vc->days($fl); ?>
            <div class="hero-row"><b class="big"><?= $nLate ?><sup>retard<?= $nLate > 1 ? 's' : '' ?></sup></b><div><h2>Action requise · vaccination<?= $nLate > 1 ? 's' : '' ?> en retard</h2><p>Plus urgent : <b><?= h($fl->getVaccin()) ?></b> · dose <?= (int) $fl->getDose() ?> · en retard de <?= $dLate ?> jour<?= $dLate > 1 ? 's' : '' ?><?= $next ? ' · prochaine prévue : <b>' . h($next->getVaccin()) . '</b> le ' . fdate($next->getDateVaccin()) : '' ?>.</p></div></div>
        <?php elseif ($next): $d = $vc->days($next); ?>
            <div class="hero-row"><b class="big"><?= $d ?><sup>j</sup></b><div><h2><?= $d === 0 ? 'vaccination prévue aujourd’hui' : 'avant votre prochaine dose' ?></h2><p><b><?= h($next->getVaccin()) ?></b> · dose <?= (int) $next->getDose() ?> · le <?= fdate($next->getDateVaccin()) ?></p></div></div>
        <?php elseif ($row['total'] == 0): ?>
            <div class="hero-row"><div><h2>Aucune vaccination enregistrée</h2><p>Aucune dose planifiée pour le moment.</p></div></div>
        <?php else: ?>
            <div class="hero-row"><div><h2>Vous êtes à jour</h2><p>Toutes vos vaccinations prévues ont été effectuées.</p></div></div>
        <?php endif; ?>
        <div class="meter"><i style="width:<?= $pct ?>%"></i></div><div class="meter-l"><span><?= $row['done'] ?> effectuées sur <?= $row['total'] ?></span><span><?= $pct ?>%</span></div>
    </section>
    <section class="card shieldcard c5 <?= $sh['cls'] ?>"><div class="rg xl"><?= ring($sh['score'], 'score') ?></div>
        <div><small class="eyebrow">Bouclier santé</small><h3><?= $sh['level'] ?></h3><p><?= h($sh['msg']) ?></p><button class="btn" onclick="print()"><?= icon('print') ?>Imprimer mon carnet</button></div></section>
    <section class="card c4 prof"><h2>Mes informations</h2><dl><dt>Nom</dt><dd><?= h($row['prenom'] . ' ' . $row['nom']) ?></dd><dt>Âge</dt><dd><?= age($row['naissance']) ?> ans</dd><dt>Groupe sanguin</dt><dd><span class="chip prog"><i></i><?= h($row['groupe']) ?></span></dd><dt>Allergies</dt><dd><?= h($row['allergies'] ?: 'Aucune connue') ?></dd></dl></section>
    <section class="card c8"><div class="card-h"><h2>Mon historique</h2></div><?php require __DIR__ . '/partials/timeline.php'; ?></section>
</div>
