<?php
require_once __DIR__ . '/partials/ui.php'; require_once __DIR__ . '/partials/charts.php';
$name = $row['prenom'] . ' ' . $row['nom']; $title = 'Carnet de ' . $name; $acts = ($space === 'doctor');
$sh = $vc->shield($row['done'], $row['total'], $row['late']); $pct = $row['total'] ? (int) round(100 * $row['done'] / $row['total']) : 0;
$lateList = array_values(array_filter($list, fn($v) => $vc->statut($v) === 'retard'));
$next = null; foreach ($list as $v) if (!$v->getFait() && $vc->days($v) >= 0) { $next = $v; break; }
?>
<p class="crumb"><a href="index.php?page=thamer_vaccination&space=<?= h($space) ?>&amp;tache_page=carnets">← Tous les carnets</a></p>
<div class="g">
    <aside class="c4 stack">
        <section class="card prof">
            <?= av($name, true) ?><h2><?= h($name) ?></h2><p><?= age($row['naissance']) ?> ans · né(e) le <?= fdate($row['naissance']) ?></p>
            <dl><dt>Groupe sanguin</dt><dd><span class="chip prog"><i></i><?= h($row['groupe']) ?></span></dd><dt>Téléphone</dt><dd><?= h($row['telephone']) ?></dd><dt>Allergies</dt><dd><?= h($row['allergies'] ?: 'Aucune connue') ?></dd></dl>
            <?php if ($acts): ?>
            <div class="acts wrapx">
                <button class="btn pri" data-open="dlg-vac"><?= icon('plus') ?>Vaccination</button>
                <a class="btn" href="<?= h($here . '&edit_carnet=' . $row['id']) ?>"><?= icon('edit') ?>Modifier</a>
                <form method="post" action="<?= h($here) ?>" class="inline" data-confirm="Générer les vaccinations manquantes du calendrier automatique ?"><?= csrf() ?><input type="hidden" name="action" value="calendar"><input type="hidden" name="id" value="<?= $row['id'] ?>"><input type="hidden" name="back" value="<?= h($here) ?>"><button class="btn"><?= icon('wand') ?>Calendrier auto</button></form>
                <button class="btn" onclick="print()"><?= icon('print') ?>Imprimer</button>
                <form method="post" action="<?= h($here) ?>" class="inline" data-confirm="Supprimer ce carnet et toutes ses vaccinations ?"><?= csrf() ?><input type="hidden" name="action" value="del_carnet"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="btn bad"><?= icon('trash') ?>Supprimer</button></form>
            </div>
            <?php else: ?>
            <div class="acts wrapx"><button class="btn" onclick="print()"><?= icon('print') ?>Imprimer</button></div>
            <?php endif; ?>
        </section>
        <section class="card shieldcard <?= $sh['cls'] ?>">
            <div class="rg"><?= ring($sh['score'], 'score') ?></div>
            <div><small class="eyebrow">Bouclier santé</small><h3><?= $sh['level'] ?></h3><p><?= h($sh['msg']) ?></p></div>
        </section>
    </aside>
    <section class="card c8">
        <div class="card-h"><h2>Historique des vaccinations</h2><span class="chip prog"><i></i><?= $pct ?>% complété</span></div>
        <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
        <?php if ($lateList): $fl = $lateList[0]; ?><div class="nextbox bad"><?= icon('alert') ?><span><?= count($lateList) ?> en retard : <b><?= h($fl->getVaccin()) ?></b> — <?= h($vc->countdown($fl)) ?></span></div><?php endif; ?>
        <?php if ($next): ?><div class="nextbox"><?= icon('clock') ?><span>Prochaine : <b><?= h($next->getVaccin()) ?></b> — <?= h($vc->countdown($next)) ?></span></div><?php endif; ?>
        <?php require __DIR__ . '/partials/timeline.php'; ?>
    </section>
</div>
