<?php /* needs $list (Vaccination[]), $vc, and $acts (true = doctor buttons) */
$cleanHere = preg_replace('/&?edit_(vac|carnet)=\d+/', '', $here);
?>
<ol class="tl">
<?php foreach ($list as $v): $s = $vc->statut($v); ?>
    <li class="<?= $s ?>">
        <span class="node"><?= icon($s === 'fait' ? 'check' : ($s === 'retard' ? 'alert' : 'clock')) ?></span>
        <div class="tl-b">
            <div class="tl-h"><b><?= h($v->getVaccin()) ?></b><small>dose <?= (int) $v->getDose() ?></small><?= chip($s) ?><?= $v->getRelance() && $s === 'retard' ? '<span class="chip warn"><i></i>Rappel envoyé</span>' : '' ?></div>
            <p><?= fdate($v->getDateVaccin()) ?> · <?= h($vc->countdown($v)) ?><?= $v->getProchaine() ? ' · prochaine dose le ' . fdate($v->getProchaine()) : '' ?>
            <?= $v->getPreuve() ? ' · <a class="lnk" target="_blank" href="' . BASE_URL . '/uploads/thamer_vaccination/' . h($v->getPreuve()) . '">' . icon('clip') . 'Justificatif</a>' : '' ?></p>
        </div>
        <?php if (!empty($acts)): ?><div class="acts">
            <?= !$v->getFait() && $vc->days($v) <= 0 ? act('done', $v->getId(), 'check', 'Marquer comme effectuée', 'ok') : '' ?>
            <?= $s === 'retard' && !$v->getRelance() ? act('relance', $v->getId(), 'bell', 'Relancer le patient', 'warn') : '' ?>
            <a class="ib" title="Modifier" href="<?= h($cleanHere . (strpos($cleanHere, '?') !== false ? '&' : '?') . 'edit_vac=' . $v->getId()) ?>"><?= icon('edit') ?></a>
            <?= act('del_vac', $v->getId(), 'trash', 'Supprimer', 'bad', 'Supprimer cette vaccination ?') ?>
        </div><?php endif; ?>
    </li>
<?php endforeach; if (!$list) echo '<li class="empty">Aucune vaccination pour le moment.</li>'; ?>
</ol>
