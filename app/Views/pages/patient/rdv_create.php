<div class="grid">
    <div class="col-8">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Nouvelle consultation</div>
                    <h2>Prendre un rendez-vous</h2>
                </div>
                <a href="<?= e(url('patient_rdv')) ?>" class="btn sm">Retour</a>
            </div>

            <form method="get" action="index.php" class="filter-bar">
                <input type="hidden" name="page" value="patient_rdv_create">
                <div class="field">
                    <label for="filter-spec">Filtrer les médecins par spécialité</label>
                    <select id="filter-spec" name="specialite" class="input">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach ($specialties as $spec): ?>
                            <option value="<?= e($spec) ?>" <?= $selectedSpecialite === $spec ? 'selected' : '' ?>><?= e($spec) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn">Filtrer</button>
            </form>

            <form method="post" action="<?= e(url('patient_rdv_store')) ?>" data-validate novalidate>
                <?= csrfField() ?>
                <div class="form-grid">
                    <div class="field full">
                        <label for="rdv-medecin">Médecin</label>
                        <select id="rdv-medecin" name="medecin_id" class="input" required>
                            <option value="">Sélectionnez un praticien</option>
                            <?php foreach ($doctors as $doc): ?>
                                <option value="<?= (int) $doc['id'] ?>" <?= oldValue($old, 'medecin_id') === (string) $doc['id'] ? 'selected' : '' ?>>
                                    Dr <?= e($doc['prenom'] . ' ' . $doc['nom']) ?> — <?= e($doc['specialite']) ?> (<?= e($doc['cabinet']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['medecin_id'])): ?><span class="field-err"><?= e($errors['medecin_id']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="rdv-date">Date souhaitée</label>
                        <input type="date" id="rdv-date" name="date" class="input" min="<?= date('Y-m-d') ?>" value="<?= e(oldValue($old, 'date', date('Y-m-d', strtotime('+1 day')))) ?>" required>
                        <?php if (!empty($errors['date'])): ?><span class="field-err"><?= e($errors['date']) ?></span><?php endif; ?>
                    </div>

                    <div class="field">
                        <label for="rdv-heure">Créneau horaire</label>
                        <select id="rdv-heure" name="heure" class="input" required>
                            <option value="">Choisir un créneau</option>
                            <?php foreach ($slots as $slot): ?>
                                <option value="<?= e($slot) ?>" <?= oldValue($old, 'heure') === $slot ? 'selected' : '' ?>><?= e($slot) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['heure'])): ?><span class="field-err"><?= e($errors['heure']) ?></span><?php endif; ?>
                    </div>

                    <div class="field full">
                        <label for="rdv-motif">Motif de la consultation</label>
                        <textarea id="rdv-motif" name="motif" class="input" rows="3" minlength="5" required placeholder="Décrivez brièvement la raison de votre visite..."><?= e(oldValue($old, 'motif')) ?></textarea>
                        <?php if (!empty($errors['motif'])): ?><span class="field-err"><?= e($errors['motif']) ?></span><?php endif; ?>
                    </div>

                    <div class="field full">
                        <button type="submit" class="btn pri">Envoyer la demande de rendez-vous</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-4">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Informations</div>
                    <h3>Praticiens disponibles</h3>
                </div>
            </div>
            <?php if ($doctors): ?>
                <ul class="tl">
                    <?php foreach ($doctors as $doc): ?>
                        <li class="tl-item">
                            <span class="tl-dot"></span>
                            <div>
                                <strong>Dr <?= e($doc['prenom'] . ' ' . $doc['nom']) ?></strong>
                                <div class="muted" style="font-size:.82rem;"><?= e($doc['specialite']) ?></div>
                                <div class="muted" style="font-size:.8rem;"><?= e($doc['cabinet']) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="empty-state"><p>Aucun médecin trouvé pour cette spécialité.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>
