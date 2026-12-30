<?php /* needs $r (a carnet row from CarnetController::listing) and $vc */
$sh = $vc->shield($r['done'], $r['total'], $r['late']); $pct = $r['total'] ? (int) round(100 * $r['done'] / $r['total']) : 0; $name = $r['prenom'] . ' ' . $r['nom']; ?>
<a class="card cc" href="index.php?page=thamer_vaccination&space=doctor&amp;tache_page=carnet&amp;id=<?= (int) $r['id'] ?>">
    <div class="cc-top"><?= av($name, true) ?><div><b><?= h($name) ?></b><small><?= age($r['naissance']) ?> ans · groupe <?= h($r['groupe']) ?></small></div>
        <span class="shield <?= $sh['cls'] ?>"><?= icon('shield') ?><?= $sh['level'] ?></span></div>
    <div class="bar"><i style="width:<?= $pct ?>%"></i></div>
    <div class="cc-foot"><span><b><?= (int) $r['done'] ?></b> / <?= (int) $r['total'] ?> effectuées</span>
        <?= $r['late'] ? '<span class="chip retard"><i></i>' . (int) $r['late'] . ' en retard</span>' : '<span class="chip fait"><i></i>À jour</span>' ?></div>
</a>
