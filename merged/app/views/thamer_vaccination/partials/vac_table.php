<?php /* needs $rows [Vaccination, patient name, carnet id], $vc, $space */
$cleanHere = preg_replace('/&?edit_(vac|carnet)=\d+/', '', $here);
?>
<div class="tw"><table class="tbl">
<thead><tr><th>Patient</th><th>Vaccin</th><th>Date</th><th>Statut</th><th>Justificatif</th><th class="r">Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as [$v, $pname, $cid]): $s = $vc->statut($v); ?>
<tr>
    <td><a class="who" href="index.php?page=thamer_vaccination&space=<?= h($space) ?>&amp;tache_page=carnet&amp;id=<?= $cid ?>"><?= av($pname) ?><b><?= h($pname) ?></b></a></td>
    <td><b><?= h($v->getVaccin()) ?></b> <small>dose <?= (int) $v->getDose() ?></small></td>
    <td><?= fdate($v->getDateVaccin()) ?><br><small><?= h($vc->countdown($v)) ?></small><?= $v->getProchaine() ? '<br><small>Prochaine : ' . fdate($v->getProchaine()) . '</small>' : '' ?></td>
    <td><?= chip($s) ?><?= $v->getRelance() && $s === 'retard' ? ' <span class="chip warn"><i></i>Relancé</span>' : '' ?></td>
    <td><?= $v->getPreuve() ? '<a class="lnk" target="_blank" href="' . BASE_URL . '/uploads/thamer_vaccination/' . h($v->getPreuve()) . '">' . icon('clip') . 'Ouvrir</a>' : '<small>—</small>' ?></td>
    <td class="r"><div class="acts">
        <?= !$v->getFait() && $vc->days($v) <= 0 ? act('done', $v->getId(), 'check', 'Marquer comme effectuée', 'ok') : '' ?>
        <?= $s === 'retard' && !$v->getRelance() ? act('relance', $v->getId(), 'bell', 'Relancer le patient', 'warn') : '' ?>
        <?php if ($space === 'doctor'): ?><a class="ib" title="Modifier" href="<?= h($cleanHere . (strpos($cleanHere, '?') !== false ? '&' : '?') . 'edit_vac=' . $v->getId()) ?>"><?= icon('edit') ?></a><?php endif; ?>
        <?= act('del_vac', $v->getId(), 'trash', 'Supprimer', 'bad', 'Supprimer cette vaccination ?') ?>
    </div></td>
</tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="6" class="empty">Aucun résultat.</td></tr>'; ?>
</tbody></table></div>
