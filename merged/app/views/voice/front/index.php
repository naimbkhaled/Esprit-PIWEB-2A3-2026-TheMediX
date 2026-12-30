<?php
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$userName = (string) ($_SESSION['merged_name'] ?? 'Utilisateur');
$userRole = (string) ($_SESSION['merged_role'] ?? 'patient');
$roleLabels = ['admin' => 'Administrateur', 'doctor' => 'Médecin', 'patient' => 'Patient'];
$roleLabel = $roleLabels[$userRole] ?? ucfirst($userRole);

$valNom = $old['nom'] ?? $profile->getNom();
$valPrenom = $old['prenom'] ?? $profile->getPrenom();
$valLangue = $old['langue'] ?? $profile->getLangue();
$valVitesse = $old['vitesse'] ?? (string) $profile->getVitesse();
$valTonalite = $old['tonalite'] ?? (string) $profile->getTonalite();
$valContraste = $old['mode_contraste'] ?? $profile->getModeContraste();
$valLectureAuto = isset($old['lecture_auto']) ? $old['lecture_auto'] === '1' : $profile->isLectureAuto();
$valConfirm = isset($old['confirmation_vocale']) ? $old['confirmation_vocale'] === '1' : $profile->isConfirmationVocale();
$valCmd = $old['commande'] ?? '';

$groups = $ctx['groups'] ?? [];
$posts = $ctx['posts'] ?? [];
$dossier = $ctx['dossier'] ?? null;
$antecedents = $ctx['antecedents'] ?? [];
$glyCarnets = $ctx['glycemie_carnets'] ?? [];
$doctors = $ctx['doctors'] ?? [];
$rdvSlots = $ctx['rdv_slots'] ?? [];
$rdvList = $ctx['rendez_vous'] ?? [];
$ordList = $ctx['ordonnances'] ?? [];
$vacCarnet = $ctx['vaccination']['carnet'] ?? null;
$vacList = $ctx['vaccination']['vaccinations'] ?? [];

