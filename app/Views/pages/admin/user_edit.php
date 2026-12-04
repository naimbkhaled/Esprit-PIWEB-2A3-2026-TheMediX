<div class="grid">
    <div class="col-8">
        <div class="card">
            <div class="card-h">
                <div>
                    <div class="eyebrow">Modification — <?= e(roleLabel($user['role'])) ?></div>
                    <h2><?= e($user['prenom'] . ' ' . $user['nom']) ?></h2>
                </div>
                <div class="actions-row">
                    <span class="chip <?= e(statutChipClass($user['statut'])) ?>"><?= e(statutLabel($user['statut'])) ?></span>
                    <a href="<?= e(url('admin_users')) ?>" class="btn sm">Retour</a>
                </div>
            </div>

            <form method="post" action="<?= e(url('admin_user_update')) ?>" data-validate novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">

                <div class="form-grid">
                    <div class="field">
                        <label for="eu-prenom">Prénom</label>
                        <input type="text" id="eu-prenom" name="prenom" class="input" value="<?= e(oldValue($old, 'prenom')) ?>" required>
                        <?php if (!empty($errors['prenom'])): ?><span class="field-err"><?= e($errors['prenom']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="eu-nom">Nom</label>
                        <input type="text" id="eu-nom" name="nom" class="input" value="<?= e(oldValue($old, 'nom')) ?>" required>
                        <?php if (!empty($errors['nom'])): ?><span class="field-err"><?= e($errors['nom']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="eu-email">Adresse e-mail</label>
                        <input type="email" id="eu-email" name="email" class="input" value="<?= e(oldValue($old, 'email')) ?>" required>
                        <?php if (!empty($errors['email'])): ?><span class="field-err"><?= e($errors['email']) ?></span><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="eu-tel">Téléphone</label>
                        <input type="text" id="eu-tel" name="telephone" class="input" value="<?= e(oldValue($old, 'telephone')) ?>">
                    </div>

                    <?php if ($user['role'] === 'patient'): ?>
                        <div class="field">
                            <label for="eu-naissance">Date de naissance</label>
                            <input type="date" id="eu-naissance" name="date_naissance" class="input" value="<?= e(oldValue($old, 'date_naissance')) ?>" max="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="field">
                            <label for="eu-groupe">Groupe sanguin</label>
                            <select id="eu-groupe" name="groupe_sanguin" class="input">
                                <option value="">Non renseigné</option>
                                <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $grp): ?>
                                    <option value="<?= e($grp) ?>" <?= oldValue($old, 'groupe_sanguin') === $grp ? 'selected' : '' ?>><?= e($grp) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field full">
                            <label for="eu-allergies">Allergies</label>
                            <textarea id="eu-allergies" name="allergies" class="input" rows="2"><?= e(oldValue($old, 'allergies')) ?></textarea>
                        </div>
                    <?php elseif ($user['role'] === 'medecin'): ?>
                        <div class="field">
                            <label for="eu-spec">Spécialité</label>
                            <input type="text" id="eu-spec" name="specialite" class="input" value="<?= e(oldValue($old, 'specialite')) ?>" required>
                            <?php if (!empty($errors['specialite'])): ?><span class="field-err"><?= e($errors['specialite']) ?></span><?php endif; ?>
                        </div>
                        <div class="field">
                            <label for="eu-ordre">Numéro d'ordre</label>
                            <input type="text" id="eu-ordre" name="numero_ordre" class="input" value="<?= e(oldValue($old, 'numero_ordre')) ?>" required>
                            <?php if (!empty($errors['numero_ordre'])): ?><span class="field-err"><?= e($errors['numero_ordre']) ?></span><?php endif; ?>
                        </div>
                        <div class="field full">
                            <label for="eu-cab">Cabinet</label>
                            <input type="text" id="eu-cab" name="cabinet" class="input" value="<?= e(oldValue($old, 'cabinet')) ?>" required>
                            <?php if (!empty($errors['cabinet'])): ?><span class="field-err"><?= e($errors['cabinet']) ?></span><?php endif; ?>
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
            <form method="post" action="<?= e(url('admin_user_reset_password')) ?>" data-validate novalidate>
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                <div class="form-grid">
                    <div class="field full">
                        <label for="eu-newpass">Nouveau mot de passe (8 car. min.)</label>
                        <input type="password" id="eu-newpass" name="nouveau_mot_de_passe" class="input" minlength="8" required>
                    </div>
                    <div class="field full">
                        <button type="submit" class="btn warn" style="width:100%;">Réinitialiser</button>
                    </div>
                </div>
            </form>

            <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                <div style="margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--bd); display:flex; flex-direction:column; gap:.6rem;">
                    <form method="post" action="<?= e(url('admin_user_toggle')) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <button type="submit" class="btn <?= $user['statut'] === 'actif' ? 'bad' : 'ok' ?>" style="width:100%;">
                            <?= $user['statut'] === 'actif' ? 'Suspendre le compte' : 'Réactiver le compte' ?>
                        </button>
                    </form>
                    <form method="post" action="<?= e(url('admin_user_delete')) ?>" data-confirm="Supprimer définitivement ce compte ?">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                        <button type="submit" class="btn bad" style="width:100%;">Supprimer l'utilisateur</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
