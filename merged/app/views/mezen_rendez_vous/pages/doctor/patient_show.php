<div class="grid">
    <div class="col-12">
        <div class="card">
            <div class="card-h">
                <div style="display:flex; align-items:center; gap:.9rem;">
                    <span class="av lg"><?= mezen_rendez_vous_e(mezen_rendez_vous_initials($patient['prenom'], $patient['nom'])) ?></span>
                    <div>
                        <div class="eyebrow">Dossier patient</div>
                        <h2><?= mezen_rendez_vous_e($patient['prenom'] . ' ' . $patient['nom']) ?></h2>
                    </div>
                </div>
                <div class="actions-row">
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_create', ['patient_id' => (int) $patient['id']])) ?>" class="btn pri sm">Nouvelle ordonnance</a>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_patients')) ?>" class="btn sm">Retour</a>
                </div>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>E-mail</dt>
                    <dd><?= mezen_rendez_vous_e($patient['email']) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Téléphone</dt>
                    <dd><?= mezen_rendez_vous_e($patient['telephone'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Date de naissance</dt>
                    <dd><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($patient['date_naissance'] ?? null)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Groupe sanguin</dt>
                    <dd><?= mezen_rendez_vous_e($patient['groupe_sanguin'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item" style="grid-column: 1 / -1;">
                    <dt>Allergies connues</dt>
                    <dd><?= mezen_rendez_vous_e($patient['allergies'] ?: 'Aucune allergie connue') ?></dd>
                </div>
            </dl>
        </div>
    </div>

    <div class="col-6">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Historique</div>
                    <h3>Rendez-vous avec vous</h3>
                </div>
            </div>
            <?php if ($appointments): ?>
                <ul class="tl">
                    <?php foreach ($appointments as $rdv): ?>
                        <li class="tl-item">
                            <span class="tl-dot"></span>
                            <div>
                                <strong><?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($rdv['date_heure'], true)) ?></strong>
                                <div class="muted" style="font-size:.84rem;"><?= mezen_rendez_vous_e($rdv['motif']) ?></div>
                            </div>
                            <div class="actions-row">
                                <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($rdv['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($rdv['statut'])) ?></span>
                                <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn sm">Voir</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><p>Aucun rendez-vous enregistré.</p></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-6">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Traitements</div>
                    <h3>Ordonnances délivrées</h3>
                </div>
            </div>
            <?php if ($ordonnances): ?>
                <ul class="tl">
                    <?php foreach ($ordonnances as $ord): ?>
                        <li class="tl-item">
                            <span class="tl-dot ok"></span>
                            <div>
                                <strong><?= mezen_rendez_vous_e($ord['diagnostic']) ?></strong>
                                <div class="muted" style="font-size:.84rem;">Émise le <?= mezen_rendez_vous_e(mezen_rendez_vous_formatDateFr($ord['date_emission'])) ?> &bull; <?= (int) $ord['nb_lignes'] ?> médicament(s)</div>
                            </div>
                            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('doctor_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="btn sm">Ouvrir</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><p>Aucune ordonnance émise pour ce patient.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
