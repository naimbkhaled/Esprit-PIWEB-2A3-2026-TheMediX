<?php
$maxMed = 1;
foreach ($topMeds as $tm) {
    if ((int) $tm['nb_prescriptions'] > $maxMed) {
        $maxMed = (int) $tm['nb_prescriptions'];
    }
}
?>
<div class="card">
    <div class="card-h">
        <div>
            <div class="eyebrow">Statistiques</div>
            <h2>Médicaments les plus prescrits</h2>
        </div>
    </div>

    <?php if ($topMeds): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Médicament</th>
                        <th>Formes</th>
                        <th>Prescriptions</th>
                        <th style="min-width:180px;">Proportion</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topMeds as $med): ?>
                        <?php $pct = round(((int) $med['nb_prescriptions'] / $maxMed) * 100); ?>
                        <tr>
                            <td><strong><?= mezen_rendez_vous_e($med['medicament']) ?></strong></td>
                            <td class="muted"><?= mezen_rendez_vous_e($med['formes']) ?></td>
                            <td><span class="chip prog"><?= (int) $med['nb_prescriptions'] ?></span></td>
                            <td>
                                <div class="bar"><span style="width:<?= $pct ?>%;"></span></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state"><p>Aucun médicament prescrit pour le moment.</p></div>
    <?php endif; ?>
</div>
