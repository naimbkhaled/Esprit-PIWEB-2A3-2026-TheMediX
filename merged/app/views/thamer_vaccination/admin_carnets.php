<?php $title = 'Carnets & patients'; ?>
<section class="card"><div class="card-h"><h2><?= count($rows) ?> carnet<?= count($rows) > 1 ? 's' : '' ?></h2></div>
<div class="tw"><table class="tbl"><thead><tr><th>Patient</th><th>Naissance</th><th>Groupe</th><th>Progression</th><th>Statut</th><th class="r">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $name = $r['prenom'] . ' ' . $r['nom']; $pct = $r['total'] ? (int) round(100 * $r['done'] / $r['total']) : 0; ?>
<tr><td><span class="who"><?= av($name) ?><b><?= h($name) ?></b></span></td><td><?= fdate($r['naissance']) ?> <small>(<?= age($r['naissance']) ?> ans)</small></td><td><?= h($r['groupe']) ?></td>
<td class="prg"><div class="bar"><i style="width:<?= $pct ?>%"></i></div><small><?= $r['done'] ?>/<?= $r['total'] ?></small></td>
<td><?= $r['late'] ? '<span class="chip retard"><i></i>' . (int) $r['late'] . ' en retard</span>' : '<span class="chip fait"><i></i>À jour</span>' ?></td>
<td class="r"><div class="acts"><a class="ib" title="Ouvrir" href="index.php?page=thamer_vaccination&space=admin&amp;tache_page=carnet&amp;id=<?= $r['id'] ?>"><?= icon('arrow') ?></a><?= act('del_carnet', $r['id'], 'trash', 'Supprimer le carnet', 'bad', 'Supprimer ce carnet et ses vaccinations ?') ?></div></td></tr>
<?php endforeach; ?></tbody></table></div></section>
