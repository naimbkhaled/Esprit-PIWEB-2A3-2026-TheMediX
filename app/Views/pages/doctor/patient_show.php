<div class="grid">
    <div class="col-12">
        <div class="card">
            <div class="card-h">
                <div style="display:flex; align-items:center; gap:.9rem;">
                    <span class="av lg"><?= e(initials($patient['prenom'], $patient['nom'])) ?></span>
                    <div>
                        <div class="eyebrow">Dossier patient</div>
                        <h2><?= e($patient['prenom'] . ' ' . $patient['nom']) ?></h2>
                    </div>
                </div>
                <div class="actions-row">
                    <a href="<?= e(url('doctor_ordonnance_create', ['patient_id' => (int) $patient['id']])) ?>" class="btn pri sm">Nouvelle ordonnance</a>
                    <a href="<?= e(url('doctor_patients')) ?>" class="btn sm">Retour</a>
                </div>
            </div>

            <dl class="detail-list">
                <div class="detail-item">
                    <dt>E-mail</dt>
                    <dd><?= e($patient['email']) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Téléphone</dt>
                    <dd><?= e($patient['telephone'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Date de naissance</dt>
                    <dd><?= e(formatDateFr($patient['date_naissance'] ?? null)) ?></dd>
                </div>
                <div class="detail-item">
                    <dt>Groupe sanguin</dt>
                    <dd><?= e($patient['groupe_sanguin'] ?: 'Non renseigné') ?></dd>
                </div>
                <div class="detail-item" style="grid-column: 1 / -1;">
                    <dt>Allergies connues</dt>
                    <dd><?= e($patient['allergies'] ?: 'Aucune allergie connue') ?></dd>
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
                                <strong><?= e(formatDateFr($rdv['date_heure'], true)) ?></strong>
                                <div class="muted" style="font-size:.84rem;"><?= e($rdv['motif']) ?></div>
                            </div>
                            <div class="actions-row">
                                <span class="chip <?= e(statutChipClass($rdv['statut'])) ?>"><?= e(statutLabel($rdv['statut'])) ?></span>
                                <a href="<?= e(url('doctor_rdv_show', ['id' => (int) $rdv['id']])) ?>" class="btn sm">Voir</a>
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
                                <strong><?= e($ord['diagnostic']) ?></strong>
                                <div class="muted" style="font-size:.84rem;">Émise le <?= e(formatDateFr($ord['date_emission'])) ?> &bull; <?= (int) $ord['nb_lignes'] ?> médicament(s)</div>
                            </div>
                            <a href="<?= e(url('doctor_ordonnance_show', ['id' => (int) $ord['id']])) ?>" class="btn sm">Ouvrir</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><p>Aucune ordonnance émise pour ce patient.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
