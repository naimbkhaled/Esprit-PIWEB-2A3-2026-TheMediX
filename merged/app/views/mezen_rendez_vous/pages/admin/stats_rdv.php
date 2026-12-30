<div class="grid">
    <div class="col-5">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Statistiques</div>
                    <h2>Rendez-vous par statut</h2>
                </div>
            </div>
            <?php
            $items = [
                ['key' => 'en_attente', 'label' => 'En attente', 'cls' => 'warn'],
                ['key' => 'confirme', 'label' => 'Confirmés', 'cls' => ''],
                ['key' => 'termine', 'label' => 'Terminés', 'cls' => 'ok'],
                ['key' => 'annule', 'label' => 'Annulés', 'cls' => 'bad'],
                ['key' => 'refuse', 'label' => 'Refusés', 'cls' => 'bad'],
            ];
            ?>
            <div style="display:flex; flex-direction:column; gap:.85rem;">
                <?php foreach ($items as $it): ?>
                    <?php
                    $cnt = (int) ($statusCounts[$it['key']] ?? 0);
                    $pct = $totalRdv > 0 ? round(($cnt / $totalRdv) * 100) : 0;
                    ?>
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:.88rem; margin-bottom:.3rem;">
                            <span><?= mezen_rendez_vous_e($it['label']) ?></span>
                            <strong><?= $cnt ?> (<?= $pct ?>%)</strong>
                        </div>
                        <div class="bar <?= mezen_rendez_vous_e($it['cls']) ?>"><span style="width:<?= $pct ?>%;"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Évolution mensuelle</div>
                    <h2>Rendez-vous par mois</h2>
                </div>
            </div>
            <?php if ($byMonth): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Mois</th>
                                <th>Total</th>
                                <th>Terminés</th>
                                <th>Confirmés</th>
                                <th>En attente</th>
                                <th>Annulés / Refusés</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($byMonth as $m): ?>
                                <tr>
                                    <td><strong><?= mezen_rendez_vous_e($m['mois']) ?></strong></td>
                                    <td><?= (int) $m['total'] ?></td>
                                    <td><span class="chip fait"><?= (int) $m['termines'] ?></span></td>
                                    <td><span class="chip prog"><?= (int) $m['confirmes'] ?></span></td>
                                    <td><span class="chip warn"><?= (int) $m['en_attente'] ?></span></td>
                                    <td><span class="chip retard"><?= (int) $m['annules_refuses'] ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><p>Aucune donnée mensuelle disponible.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
