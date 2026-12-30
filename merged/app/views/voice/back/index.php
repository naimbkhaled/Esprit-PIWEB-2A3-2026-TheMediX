<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$isEdit = $editing !== null;
$formAction = $isEdit
    ? 'index.php?page=voice&controller=back&action=update'
    : 'index.php?page=voice&controller=back&action=store';

$valPhrase = $old['phrase'] ?? ($isEdit ? $editing->getPhrase() : '');
$valActionType = $old['action_type'] ?? ($isEdit ? $editing->getActionType() : 'navigation');
$valCible = $old['cible'] ?? ($isEdit ? $editing->getCible() : '');
$valRoleCible = $old['role_cible'] ?? ($isEdit ? $editing->getRoleCible() : 'all');
$valDesc = $old['description'] ?? ($isEdit ? $editing->getDescription() : '');
$valActif = isset($old['actif']) ? $old['actif'] === '1' : ($isEdit ? $editing->isActif() : true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Back Office Vocal · The MediX</title>
  <script src="<?= BASE_URL ?>/js/dashboard-theme-init.js"></script>
  <link rel="stylesheet" href="<?= BASE_URL ?>/css/dashboard-ui.css">
  <?php require ROOT . '/app/views/shared/task-switcher-head.php'; ?>
</head>
<body>
<?php require ROOT . '/app/views/dashboard/icons.php'; ?>
<div class="mx-shell">
  <?php require ROOT . '/app/views/shared/unified-sidebar.php'; ?>

  <div class="app-main">
    <header class="topbar">
      <div class="topbar-left">
        <h1 class="topbar-title">Administration · Accessibilité Vocale</h1>
      </div>
      <div class="topbar-right">
        <span class="chip bad">Back Office Admin</span>
        <a class="btn" href="index.php?page=voice&amp;controller=front&amp;action=index">Vue Front Office</a>
        <button type="button" class="theme-btn" id="themeToggle" aria-pressed="false" aria-label="Changer de thème">
          <svg class="ico" width="15" height="15" aria-hidden="true"><use href="#i-moon"></use></svg>
          <span data-theme-label>Sombre</span>
        </button>
      </div>
    </header>

    <main class="page-wrap">
      <?php if ($flash !== ''): ?>
        <div class="alert ok" role="status" aria-live="polite" data-voice-announce="true"><?= $e($flash) ?></div>
      <?php endif; ?>
      <?php if (!empty($errors['general'])): ?>
        <div class="alert err" role="alert" aria-live="assertive" data-voice-announce="true"><?= $e((string) $errors['general']) ?></div>
      <?php endif; ?>

      <section class="mxv-stats-grid" aria-label="Statistiques vocales">
        <article class="card">
          <span class="eyebrow">Commandes</span>
          <strong class="mxv-kpi"><?= (int) $stats['total_commands'] ?></strong>
          <small class="muted"><?= (int) $stats['active_commands'] ?> active(s)</small>
        </article>
        <article class="card">
          <span class="eyebrow">Profils accessibilité</span>
          <strong class="mxv-kpi"><?= (int) $stats['total_profiles'] ?></strong>
          <small class="muted">Utilisateurs configurés</small>
        </article>
        <article class="card">
          <span class="eyebrow">Commandes exécutées</span>
          <strong class="mxv-kpi"><?= (int) $stats['total_logs'] ?></strong>
          <small class="muted">Taux de réussite : <?= (int) $stats['success_rate'] ?>%</small>
        </article>
      </section>

      <div class="mxv-grid-2">
        <section class="card" aria-labelledby="backCmdFormTitle">
          <div class="card-head">
            <div>
              <span class="eyebrow">Back Office · CRUD</span>
              <h2 id="backCmdFormTitle"><?= $isEdit ? 'Modifier une commande vocale' : 'Ajouter une commande vocale' ?></h2>
            </div>
            <?php if ($isEdit): ?>
              <a class="btn" href="index.php?page=voice&amp;controller=back&amp;action=index">Annuler l’édition</a>
            <?php endif; ?>
          </div>

          <form id="voiceCommandAdminForm" method="POST" action="<?= $e($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <?php if ($isEdit): ?>
              <input type="hidden" name="id" value="<?= (int) $editing->getId() ?>">
            <?php endif; ?>

            <div class="field">
              <label for="vc_phrase">Phrase déclencheur (ex : ouvrir mes ordonnances)</label>
              <input type="text" id="vc_phrase" name="phrase" value="<?= $e($valPhrase) ?>" placeholder="Ex : ouvrir mes ordonnances">
              <small class="err-msg" data-for="vc_phrase"><?= $e((string) ($errors['phrase'] ?? '')) ?></small>
            </div>

            <div class="mxv-grid-2">
              <div class="field">
                <label for="vc_action_type">Type d’action</label>
                <select id="vc_action_type" name="action_type">
                  <option value="navigation"<?= $valActionType === 'navigation' ? ' selected' : '' ?>>Navigation (ouvrir page)</option>
                  <option value="lecture"<?= $valActionType === 'lecture' ? ' selected' : '' ?>>Lecture vocale</option>
                  <option value="theme"<?= $valActionType === 'theme' ? ' selected' : '' ?>>Thème / Contraste</option>
                  <option value="interaction"<?= $valActionType === 'interaction' ? ' selected' : '' ?>>Interaction DOM</option>
                  <option value="reponse"<?= $valActionType === 'reponse' ? ' selected' : '' ?>>Réponse parlée fixe</option>
                </select>
                <small class="err-msg" data-for="vc_action_type"><?= $e((string) ($errors['action_type'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="vc_role_cible">Rôle autorisé</label>
                <select id="vc_role_cible" name="role_cible">
                  <option value="all"<?= $valRoleCible === 'all' ? ' selected' : '' ?>>Tous les rôles</option>
                  <option value="patient"<?= $valRoleCible === 'patient' ? ' selected' : '' ?>>Patient</option>
                  <option value="doctor"<?= $valRoleCible === 'doctor' ? ' selected' : '' ?>>Médecin</option>
                  <option value="admin"<?= $valRoleCible === 'admin' ? ' selected' : '' ?>>Administrateur</option>
                </select>
                <small class="err-msg" data-for="vc_role_cible"><?= $e((string) ($errors['role_cible'] ?? '')) ?></small>
              </div>
            </div>

            <div class="field">
              <label for="vc_cible">Cible (URL index.php?..., action lecture, ou texte de réponse)</label>
              <input type="text" id="vc_cible" name="cible" value="<?= $e($valCible) ?>" placeholder="Ex : index.php?page=mezen_rendez_vous">
              <small class="err-msg" data-for="vc_cible"><?= $e((string) ($errors['cible'] ?? '')) ?></small>
            </div>

            <div class="field">
              <label for="vc_description">Description lue à haute voix</label>
              <input type="text" id="vc_description" name="description" value="<?= $e($valDesc) ?>" placeholder="Ex : Ouvre votre liste de rendez-vous médicaux">
              <small class="err-msg" data-for="vc_description"><?= $e((string) ($errors['description'] ?? '')) ?></small>
            </div>

            <div class="mxv-checks">
              <label class="mxv-check">
                <input type="checkbox" name="actif" value="1"<?= $valActif ? ' checked' : '' ?>>
                <span>Commande active immédiatement</span>
              </label>
            </div>

            <button type="submit" class="btn pri"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter la commande' ?></button>
          </form>
        </section>

        <section class="card" aria-labelledby="backFilterTitle">
          <div class="card-head">
            <div>
              <span class="eyebrow">Recherche</span>
              <h2 id="backFilterTitle">Filtrer les commandes</h2>
            </div>
          </div>
          <form method="GET" action="index.php" novalidate>
            <input type="hidden" name="page" value="voice">
            <input type="hidden" name="controller" value="back">
            <input type="hidden" name="action" value="index">
            <div class="field">
              <label for="f_q">Mot-clé</label>
              <input type="text" id="f_q" name="q" value="<?= $e($search) ?>" placeholder="Phrase, cible ou description...">
            </div>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="f_role">Rôle</label>
                <select id="f_role" name="role_cible">
                  <option value="">Tous</option>
                  <option value="all"<?= $filterRole === 'all' ? ' selected' : '' ?>>Tous les rôles (all)</option>
                  <option value="patient"<?= $filterRole === 'patient' ? ' selected' : '' ?>>Patient</option>
                  <option value="doctor"<?= $filterRole === 'doctor' ? ' selected' : '' ?>>Médecin</option>
                  <option value="admin"<?= $filterRole === 'admin' ? ' selected' : '' ?>>Admin</option>
                </select>
              </div>
              <div class="field">
                <label for="f_type">Type</label>
                <select id="f_type" name="action_type">
                  <option value="">Tous</option>
                  <option value="navigation"<?= $filterType === 'navigation' ? ' selected' : '' ?>>Navigation</option>
                  <option value="lecture"<?= $filterType === 'lecture' ? ' selected' : '' ?>>Lecture</option>
                  <option value="theme"<?= $filterType === 'theme' ? ' selected' : '' ?>>Thème</option>
                  <option value="interaction"<?= $filterType === 'interaction' ? ' selected' : '' ?>>Interaction</option>
                  <option value="reponse"<?= $filterType === 'reponse' ? ' selected' : '' ?>>Réponse</option>
                </select>
              </div>
            </div>
            <div class="mxv-actions-row">
              <button type="submit" class="btn pri">Filtrer</button>
              <a class="btn" href="index.php?page=voice&amp;controller=back&amp;action=index">Réinitialiser</a>
            </div>
          </form>
        </section>
      </div>

      <section class="card" aria-labelledby="backCmdTableTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Catalogue</span>
            <h2 id="backCmdTableTitle">Commandes vocales enregistrées (<?= count($commands) ?>)</h2>
          </div>
        </div>
        <div class="mxv-table-wrap">
          <table class="mxv-table">
            <thead>
              <tr>
                <th>Phrase</th>
                <th>Type</th>
                <th>Cible</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($commands as $cmd): ?>
                <tr>
                  <td>
                    <strong><?= $e($cmd->getPhrase()) ?></strong>
                    <div class="muted" style="font-size:.8rem"><?= $e($cmd->getDescription()) ?></div>
                  </td>
                  <td><span class="chip prog"><?= $e($cmd->getActionType()) ?></span></td>
                  <td><code><?= $e($cmd->getCible()) ?></code></td>
                  <td><?= $e($cmd->getRoleCible()) ?></td>
                  <td>
                    <span class="chip <?= $cmd->isActif() ? 'ok' : 'bad' ?>">
                      <?= $cmd->isActif() ? 'Active' : 'Inactive' ?>
                    </span>
                  </td>
                  <td>
                    <div class="mxv-inline-acts">
                      <a class="btn" href="index.php?page=voice&amp;controller=back&amp;action=index&amp;edit=<?= (int) $cmd->getId() ?>">Modifier</a>
                      <form method="POST" action="index.php?page=voice&amp;controller=back&amp;action=toggle" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $cmd->getId() ?>">
                        <button type="submit" class="btn"><?= $cmd->isActif() ? 'Désactiver' : 'Activer' ?></button>
                      </form>
                      <form method="POST" action="index.php?page=voice&amp;controller=back&amp;action=delete" class="mxv-confirm-delete" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $cmd->getId() ?>">
                        <button type="submit" class="btn danger">Supprimer</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <div class="mxv-grid-2">
        <section class="card" aria-labelledby="backProfilesTitle">
          <div class="card-head">
            <div>
              <span class="eyebrow">Utilisateurs</span>
              <h2 id="backProfilesTitle">Profils vocaux enregistrés (<?= count($profiles) ?>)</h2>
            </div>
          </div>
          <?php if ($profiles === []): ?>
            <p class="muted">Aucun profil personnalisé enregistré.</p>
          <?php else: ?>
            <div class="mxv-table-wrap">
              <table class="mxv-table">
                <thead>
                  <tr>
                    <th>Nom &amp; Prénom</th>
                    <th>Langue</th>
                    <th>Vitesse</th>
                    <th>Contraste</th>
                    <th>Lecture auto</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($profiles as $p): ?>
                    <tr>
                      <td><strong><?= $e(trim($p->getPrenom() . ' ' . $p->getNom())) ?></strong></td>
                      <td><?= $e($p->getLangue()) ?></td>
                      <td><?= number_format($p->getVitesse(), 2) ?>x</td>
                      <td><?= $e($p->getModeContraste()) ?></td>
                      <td><?= $p->isLectureAuto() ? 'Oui' : 'Non' ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section class="card" aria-labelledby="backLogsTitle">
          <div class="card-head">
            <div>
              <span class="eyebrow">Audit</span>
              <h2 id="backLogsTitle">Journal des commandes vocales</h2>
            </div>
          </div>
          <?php if ($logs === []): ?>
            <p class="muted">Aucune interaction vocale enregistrée.</p>
          <?php else: ?>
            <div class="mxv-table-wrap">
              <table class="mxv-table">
                <thead>
                  <tr>
                    <th>Utilisateur</th>
                    <th>Commande</th>
                    <th>Statut</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($logs as $log): ?>
                    <tr>
                      <td><?= $e(trim($log->getPrenom() . ' ' . $log->getNom())) ?></td>
                      <td><?= $e($log->getCommandeTexte()) ?></td>
                      <td><span class="chip <?= $log->getStatut() === 'succes' ? 'ok' : 'bad' ?>"><?= $e($log->getStatut()) ?></span></td>
                      <td>
                        <form method="POST" action="index.php?page=voice&amp;controller=back&amp;action=deleteLog" novalidate>
                          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                          <input type="hidden" name="id" value="<?= (int) $log->getId() ?>">
                          <button type="submit" class="btn">Supprimer</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </div>
    </main>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/voice-forms.js?v=1" defer></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
