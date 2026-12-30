<div class="grid">
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Aujourd'hui</div>
            <div class="kpi-val"><?= (int) $todayCount ?></div>
            <div class="kpi-sub">Consultations du jour</div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">En attente</div>
            <div class="kpi-val"><?= (int) $pendingCount ?></div>
            <div class="kpi-sub">Demandes à traiter</div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Patients suivis</div>
            <div class="kpi-val"><?= (int) $patientsCount ?></div>
            <div class="kpi-sub">Dossiers actifs</div>
        </div>
    </div>
    <div class="col-3">
        <div class="card">
            <div class="eyebrow">Ordonnances</div>
            <div class="kpi-val"><?= (int) $ordonnancesCount ?></div>
            <div class="kpi-sub">Prescriptions émises</div>
        </div>
    </div>

    <div class="col-6">
        <div class="card" style="height:100%;">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Agenda du jour</div>
                    <h3>Consultations prévues aujourd'hui</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_today')) ?>" class="btn sm">Voir l'agenda</a>
            </div>
            <?php if ($todayAgenda): ?>
                <ul class="tl">
                    <?php foreach ($todayAgenda as $rdv): ?>
                        <?php
                        $dotClass = match ($rdv['statut']) {
                            'termine' => 'ok',
                            'en_attente' => 'warn',
                            'annule', 'refuse' => 'bad',
                            default => '',
                        };
                        ?>
                        <li class="tl-item">
                            <span class="tl-dot <?= mezen_rendez_vous_e($dotClass) ?>"></span>
                            <div>
                                <div>
                                    <strong><?= mezen_rendez_vous_e(date('H:i', strtotime($rdv['date_heure']))) ?></strong>
                                    &mdash; <?= mezen_rendez_vous_e($rdv['patient_prenom'] . ' ' . $rdv['patient_nom']) ?>
                                </div>
                                <div class="muted" style="font-size:.84rem;"><?= mezen_rendez_vous_e($rdv['motif']) ?></div>
                            </div>
                            <div class="actions-row">
                                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="ib" title="Ouvrir" aria-label="Ouvrir">
                                    <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <p>Aucune consultation planifiée aujourd'hui.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-6">
        <div class="card" style="height:100%;">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Validation rapide</div>
                    <h3>Demandes en attente</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_pending')) ?>" class="btn sm">Tout voir</a>
            </div>
            <?php if ($pendingRequests): ?>
                <ul class="tl">
                    <?php foreach ($pendingRequests as $req): ?>
                        <li class="tl-item">
                            <span class="tl-dot warn"></span>
                            <div>
                                <div><strong><?= mezen_rendez_vous_e($req['patient_prenom'] . ' ' . $req['patient_nom']) ?></strong></div>
                                <div class="muted" style="font-size:.84rem;">
                                    <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($req['date_heure'], true)) ?> &mdash; <?= mezen_rendez_vous_e($req['motif']) ?>
                                </div>
                            </div>
                            <div class="actions-row">
                                <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form">
                                    <?= mezen_rendez_vous_csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $req['id'] ?>">
                                    <input type="hidden" name="statut" value="confirme">
                                    <input type="hidden" name="redirect_to" value="doctor_dashboard">
                                    <button type="submit" class="ib ok" title="Accepter" aria-label="Accepter">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-check"></use></svg>
                                    </button>
                                </form>
                                <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_status')) ?>" class="inline-form" data-confirm="Refuser ce rendez-vous ?">
                                    <?= mezen_rendez_vous_csrfField() ?>
                                    <input type="hidden" name="id" value="<?= (int) $req['id'] ?>">
                                    <input type="hidden" name="statut" value="refuse">
                                    <input type="hidden" name="motif_refus" value="Créneau indisponible">
                                    <input type="hidden" name="redirect_to" value="doctor_dashboard">
                                    <button type="submit" class="ib bad" title="Refuser" aria-label="Refuser">
                                        <svg class="ic" aria-hidden="true"><use href="#ic-x"></use></svg>
                                    </button>
                                </form>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_show', ['id' => (int) $req['id']])) ?>" class="ib" title="Détails" aria-label="Détails">
                                    <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <p>Toutes les demandes ont été traitées.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-12">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Prescriptions</div>
                    <h3>Ordonnances récentes</h3>
                </div>
                <div class="actions-row">
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_create')) ?>" class="btn pri sm">
                        <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
                        <span>Nouvelle ordonnance</span>
                    </a>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnances')) ?>" class="btn sm">Toutes</a>
                </div>
            </div>
            <?php if ($recentOrdonnances): ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Patient</th>
                                <th>Diagnostic</th>
                                <th>Lignes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrdonnances as $ord): ?>
                                <tr>
                                    <td><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($ord['date_emission'])) ?></td>
                                    <td><strong><?= mezen_rendez_vous_e($ord['patient_prenom'] . ' ' . $ord['patient_nom']) ?></strong></td>
                                    <td><?= mezen_rendez_vous_e($ord['diagnostic']) ?></td>
                                    <td><span class="chip prog"><?= (int) $ord['nb_lignes'] ?> médicament(s)</span></td>
                                    <td>
                                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="btn sm">Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Aucune ordonnance émise pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
