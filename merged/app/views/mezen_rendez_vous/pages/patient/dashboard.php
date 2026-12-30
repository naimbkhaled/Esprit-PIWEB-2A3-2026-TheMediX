<div class="grid">
    <div class="col-7">
        <div class="card" style="height:100%;">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Espace Patient</div>
                    <h2>Bonjour, <?= mezen_rendez_vous_e($patient['prenom'] ?? '') ?> <?= mezen_rendez_vous_e($patient['nom'] ?? '') ?></h2>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_create')) ?>" class="btn pri">
                    <svg class="ic" aria-hidden="true"><use href="#ic-plus"></use></svg>
                    <span>Prendre un rendez-vous</span>
                </a>
            </div>
            <p class="muted" style="margin-top:0;">
                Groupe sanguin : <strong><?= mezen_rendez_vous_e(!empty($patient['groupe_sanguin']) ? $patient['groupe_sanguin'] : 'Non renseigné') ?></strong>
                &bull; Allergies : <strong><?= mezen_rendez_vous_e(!empty($patient['allergies']) ? $patient['allergies'] : 'Aucune connue') ?></strong>
            </p>
            <div class="grid" style="margin-top:1rem;">
                <div class="col-4">
                    <div class="card" style="padding:1rem; box-shadow:none; background:var(--surf);">
                        <div class="eyebrow">À venir</div>
                        <div class="kpi-val"><?= (int) $upcomingCount ?></div>
                        <div class="kpi-sub">Rendez-vous prévus</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card" style="padding:1rem; box-shadow:none; background:var(--surf);">
                        <div class="eyebrow">En attente</div>
                        <div class="kpi-val"><?= (int) ($statusCounts['en_attente'] ?? 0) ?></div>
                        <div class="kpi-sub">À confirmer</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card" style="padding:1rem; box-shadow:none; background:var(--surf);">
                        <div class="eyebrow">Ordonnances</div>
                        <div class="kpi-val"><?= (int) $totalOrdonnances ?></div>
                        <div class="kpi-sub">Documents disponibles</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-5">
        <div class="card" style="height:100%;">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Prochain rendez-vous</div>
                    <h3>Consultation planifiée</h3>
                </div>
            </div>
            <?php if ($nextRdv): ?>
                <div class="nextbox">
                    <div class="nextbox-top">
                        <span class="nextbox-time"><?= mezen_rendez_vous_e(mezen_rendez_vous_countdownFr($nextRdv['date_heure'])) ?></span>
                        <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($nextRdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($nextRdv['statut'])) ?></span>
                    </div>
                    <div>
                        <strong>Dr <?= mezen_rendez_vous_e($nextRdv['medecin_prenom'] . ' ' . $nextRdv['medecin_nom']) ?></strong>
                        <div class="muted" style="font-size:.86rem;"><?= mezen_rendez_vous_e($nextRdv['medecin_specialite'] ?? '') ?> &bull; <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($nextRdv['date_heure'], true)) ?></div>
                    </div>
                    <div style="font-size:.88rem;"><?= mezen_rendez_vous_e($nextRdv['motif']) ?></div>
                    <div class="actions-row">
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_show', ['id' => (int) $nextRdv['id']])) ?>" class="btn sm">Détails</a>
                        <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_fiche_form', ['rdv_id' => (int) $nextRdv['id']])) ?>" class="btn sm pri">
                            <?= !empty($nextRdv['fiche_id']) ? 'Modifier la fiche' : 'Préparer ma fiche' ?>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p>Aucun rendez-vous à venir pour le moment.</p>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_create')) ?>" class="btn pri sm">Planifier une consultation</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-7">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Chronologie</div>
                    <h3>Rendez-vous récents et à venir</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv')) ?>" class="btn sm">Tout voir</a>
            </div>
            <?php if ($timeline): ?>
                <ul class="tl">
                    <?php foreach ($timeline as $rdv): ?>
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
                                    <strong>Dr <?= mezen_rendez_vous_e($rdv['medecin_prenom'] . ' ' . $rdv['medecin_nom']) ?></strong>
                                    <span class="muted">(<?= mezen_rendez_vous_e($rdv['medecin_specialite'] ?? '') ?>)</span>
                                </div>
                                <div class="muted" style="font-size:.84rem;">
                                    <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?> &mdash; <?= mezen_rendez_vous_e($rdv['motif']) ?>
                                </div>
                            </div>
                            <div class="actions-row">
                                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="ib" title="Voir les détails" aria-label="Voir les détails">
                                    <svg class="ic" aria-hidden="true"><use href="#ic-eye"></use></svg>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <p>Vous n'avez encore aucun rendez-vous enregistré.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-5">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Traitements</div>
                    <h3>Dernières ordonnances</h3>
                </div>
                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_ordonnances')) ?>" class="btn sm">Toutes</a>
            </div>
            <?php if ($latestOrdonnances): ?>
                <ul class="tl">
                    <?php foreach ($latestOrdonnances as $ord): ?>
                        <li class="tl-item">
                            <span class="tl-dot ok"></span>
                            <div>
                                <div><strong><?= mezen_rendez_vous_e($ord['diagnostic']) ?></strong></div>
                                <div class="muted" style="font-size:.84rem;">
                                    Dr <?= mezen_rendez_vous_e($ord['medecin_prenom'] . ' ' . $ord['medecin_nom']) ?> &bull; <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($ord['date_emission'])) ?>
                                </div>
                            </div>
                            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('patient_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="btn sm">Ouvrir</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state">
                    <p>Aucune ordonnance reçue pour l'instant.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