$oldGroup = $old['create_group'] ?? [];
$oldPost = $old['publish_post'] ?? [];
$oldComment = $old['add_comment'] ?? [];
$oldDossier = $old['save_dossier'] ?? ($dossier ?: []);
$oldAnt = $old['add_antecedent'] ?? [];
$oldGly = $old['create_glycemie_carnet'] ?? [];
$oldRdv = $old['book_rdv'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Espace Accessibilité Vocale · The MediX</title>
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
        <h1 class="topbar-title">Accessibilité &amp; Assistant Vocal</h1>
      </div>
      <div class="topbar-right">
        <span class="chip prog"><?= $e($roleLabel) ?></span>
        <?php if ($userRole === 'admin'): ?>
          <a class="btn" href="index.php?page=voice&amp;controller=back&amp;action=index">Back Office Vocal</a>
        <?php endif; ?>
        <button type="button" class="theme-btn" id="themeToggle" aria-pressed="false" aria-label="Changer de thème">
          <svg class="ico" width="15" height="15" aria-hidden="true"><use href="#i-moon"></use></svg>
          <span data-theme-label>Sombre</span>
        </button>
      </div>
    </header>

    <main class="page-wrap" id="voiceMainContent">
      <?php if ($flash !== ''): ?>
        <div class="alert ok" role="status" aria-live="polite" data-voice-announce="true"><?= $e($flash) ?></div>
      <?php endif; ?>
      <?php if (!empty($errors['general'])): ?>
        <div class="alert err" role="alert" aria-live="assertive" data-voice-announce="true"><?= $e((string) $errors['general']) ?></div>
      <?php endif; ?>

      <section class="card" aria-labelledby="voiceHeroHeading">
        <div class="card-head">
          <div>
            <span class="eyebrow">Front Office · Contrôle total du site par la voix</span>
            <h2 id="voiceHeroHeading">Lecture vocale &amp; Commandes sur tout The MediX</h2>
          </div>
          <span class="chip ok">Accès complet actif</span>
        </div>
        <p class="muted">
          Utilisez la voix ou le clavier pour lire n’importe quel élément du site, naviguer élément par élément (Alt+Bas / Alt+Haut), remplir n’importe quel formulaire (Alt+F), gérer vos groupes, dossier médical, glycémie, rendez-vous, ordonnances et vaccinations.
        </p>
        <div class="mxv-actions-row">
          <button type="button" class="btn pri" data-mxv-action="read-page">Lire la page (Alt+R)</button>
          <button type="button" class="btn pri" data-mxv-action="toggle-mic">Parler / Micro (Alt+V)</button>
          <button type="button" class="btn" data-mxv-action="read-links">Lister les éléments (Alt+L)</button>
          <button type="button" class="btn" data-mxv-action="read-forms">Lire formulaires</button>
          <button type="button" class="btn" data-mxv-action="stop-speech">Arrêter (Alt+S)</button>
          <button type="button" class="btn" data-mxv-action="help">Aide vocale (Alt+H)</button>
        </div>
      </section>

      <div class="mxv-grid-2">
        <section class="card" aria-labelledby="voiceConsoleTitle">
          <div class="card-head">
            <div>
              <span class="eyebrow">Dialogue &amp; Commandes</span>
              <h2 id="voiceConsoleTitle">Parler ou envoyer une commande</h2>
            </div>
          </div>

          <form id="voiceCommandFrontForm" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=testCommand" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <div class="field">
              <label for="front_commande">Commande vocale ou question</label>
              <textarea id="front_commande" name="commande" rows="3" placeholder="Ex : créer un groupe, publier un post, ajouter un commentaire, modifier dossier médical, ajouter un antécédent, créer un carnet glycémie, prendre un rendez-vous, voir mes ordonnances..."><?= $e($valCmd) ?></textarea>
              <small class="err-msg" data-for="front_commande"><?= $e((string) ($errors['commande'] ?? '')) ?></small>
            </div>
            <div class="mxv-actions-row">
              <button type="button" class="btn" id="frontDictateBtn">Dicter au micro</button>
              <button type="submit" class="btn pri">Exécuter &amp; Écouter</button>
            </div>
          </form>

          <?php if ($cmdResult !== null): ?>
            <div class="mxv-result-box" role="status" aria-live="polite">
              <strong>Dernière réponse (<?= $e((string) $cmdResult['statut']) ?>) :</strong>
              <p><?= $e((string) $cmdResult['spoken_reply']) ?></p>
              <?php if ($cmdResult['target'] !== ''): ?>
                <a class="btn pri" href="<?= $e((string) $cmdResult['target']) ?>">Aller vers la destination</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <h3 class="mxv-subhead">Raccourcis clavier sur tout le site</h3>
          <ul class="mxv-shortcut-list">
            <li><strong>Alt + V</strong> (ou <strong>Alt + M</strong>) : Parler au microphone</li>
            <li><strong>Alt + R</strong> : Lire tout le contenu de la page</li>
            <li><strong>Alt + Flèche Bas / Haut</strong> : Parcourir et lire chaque élément (boutons, liens, champs, cartes)</li>
            <li><strong>Alt + Entrée</strong> : Activer / cliquer sur l’élément ciblé</li>
            <li><strong>Alt + F</strong> : Assistant vocal pour remplir le formulaire de la page</li>
            <li><strong>Alt + L</strong> : Lister et numéroter tous les liens/boutons</li>
            <li><strong>Alt + A</strong> : Activer / désactiver la lecture automatique</li>
            <li><strong>Alt + S</strong> : Arrêter immédiatement la voix</li>
          </ul>
        </section>

        <section class="card" aria-labelledby="voiceProfileTitle">
          <div class="card-head">
            <div>
              <span class="eyebrow">Profil d’accessibilité</span>
              <h2 id="voiceProfileTitle">Mes préférences vocales</h2>
            </div>
          </div>

          <form id="voiceProfileForm" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=saveProfile" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">

            <div class="mxv-grid-2">
              <div class="field">
                <label for="vp_nom">Nom</label>
                <input type="text" id="vp_nom" name="nom" value="<?= $e($valNom) ?>" placeholder="Votre nom">
                <small class="err-msg" data-for="vp_nom"><?= $e((string) ($errors['nom'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="vp_prenom">Prénom</label>
                <input type="text" id="vp_prenom" name="prenom" value="<?= $e($valPrenom) ?>" placeholder="Votre prénom">
                <small class="err-msg" data-for="vp_prenom"><?= $e((string) ($errors['prenom'] ?? '')) ?></small>
              </div>
            </div>

            <div class="mxv-grid-2">
              <div class="field">
                <label for="vp_langue">Langue de lecture &amp; voix</label>
                <select id="vp_langue" name="langue">
                  <option value="fr-FR"<?= $valLangue === 'fr-FR' ? ' selected' : '' ?>>Français (fr-FR)</option>
                  <option value="en-US"<?= $valLangue === 'en-US' ? ' selected' : '' ?>>English (en-US)</option>
                  <option value="ar-TN"<?= $valLangue === 'ar-TN' ? ' selected' : '' ?>>Arabe (ar-TN)</option>
                </select>
                <small class="err-msg" data-for="vp_langue"><?= $e((string) ($errors['langue'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="vp_contraste">Mode d’affichage visuel</label>
                <select id="vp_contraste" name="mode_contraste">
                  <option value="normal"<?= $valContraste === 'normal' ? ' selected' : '' ?>>Standard MediX</option>
                  <option value="haut_contraste"<?= $valContraste === 'haut_contraste' ? ' selected' : '' ?>>Haut contraste (Noir &amp; Jaune)</option>
                  <option value="sombre_contraste"<?= $valContraste === 'sombre_contraste' ? ' selected' : '' ?>>Contraste sombre renforcé</option>
                </select>
                <small class="err-msg" data-for="vp_contraste"><?= $e((string) ($errors['mode_contraste'] ?? '')) ?></small>
              </div>
            </div>

            <div class="mxv-grid-2">
              <div class="field">
                <label for="vp_vitesse">Vitesse de lecture (0.5 à 2.0)</label>
                <input type="text" id="vp_vitesse" name="vitesse" value="<?= $e($valVitesse) ?>" placeholder="1.0">
                <small class="err-msg" data-for="vp_vitesse"><?= $e((string) ($errors['vitesse'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="vp_tonalite">Tonalité de la voix (0.5 à 1.8)</label>
                <input type="text" id="vp_tonalite" name="tonalite" value="<?= $e($valTonalite) ?>" placeholder="1.0">
                <small class="err-msg" data-for="vp_tonalite"><?= $e((string) ($errors['tonalite'] ?? '')) ?></small>
              </div>
            </div>

            <div class="mxv-checks">
              <label class="mxv-check">
                <input type="checkbox" name="lecture_auto" value="1"<?= $valLectureAuto ? ' checked' : '' ?>>
                <span>Lire automatiquement chaque page et élément ciblé au clavier</span>
              </label>
              <label class="mxv-check">
                <input type="checkbox" name="confirmation_vocale" value="1"<?= $valConfirm ? ' checked' : '' ?>>
                <span>Confirmer vocalement chaque commande et changement</span>
              </label>
            </div>

            <div class="mxv-actions-row">
              <button type="submit" class="btn pri">Enregistrer mon profil vocal</button>
              <button type="button" class="btn" id="frontTestVoiceBtn">Tester la voix</button>
            </div>
          </form>
        </section>
      </div>

      <!-- ===================== 1. COMMUNAUTÉ : GROUPE, POST, COMMENTAIRE ===================== -->
      <section class="card" id="sec-create_group" aria-labelledby="commVoiceTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Communauté santé</span>
            <h2 id="commVoiceTitle">Créer un groupe, publier un post &amp; commenter</h2>
          </div>
          <div class="mxv-actions-row" style="margin-top:0">
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="create_group">Créer groupe par la voix</button>
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="publish_post">Publier post par la voix</button>
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="add_comment">Commenter par la voix</button>
          </div>
        </div>

        <div class="mxv-grid-2">
          <form class="mxv-action-form" data-action-form="create_group" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="voice_action" value="create_group">
            <h3>Créer un groupe</h3>
            <div class="field">
              <label for="cg_nom">Nom du groupe (3 à 50 caractères)</label>
              <input type="text" id="cg_nom" name="nom" value="<?= $e((string) ($oldGroup['nom'] ?? '')) ?>">
              <small class="err-msg" data-for="cg_nom"><?= $e((string) ($errors['create_group_nom'] ?? '')) ?></small>
            </div>
            <div class="field">
              <label for="cg_desc">Description (10 à 300 caractères)</label>
              <textarea id="cg_desc" name="description" rows="2"><?= $e((string) ($oldGroup['description'] ?? '')) ?></textarea>
              <small class="err-msg" data-for="cg_desc"><?= $e((string) ($errors['create_group_description'] ?? '')) ?></small>
            </div>
            <div class="field">
              <label for="cg_regles">Règles du groupe (10 à 500 caractères)</label>
              <textarea id="cg_regles" name="regles" rows="2"><?= $e((string) ($oldGroup['regles'] ?? '')) ?></textarea>
              <small class="err-msg" data-for="cg_regles"><?= $e((string) ($errors['create_group_regles'] ?? '')) ?></small>
            </div>
            <button type="submit" class="btn pri">Créer le groupe</button>
          </form>

          <form class="mxv-action-form" id="sec-publish_post" data-action-form="publish_post" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="voice_action" value="publish_post">
            <h3>Publier un post dans un groupe</h3>
            <div class="field">
              <label for="pp_groupe">Groupe (membre actif)</label>
              <select id="pp_groupe" name="groupe_id">
                <option value="">-- Choisir un groupe --</option>
                <?php foreach ($groups as $g): if (empty($g['est_membre'])) continue; ?>
                  <option value="<?= (int) $g['id'] ?>"<?= (int) ($oldPost['groupe_id'] ?? 0) === (int) $g['id'] ? ' selected' : '' ?>>
                    <?= $e((string) $g['nom']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="err-msg" data-for="pp_groupe"><?= $e((string) ($errors['publish_post_groupe_id'] ?? '')) ?></small>
            </div>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="pp_cat">Catégorie</label>
                <select id="pp_cat" name="categorie">
                  <?php foreach (VoiceActionController::POST_CATEGORIES as $cat): ?>
                    <option value="<?= $e($cat) ?>"<?= ($oldPost['categorie'] ?? 'Diabète') === $cat ? ' selected' : '' ?>><?= $e($cat) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="err-msg" data-for="pp_cat"><?= $e((string) ($errors['publish_post_categorie'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="pp_type">Type</label>
                <select id="pp_type" name="type_publication">
                  <?php foreach (VoiceActionController::POST_TYPES as $pt): ?>
                    <option value="<?= $e($pt) ?>"<?= ($oldPost['type_publication'] ?? 'question') === $pt ? ' selected' : '' ?>><?= $e(ucfirst($pt)) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="err-msg" data-for="pp_type"><?= $e((string) ($errors['publish_post_type_publication'] ?? '')) ?></small>
              </div>
            </div>
            <div class="field">
              <label for="pp_titre">Titre du post (5 à 150 caractères)</label>
              <input type="text" id="pp_titre" name="titre" value="<?= $e((string) ($oldPost['titre'] ?? '')) ?>">
              <small class="err-msg" data-for="pp_titre"><?= $e((string) ($errors['publish_post_titre'] ?? '')) ?></small>
            </div>
            <div class="field">
              <label for="pp_contenu">Contenu (10 caractères minimum)</label>
              <textarea id="pp_contenu" name="contenu" rows="2"><?= $e((string) ($oldPost['contenu'] ?? '')) ?></textarea>
              <small class="err-msg" data-for="pp_contenu"><?= $e((string) ($errors['publish_post_contenu'] ?? '')) ?></small>
            </div>
            <button type="submit" class="btn pri">Publier le post</button>
          </form>
        </div>

        <form class="mxv-action-form" id="sec-add_comment" style="margin-top:1rem" data-action-form="add_comment" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
          <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
          <input type="hidden" name="voice_action" value="add_comment">
          <h3>Ajouter un commentaire</h3>
          <div class="mxv-grid-2">
            <div class="field">
              <label for="ac_post">Publication</label>
              <select id="ac_post" name="id_publication">
                <option value="">-- Choisir une publication --</option>
                <?php foreach ($posts as $p): ?>
                  <option value="<?= (int) $p['id'] ?>"<?= (int) ($oldComment['id_publication'] ?? 0) === (int) $p['id'] ? ' selected' : '' ?>>
                    <?= $e($p['titre'] . ' (' . $p['groupe_nom'] . ')') ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="err-msg" data-for="ac_post"><?= $e((string) ($errors['add_comment_id_publication'] ?? '')) ?></small>
            </div>
            <div class="field">
              <label for="ac_contenu">Votre commentaire (2 caractères minimum)</label>
              <input type="text" id="ac_contenu" name="contenu" value="<?= $e((string) ($oldComment['contenu'] ?? '')) ?>">
              <small class="err-msg" data-for="ac_contenu"><?= $e((string) ($errors['add_comment_contenu'] ?? '')) ?></small>
            </div>
          </div>
          <button type="submit" class="btn pri">Publier le commentaire</button>
        </form>
      </section>

      <!-- ===================== 2. DOSSIER MÉDICAL & ANTÉCÉDENTS ===================== -->
      <section class="card" id="sec-save_dossier" aria-labelledby="dossierVoiceTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Dossier médical</span>
            <h2 id="dossierVoiceTitle">Modifier mon dossier médical &amp; ajouter un antécédent</h2>
          </div>
          <div class="mxv-actions-row" style="margin-top:0">
            <button type="button" class="btn" data-mxv-speak-cmd="lire mon dossier">Lire mon dossier</button>
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="save_dossier">Modifier par la voix</button>
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="add_antecedent">Ajouter antécédent par la voix</button>
          </div>
        </div>

        <div class="mxv-grid-2">
          <form class="mxv-action-form" data-action-form="save_dossier" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="voice_action" value="save_dossier">
            <h3>Modifier le dossier médical</h3>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="dm_groupe">Groupe sanguin</label>
                <select id="dm_groupe" name="groupe_sanguin">
                  <option value="">-- Non renseigné --</option>
                  <?php foreach (VoiceActionController::BLOOD_GROUPS as $bg): ?>
                    <option value="<?= $e($bg) ?>"<?= ($oldDossier['groupe_sanguin'] ?? '') === $bg ? ' selected' : '' ?>><?= $e($bg) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="err-msg" data-for="dm_groupe"><?= $e((string) ($errors['save_dossier_groupe_sanguin'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="dm_sexe">Sexe</label>
                <select id="dm_sexe" name="sexe">
                  <option value="">-- Non renseigné --</option>
                  <option value="M"<?= ($oldDossier['sexe'] ?? '') === 'M' ? ' selected' : '' ?>>Masculin (M)</option>
                  <option value="F"<?= ($oldDossier['sexe'] ?? '') === 'F' ? ' selected' : '' ?>>Féminin (F)</option>
                </select>
                <small class="err-msg" data-for="dm_sexe"><?= $e((string) ($errors['save_dossier_sexe'] ?? '')) ?></small>
              </div>
            </div>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="dm_taille">Taille (cm, 30 à 250)</label>
                <input type="text" id="dm_taille" name="taille_cm" value="<?= $e((string) ($oldDossier['taille_cm'] ?? '')) ?>">
                <small class="err-msg" data-for="dm_taille"><?= $e((string) ($errors['save_dossier_taille_cm'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="dm_poids">Poids (kg, 1 à 500)</label>
                <input type="text" id="dm_poids" name="poids_kg" value="<?= $e((string) ($oldDossier['poids_kg'] ?? '')) ?>">
                <small class="err-msg" data-for="dm_poids"><?= $e((string) ($errors['save_dossier_poids_kg'] ?? '')) ?></small>
              </div>
            </div>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="dm_tel">Téléphone</label>
                <input type="text" id="dm_tel" name="telephone" value="<?= $e((string) ($oldDossier['telephone'] ?? '')) ?>">
                <small class="err-msg" data-for="dm_tel"><?= $e((string) ($errors['save_dossier_telephone'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="dm_med">Médecin traitant</label>
                <input type="text" id="dm_med" name="medecin_traitant" value="<?= $e((string) ($oldDossier['medecin_traitant'] ?? '')) ?>">
                <small class="err-msg" data-for="dm_med"><?= $e((string) ($errors['save_dossier_medecin_traitant'] ?? '')) ?></small>
              </div>
            </div>
            <div class="field">
              <label for="dm_allergies">Allergies</label>
              <textarea id="dm_allergies" name="allergies" rows="2"><?= $e((string) ($oldDossier['allergies'] ?? '')) ?></textarea>
              <small class="err-msg" data-for="dm_allergies"><?= $e((string) ($errors['save_dossier_allergies'] ?? '')) ?></small>
            </div>
            <div class="field">
              <label for="dm_traitements">Traitements en cours</label>
              <textarea id="dm_traitements" name="traitements_en_cours" rows="2"><?= $e((string) ($oldDossier['traitements_en_cours'] ?? '')) ?></textarea>
              <small class="err-msg" data-for="dm_traitements"><?= $e((string) ($errors['save_dossier_traitements_en_cours'] ?? '')) ?></small>
            </div>
            <input type="hidden" name="date_naissance" value="<?= $e((string) ($oldDossier['date_naissance'] ?? '')) ?>">
            <input type="hidden" name="profession" value="<?= $e((string) ($oldDossier['profession'] ?? '')) ?>">
            <input type="hidden" name="contact_urgence_nom" value="<?= $e((string) ($oldDossier['contact_urgence_nom'] ?? '')) ?>">
            <input type="hidden" name="contact_urgence_tel" value="<?= $e((string) ($oldDossier['contact_urgence_tel'] ?? '')) ?>">
            <input type="hidden" name="numero_assurance" value="<?= $e((string) ($oldDossier['numero_assurance'] ?? '')) ?>">
            <button type="submit" class="btn pri">Enregistrer le dossier médical</button>
          </form>

          <div>
            <form class="mxv-action-form" id="sec-add_antecedent" data-action-form="add_antecedent" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <input type="hidden" name="voice_action" value="add_antecedent">
              <h3>Ajouter un antécédent médical</h3>
              <div class="field">
                <label for="ant_type">Type d’antécédent</label>
                <select id="ant_type" name="type">
                  <?php foreach (VoiceActionController::ANTECEDENT_TYPES as $k => $lbl): ?>
                    <option value="<?= $e($k) ?>"<?= ($oldAnt['type'] ?? '') === $k ? ' selected' : '' ?>><?= $e($lbl) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="err-msg" data-for="ant_type"><?= $e((string) ($errors['add_antecedent_type'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="ant_titre">Titre (2 à 150 caractères)</label>
                <input type="text" id="ant_titre" name="titre" value="<?= $e((string) ($oldAnt['titre'] ?? '')) ?>">
                <small class="err-msg" data-for="ant_titre"><?= $e((string) ($errors['add_antecedent_titre'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="ant_date">Date de l’événement (AAAA-MM-JJ, facultatif)</label>
                <input type="text" id="ant_date" name="date_evenement" placeholder="2024-05-10" value="<?= $e((string) ($oldAnt['date_evenement'] ?? '')) ?>">
                <small class="err-msg" data-for="ant_date"><?= $e((string) ($errors['add_antecedent_date_evenement'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="ant_desc">Description</label>
                <textarea id="ant_desc" name="description" rows="2"><?= $e((string) ($oldAnt['description'] ?? '')) ?></textarea>
                <small class="err-msg" data-for="ant_desc"><?= $e((string) ($errors['add_antecedent_description'] ?? '')) ?></small>
              </div>
              <button type="submit" class="btn pri">Ajouter l’antécédent</button>
            </form>

            <?php if ($antecedents !== []): ?>
              <h3 class="mxv-subhead">Mes antécédents (<?= count($antecedents) ?>)</h3>
              <ul class="mxv-shortcut-list">
                <?php foreach (array_slice($antecedents, 0, 5) as $ant): ?>
                  <li><strong><?= $e((string) $ant['titre']) ?></strong> (<?= $e((string) $ant['type']) ?><?= $ant['date_evenement'] ? ' · ' . $e((string) $ant['date_evenement']) : '' ?>)</li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- ===================== 3. SUIVI GLYCÉMIE : CRÉER & VOIR CARNET ===================== -->
      <section class="card" id="sec-create_glycemie_carnet" aria-labelledby="glyVoiceTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Suivi glycémique</span>
            <h2 id="glyVoiceTitle">Créer un carnet &amp; voir mes carnets glycémiques</h2>
          </div>
          <div class="mxv-actions-row" style="margin-top:0">
            <button type="button" class="btn" data-mxv-speak-cmd="voir mon carnet glycémie">Lire mes carnets</button>
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="create_glycemie_carnet">Créer carnet par la voix</button>
          </div>
        </div>

        <div class="mxv-grid-2">
          <form class="mxv-action-form" data-action-form="create_glycemie_carnet" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="voice_action" value="create_glycemie_carnet">
            <h3>Créer un carnet glycémique</h3>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="gly_nom">Nom du patient</label>
                <input type="text" id="gly_nom" name="patient_nom" value="<?= $e((string) ($oldGly['patient_nom'] ?? $userName)) ?>">
                <small class="err-msg" data-for="gly_nom"><?= $e((string) ($errors['create_glycemie_carnet_patient_nom'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="gly_type">Type de diabète</label>
                <select id="gly_type" name="type_diabete">
                  <?php foreach (VoiceActionController::DIABETES_TYPES as $dt): ?>
                    <option value="<?= $e($dt) ?>"<?= ($oldGly['type_diabete'] ?? 'Type 2') === $dt ? ' selected' : '' ?>><?= $e($dt) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="err-msg" data-for="gly_type"><?= $e((string) ($errors['create_glycemie_carnet_type_diabete'] ?? '')) ?></small>
              </div>
            </div>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="gly_min">Objectif minimum (g/L)</label>
                <input type="text" id="gly_min" name="objectif_min" value="<?= $e((string) ($oldGly['objectif_min'] ?? '0.70')) ?>">
                <small class="err-msg" data-for="gly_min"><?= $e((string) ($errors['create_glycemie_carnet_objectif_min'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="gly_max">Objectif maximum (g/L)</label>
                <input type="text" id="gly_max" name="objectif_max" value="<?= $e((string) ($oldGly['objectif_max'] ?? '1.20')) ?>">
                <small class="err-msg" data-for="gly_max"><?= $e((string) ($errors['create_glycemie_carnet_objectif_max'] ?? '')) ?></small>
              </div>
            </div>
            <div class="field">
              <label for="gly_rem">Remarques</label>
              <input type="text" id="gly_rem" name="remarques" value="<?= $e((string) ($oldGly['remarques'] ?? '')) ?>">
              <small class="err-msg" data-for="gly_rem"><?= $e((string) ($errors['create_glycemie_carnet_remarques'] ?? '')) ?></small>
            </div>
            <button type="submit" class="btn pri">Créer le carnet</button>
          </form>

          <div>
            <h3>Mes carnets glycémiques (<?= count($glyCarnets) ?>)</h3>
            <?php if ($glyCarnets === []): ?>
              <p class="muted">Aucun carnet glycémique enregistré.</p>
            <?php else: ?>
              <div class="mxv-table-wrap">
                <table class="mxv-table">
                  <thead>
                    <tr><th>Patient</th><th>Type</th><th>Objectif</th><th>Mesures</th><th>Ouvrir</th></tr>
                  </thead>
                  <tbody>
                    <?php foreach ($glyCarnets as $c): ?>
                      <tr>
                        <td><strong><?= $e((string) $c['patient_nom']) ?></strong></td>
                        <td><?= $e((string) $c['type_diabete']) ?></td>
                        <td><?= $e((string) $c['objectif_min']) ?> – <?= $e((string) $c['objectif_max']) ?> g/L</td>
                        <td><?= (int) $c['nb_mesures'] ?> (moy: <?= $c['moyenne'] !== null ? $e((string) $c['moyenne']) : '—' ?>)</td>
                        <td><a class="btn" href="index.php?page=ramez_glycimie&amp;controller=frontcarnet&amp;action=show&amp;c=carnet&amp;a=show&amp;id=<?= (int) $c['id'] ?>">Voir</a></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- ===================== 4. RENDEZ-VOUS & ORDONNANCES ===================== -->
      <section class="card" id="sec-book_rdv" aria-labelledby="rdvVoiceTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Rendez-vous &amp; Ordonnances</span>
            <h2 id="rdvVoiceTitle">Prendre un rendez-vous, voir mes RDV &amp; mes ordonnances</h2>
          </div>
          <div class="mxv-actions-row" style="margin-top:0">
            <button type="button" class="btn" data-mxv-speak-cmd="voir mes rendez-vous">Lire mes RDV</button>
            <button type="button" class="btn" data-mxv-speak-cmd="voir mes ordonnances">Lire mes ordonnances</button>
            <button type="button" class="btn pri mxv-wizard-trigger" data-wizard="book_rdv">Prendre RDV par la voix</button>
          </div>
        </div>

        <div class="mxv-grid-2">
          <form class="mxv-action-form" data-action-form="book_rdv" method="POST" action="index.php?page=voice&amp;controller=front&amp;action=performAction" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="voice_action" value="book_rdv">
            <h3>Prendre un rendez-vous</h3>
            <div class="field">
              <label for="rdv_med">Médecin</label>
              <select id="rdv_med" name="medecin_id">
                <option value="">-- Choisir un médecin --</option>
                <?php foreach ($doctors as $doc): ?>
                  <option value="<?= (int) $doc['id'] ?>"<?= (int) ($oldRdv['medecin_id'] ?? 0) === (int) $doc['id'] ? ' selected' : '' ?>>
                    Dr <?= $e($doc['prenom'] . ' ' . $doc['nom'] . ' — ' . $doc['specialite']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="err-msg" data-for="rdv_med"><?= $e((string) ($errors['book_rdv_medecin_id'] ?? '')) ?></small>
            </div>
            <div class="mxv-grid-2">
              <div class="field">
                <label for="rdv_date">Date (AAAA-MM-JJ)</label>
                <input type="text" id="rdv_date" name="date" placeholder="2026-12-31" value="<?= $e((string) ($oldRdv['date'] ?? date('Y-m-d', strtotime('+1 day')))) ?>">
                <small class="err-msg" data-for="rdv_date"><?= $e((string) ($errors['book_rdv_date'] ?? '')) ?></small>
              </div>
              <div class="field">
                <label for="rdv_heure">Créneau horaire</label>
                <select id="rdv_heure" name="heure">
                  <?php foreach ($rdvSlots as $slot): ?>
                    <option value="<?= $e($slot) ?>"<?= ($oldRdv['heure'] ?? '09:00') === $slot ? ' selected' : '' ?>><?= $e($slot) ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="err-msg" data-for="rdv_heure"><?= $e((string) ($errors['book_rdv_heure'] ?? '')) ?></small>
              </div>
            </div>
            <div class="field">
              <label for="rdv_motif">Motif (5 caractères minimum)</label>
              <input type="text" id="rdv_motif" name="motif" value="<?= $e((string) ($oldRdv['motif'] ?? '')) ?>" placeholder="Consultation de contrôle">
              <small class="err-msg" data-for="rdv_motif"><?= $e((string) ($errors['book_rdv_motif'] ?? '')) ?></small>
            </div>
            <button type="submit" class="btn pri">Confirmer le rendez-vous</button>
          </form>

          <div>
            <h3>Tous mes rendez-vous (<?= count($rdvList) ?>)</h3>
            <?php if ($rdvList === []): ?>
              <p class="muted">Aucun rendez-vous.</p>
            <?php else: ?>
              <div class="mxv-table-wrap">
                <table class="mxv-table">
                  <thead><tr><th>Date</th><th>Médecin</th><th>Motif</th><th>Statut</th></tr></thead>
                  <tbody>
                    <?php foreach ($rdvList as $r): ?>
                      <tr>
                        <td><?= $e((string) $r['date_heure']) ?></td>
                        <td>Dr <?= $e($r['medecin_prenom'] . ' ' . $r['medecin_nom']) ?></td>
                        <td><?= $e((string) $r['motif']) ?></td>
                        <td><span class="chip prog"><?= $e((string) $r['statut']) ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>

            <h3 class="mxv-subhead">Toutes mes ordonnances (<?= count($ordList) ?>)</h3>
            <?php if ($ordList === []): ?>
              <p class="muted">Aucune ordonnance enregistrée.</p>
            <?php else: ?>
              <div class="mxv-table-wrap">
                <table class="mxv-table">
                  <thead><tr><th>Date</th><th>Médecin</th><th>Diagnostic</th><th>Médicaments</th></tr></thead>
                  <tbody>
                    <?php foreach ($ordList as $o): ?>
                      <tr>
                        <td><?= $e((string) $o['date_emission']) ?></td>
                        <td>Dr <?= $e($o['medecin_prenom'] . ' ' . $o['medecin_nom']) ?></td>
                        <td><?= $e((string) $o['diagnostic']) ?></td>
                        <td><?= count($o['lignes'] ?? []) ?> ligne(s)</td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- ===================== 5. VACCINATION : VOIR MON CARNET ===================== -->
      <section class="card" aria-labelledby="vacVoiceTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Vaccinations</span>
            <h2 id="vacVoiceTitle">Mon carnet de vaccination</h2>
          </div>
          <div class="mxv-actions-row" style="margin-top:0">
            <button type="button" class="btn pri" data-mxv-speak-cmd="voir mon carnet de vaccination">Lire mon carnet de vaccination</button>
            <a class="btn" href="index.php?page=thamer_vaccination">Ouvrir l’espace vaccination</a>
          </div>
        </div>
        <?php if (!$vacCarnet): ?>
          <p class="muted">Aucun carnet de vaccination associé à votre compte.</p>
        <?php else: ?>
          <p>
            <strong>Patient :</strong> <?= $e($vacCarnet['prenom'] . ' ' . $vacCarnet['nom']) ?> ·
            <strong>Groupe sanguin :</strong> <?= $e((string) ($vacCarnet['groupe'] ?: 'Non renseigné')) ?> ·
            <strong>Allergies :</strong> <?= $e((string) ($vacCarnet['allergies'] ?: 'Aucune')) ?>
          </p>
          <?php if ($vacList !== []): ?>
            <div class="mxv-table-wrap" style="margin-top:.75rem">
              <table class="mxv-table">
                <thead><tr><th>Vaccin</th><th>Dose</th><th>Date</th><th>Prochaine</th><th>Statut</th></tr></thead>
                <tbody>
                  <?php foreach ($vacList as $v): ?>
                    <tr>
                      <td><strong><?= $e((string) $v['vaccin']) ?></strong></td>
                      <td><?= (int) $v['dose'] ?></td>
                      <td><?= $e((string) $v['date_vaccin']) ?></td>
                      <td><?= $e((string) ($v['prochaine'] ?: '—')) ?></td>
                      <td><span class="chip <?= !empty($v['fait']) ? 'ok' : 'prog' ?>"><?= !empty($v['fait']) ? 'Effectuée' : 'À faire' ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </section>

      <section class="card" aria-labelledby="voiceCmdCatalogTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Répertoire vocal</span>
            <h2 id="voiceCmdCatalogTitle">Commandes disponibles pour votre rôle (<?= count($commands) ?>)</h2>
          </div>
        </div>
        <div class="mxv-table-wrap">
          <table class="mxv-table">
            <thead>
              <tr>
                <th>Phrase à dire</th>
                <th>Type</th>
                <th>Description</th>
                <th>Essayer</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($commands as $cmd): ?>
                <tr>
                  <td><strong>« <?= $e($cmd->getPhrase()) ?> »</strong></td>
                  <td><span class="chip prog"><?= $e($cmd->getActionType()) ?></span></td>
                  <td><?= $e($cmd->getDescription()) ?></td>
                  <td>
                    <button type="button" class="btn mxv-try-cmd" data-cmd="<?= $e($cmd->getPhrase()) ?>">Lancer</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="card" aria-labelledby="voiceHistoryTitle">
        <div class="card-head">
          <div>
            <span class="eyebrow">Journal personnel</span>
            <h2 id="voiceHistoryTitle">Dernières interactions vocales</h2>
          </div>
          <?php if ($logs !== []): ?>
            <form method="POST" action="index.php?page=voice&amp;controller=front&amp;action=clearHistory" novalidate>
              <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
              <button type="submit" class="btn">Effacer l’historique</button>
            </form>
          <?php endif; ?>
        </div>
        <?php if ($logs === []): ?>
          <p class="muted">Aucune commande vocale enregistrée pour le moment.</p>
        <?php else: ?>
          <div class="mxv-table-wrap">
            <table class="mxv-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Utilisateur</th>
                  <th>Commande dite</th>
                  <th>Réponse vocale</th>
                  <th>Statut</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($logs as $log): ?>
                  <tr>
                    <td><?= $e($log->getCreatedAt()) ?></td>
                    <td><?= $e(trim($log->getPrenom() . ' ' . $log->getNom())) ?></td>
                    <td><?= $e($log->getCommandeTexte()) ?></td>
                    <td><?= $e($log->getReponseTexte()) ?></td>
                    <td><span class="chip <?= $log->getStatut() === 'succes' ? 'ok' : 'bad' ?>"><?= $e($log->getStatut()) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </main>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/dashboard-ui.js" defer></script>
<script src="<?= BASE_URL ?>/js/voice-forms.js?v=2" defer></script>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
</body>
</html>
