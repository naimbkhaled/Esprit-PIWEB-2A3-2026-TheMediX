<?php
$doneOrConfirmed = (int) ($statusCounts['termine'] ?? 0) + (int) ($statusCounts['confirme'] ?? 0);
$rate = $totalRdv > 0 ? (int) round(($doneOrConfirmed / $totalRdv) * 100) : 0;
$circumference = 2 * M_PI * 44;
$offset = $circumference * (1 - ($rate / 100));
?>
<div class="grid">
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Utilisateurs</div>
            <div class="kpi-val"><?= (int) $totalUsers ?></div>
            <div class="kpi-sub"><?= (int) ($roleCounts['medecin'] ?? 0) ?> médecins &bull; <?= (int) ($roleCounts['patient'] ?? 0) ?> patients</div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Médecins</div>
            <div class="kpi-val"><?= (int) ($roleCounts['medecin'] ?? 0) ?></div>
            <div class="kpi-sub">Praticiens inscrits</div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Rendez-vous</div>
            <div class="kpi-val"><?= (int) $totalRdv ?></div>
            <div class="kpi-sub"><?= (int) ($statusCounts['en_attente'] ?? 0) ?> en attente</div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Ordonnances</div>
            <div class="kpi-val"><?= (int) $totalOrdonnances ?></div>
            <div class="kpi-sub">Prescriptions enregistrées</div>
        </div>
    </div>

    <div class="col-5">
        <div class="card" style="height:100%;">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Répartition</div>
                    <h3>Statuts des rendez-vous</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_stats_rdv')) ?>" class="btn sm">Statistiques</a>
            </div>
            <div class="ring-wrap" style="margin-bottom:1.25rem;">
                <div class="ring">
                    <svg viewBox="0 0 100 100">
                        <circle class="ring-bg" cx="50" cy="50" r="44"></circle>
                        <circle class="ring-fg" cx="50" cy="50" r="44"
                                stroke-dasharray="<?= number_format($circumference, 2, '.', '') ?>"
                                stroke-dashoffset="<?= number_format($offset, 2, '.', '') ?>"></circle>
                    </svg>
                    <span class="ring-val"><?= $rate ?>%</span>
                </div>
                <div>
                    <strong>Taux de validation et réalisation</strong>
                    <p class="muted" style="margin:.25rem 0 0; font-size:.86rem;">
                        <?= $doneOrConfirmed ?> rendez-vous confirmés ou terminés sur <?= (int) $totalRdv ?>.
                    </p>
                </div>
            </div>
            <?php
            $bars = [
                ['key' => 'en_attente', 'label' => 'En attente', 'cls' => 'warn'],
                ['key' => 'confirme', 'label' => 'Confirmés', 'cls' => ''],
                ['key' => 'termine', 'label' => 'Terminés', 'cls' => 'ok'],
                ['key' => 'annule', 'label' => 'Annulés', 'cls' => 'bad'],
                ['key' => 'refuse', 'label' => 'Refusés', 'cls' => 'bad'],
            ];
            ?>
            <div style="display:flex; flex-direction:column; gap:.7rem;">
                <?php foreach ($bars as $b): ?>
                    <?php
                    $cnt = (int) ($statusCounts[$b['key']] ?? 0);
                    $pct = $totalRdv > 0 ? round(($cnt / $totalRdv) * 100) : 0;
                    ?>
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:.84rem; margin-bottom:.25rem;">
                            <span><?= mezen_rendez_vous_e($b['label']) ?></span>
                            <strong><?= $cnt ?> (<?= $pct ?>%)</strong>
                        </div>
                        <div class="bar <?= mezen_rendez_vous_e($b['cls']) ?>"><span style="width:<?= $pct ?>%;"></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-7">
        <div class="card" style="height:100%;">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Activité récente</div>
                    <h3>Dernières inscriptions</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_users')) ?>" class="btn sm">Gérer</a>
            </div>
            <?php if ($latestUsers): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Rôle</th>
                                <th>Statut</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($latestUsers as $u): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:.65rem;">
                                            <span class="av"><?= mezen_rendez_vous_e(mezen_rendez_vous_initials($u['prenom'], $u['nom'])) ?></span>
                                            <div>
                                                <strong><?= mezen_rendez_vous_e($u['prenom'] . ' ' . $u['nom']) ?></strong>
                                                <div class="muted" style="font-size:.8rem;"><?= mezen_rendez_vous_e($u['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= mezen_rendez_vous_e(mezen_rendez_vous_roleLabel($u['role'])) ?></td>
                                    <td><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($u['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($u['statut'])) ?></span></td>
                                    <td><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($u['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Supervision</div>
                    <h3>Derniers rendez-vous</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv')) ?>" class="btn sm">Tous les rendez-vous</a>
            </div>
            <?php if ($latestRdv): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date &amp; heure</th>
                                <th>Patient</th>
                                <th>Médecin</th>
                                <th>Motif</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($latestRdv as $r): ?>
                                <tr>
                                    <td><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($r['date_heure'], true)) ?></td>
                                    <td><?= mezen_rendez_vous_e($r['patient_prenom'] . ' ' . $r['patient_nom']) ?></td>
                                    <td>Dr <?= mezen_rendez_vous_e($r['medecin_prenom'] . ' ' . $r['medecin_nom']) ?></td>
                                    <td><?= mezen_rendez_vous_e($r['motif']) ?></td>
                                    <td><span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($r['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($r['statut'])) ?></span></td>
                                    <td>
                                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_rdv_show', ['id' => (int) $r['id']])) ?>" class="btn sm">Détails</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state"><p>Aucun rendez-vous enregistré.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
