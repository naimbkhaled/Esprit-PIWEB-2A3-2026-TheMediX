<div class="grid">
    <div class="col-8">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Modification — <?= mezen_rendez_vous_e(mezen_rendez_vous_roleLabel($user['role'])) ?></div>
                    <h2><?= mezen_rendez_vous_e($user['prenom'] . ' ' . $user['nom']) ?></h2>
                </div>
                <div class="actions-row">
                    <span class="chip <?= mezen_rendez_vous_e(mezen_rendez_vous_statutChipClass($user['statut'])) ?>"><?= mezen_rendez_vous_e(mezen_rendez_vous_statutLabel($user['statut'])) ?></span>
                    <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_users')) ?>" class="btn sm">Retour</a>
                </div>
            </div>

            <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_user_update')) ?>" data-validate novalidate>
                <?= mezen_rendez_vous_csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">

                <div class="form-grid">
                    <div class="field">
                        <label for="eu-prenom">Prénom</label>
                        <input type="text" id="eu-prenom" name="prenom" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'prenom')) ?>" data-required="1">
                        <?php if (!empty($errors['prenom'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['prenom']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="eu-nom">Nom</label>
                        <input type="text" id="eu-nom" name="nom" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'nom')) ?>" data-required="1">
                        <?php if (!empty($errors['nom'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['nom']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="eu-email">Adresse e-mail</label>
                        <input type="text" id="eu-email" name="email" class="input" data-vtype="email" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'email')) ?>" data-required="1">
                        <?php if (!empty($errors['email'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['email']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="eu-tel">Téléphone</label>
                        <input type="text" id="eu-tel" name="telephone" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'telephone')) ?>">
                    </div>

                    <?php if ($user['role'] === 'patient'): ?>
                        <div class="field">
                            <label for="eu-naissance">Date de naissance</label>
                            <input type="date" id="eu-naissance" name="date_naissance" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'date_naissance')) ?>" data-max-date="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="field">
                            <label for="eu-groupe">Groupe sanguin</label>
                            <select id="eu-groupe" name="groupe_sanguin" class="input">
                                <option value="">Non renseigné</option>
                                <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $grp): ?>
                                    <option value="<?= mezen_rendez_vous_e($grp) ?>" <?= mezen_rendez_vous_oldValue($old, 'groupe_sanguin') === $grp ? 'selected' : '' ?>><?= mezen_rendez_vous_e($grp) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field full">
                            <label for="eu-allergies">Allergies</label>
                            <textarea id="eu-allergies" name="allergies" class="input" rows="2"><?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'allergies')) ?></textarea>
                        </div>
                    <?php elseif ($user['role'] === 'medecin'): ?>
                        <div class="field">
                            <label for="eu-spec">Spécialité</label>
                            <input type="text" id="eu-spec" name="specialite" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'specialite')) ?>" data-required="1">
                            <?php if (!empty($errors['specialite'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['specialite']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="eu-ordre">Numéro d'ordre</label>
                            <input type="text" id="eu-ordre" name="numero_ordre" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'numero_ordre')) ?>" data-required="1">
                            <?php if (!empty($errors['numero_ordre'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['numero_ordre']) ?></span><?php endif; ?>
                        </div>
                        <div class="field full">
                            <label for="eu-cab">Cabinet</label>
                            <input type="text" id="eu-cab" name="cabinet" class="input" value="<?= mezen_rendez_vous_e(mezen_rendez_vous_oldValue($old, 'cabinet')) ?>" data-required="1">
                            <?php if (!empty($errors['cabinet'])): ?><span class="field-err"><?= mezen_rendez_vous_e($errors['cabinet']) ?></span><?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="field full">
                        <button type="submit" class="btn pri">Enregistrer les modifications</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-4">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Sécurité</div>
                    <h3>Réinitialiser le mot de passe</h3>
                </div>
            </div>
            <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_user_reset_password')) ?>" data-validate novalidate>
                <?= mezen_rendez_vous_csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                <div class="form-grid">
                    <div class="field full">
                        <label for="eu-newpass">Nouveau mot de passe (8 car. min.)</label>
                        <input type="password" id="eu-newpass" name="nouveau_mot_de_passe" class="input" data-minlen="8" data-required="1">
                    </div>
                    <div class="field full">
                        <button type="submit" class="btn warn" style="width:100%;">Réinitialiser</button>
                    </div>
                </div>
            </form>

            <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                <div style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--bd); display:flex; flex-direction:column; gap:.6rem;">
                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_user_toggle')) ?>">
                        <?= mezen_rendez_vous_csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <button type="submit" class="btn <?= $user['statut'] === 'actif' ? 'bad' : 'ok' ?>" style="width:100%;">
                            <?= $user['statut'] === 'actif' ? 'Suspendre le compte' : 'Réactiver le compte' ?>
                        </button>
                    </form>
                    <form method="post" action="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('admin_user_delete')) ?>" data-confirm="Supprimer définitivement ce compte ?">
                        <?= mezen_rendez_vous_csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <button type="submit" class="btn bad" style="width:100%;">Supprimer l'utilisateur</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
