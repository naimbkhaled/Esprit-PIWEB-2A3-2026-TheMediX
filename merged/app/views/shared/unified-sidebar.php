<?php
$mxRole = class_exists('MergedAuth') ? MergedAuth::role() : (string) ($_SESSION['merged_role'] ?? '');
$mxUser = (string) ($_SESSION['merged_name'] ?? 'Utilisateur');
$mxTasks = class_exists('MergedAuth') ? MergedAuth::availableTasks() : [];
$mxCurrentTask = strtolower((string) ($_GET['page'] ?? 'dashboard'));
$mxCtrl = strtolower((string) ($_GET['controller'] ?? ''));
$mxAct = strtolower((string) ($_GET['action'] ?? 'index'));

$mxRoleLabels = [
    'admin' => 'Administrateur',
    'doctor' => 'Médecin',
    'patient' => 'Patient',
];
$mxRoleLabel = $mxRoleLabels[$mxRole] ?? ucfirst($mxRole);

$mxParts = preg_split('/\s+/u', trim($mxUser), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$mxInitials = count($mxParts) >= 2
    ? mb_strtoupper(mb_substr($mxParts[0], 0, 1) . mb_substr($mxParts[count($mxParts) - 1], 0, 1))
    : mb_strtoupper(mb_substr($mxUser !== '' ? $mxUser : 'MX', 0, 2));

$mxGabsiOnglet = strtolower((string) ($_GET['onglet'] ?? 'tous'));
$mxRamezC = strtolower((string) ($_GET['c'] ?? ''));
$mxRamezA = strtolower((string) ($_GET['a'] ?? 'index'));
if ($mxRamezC === '') {
    if (str_contains($mxCtrl, 'stat')) {
        $mxRamezC = 'stat';
    } elseif (str_contains($mxCtrl, 'mesure')) {
        $mxRamezC = 'mesure';
    } else {
        $mxRamezC = 'carnet';
    }
}
$mxThamerPage = strtolower((string) ($_GET['tache_page'] ?? ($mxRole === 'patient' ? 'carnet' : 'overview')));
$mxReportsCount = isset($pendingReports) ? (int) $pendingReports : 0;

$mxSubmenus = [
    'abdo_article' => [
        'admin' => [
            ['label' => 'Gestion des articles', 'url' => 'index.php?page=abdo_article&controller=adminarticle&action=index', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'adminarticle' && $mxAct === 'index'],
            ['label' => 'Nouvel article', 'url' => 'index.php?page=abdo_article&controller=adminarticle&action=create', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'adminarticle' && $mxAct === 'create'],
            ['label' => 'Catégories', 'url' => 'index.php?page=abdo_article&controller=admincategory&action=index', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'admincategory'],
            ['label' => 'Glycémie', 'url' => 'index.php?page=abdo_article&controller=adminglycemie&action=index', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'adminglycemie'],
            ['label' => 'Validation articles', 'url' => 'index.php?page=abdo_article&controller=adminarticle&action=review', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'adminarticle' && $mxAct === 'review'],
            ['label' => 'Médecins & patients', 'url' => 'index.php?page=abdo_article&controller=admindoctor&action=index', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'admindoctor'],
            ['label' => 'Voir le site', 'url' => 'index.php?page=abdo_article&controller=article&action=index', 'active' => $mxCurrentTask === 'abdo_article' && in_array($mxCtrl, ['article', 'glycemie'], true)],
        ],
        'doctor' => [
            ['label' => 'Mes articles', 'url' => 'index.php?page=abdo_article&controller=doctor&action=articles', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'doctor' && str_contains($mxAct, 'article')],
            ['label' => 'Patients', 'url' => 'index.php?page=abdo_article&controller=doctor&action=patients', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'doctor' && in_array($mxAct, ['patients', 'patient'], true)],
            ['label' => 'Alertes glycémie', 'url' => 'index.php?page=abdo_article&controller=doctor&action=alerts', 'active' => $mxCurrentTask === 'abdo_article' && $mxCtrl === 'doctor' && $mxAct === 'alerts'],
            ['label' => 'Voir le site MediX', 'url' => 'index.php?page=abdo_article&controller=article&action=index', 'active' => $mxCurrentTask === 'abdo_article' && in_array($mxCtrl, ['article', 'glycemie'], true)],
        ],
    ],
    'gabsi_community_and_forum' => [
        'admin' => [
            ['label' => 'Statistiques', 'url' => 'index.php?page=gabsi_community_and_forum&controller=admin&action=dashboard', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'admin' && $mxAct === 'dashboard'],
            ['label' => 'Groupes', 'url' => 'index.php?page=gabsi_community_and_forum&controller=admin&action=index', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'admin' && in_array($mxAct, ['index', 'groupedetail'], true)],
            ['label' => 'Publications', 'url' => 'index.php?page=gabsi_community_and_forum&controller=admin&action=publications', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'admin' && in_array($mxAct, ['publications', 'publicationdetail'], true)],
            ['label' => 'Signalements', 'url' => 'index.php?page=gabsi_community_and_forum&controller=admin&action=signalements', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'admin' && $mxAct === 'signalements', 'badge' => $mxReportsCount],
        ],
        'patient' => [
            ['label' => 'Tous les groupes', 'url' => 'index.php?page=gabsi_community_and_forum&controller=groupe&action=index', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'groupe' && $mxAct === 'index' && $mxGabsiOnglet === 'tous'],
            ['label' => 'Mes groupes créés', 'url' => 'index.php?page=gabsi_community_and_forum&controller=groupe&action=index&onglet=crees', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'groupe' && $mxAct === 'index' && $mxGabsiOnglet === 'crees'],
            ['label' => 'Groupes rejoints', 'url' => 'index.php?page=gabsi_community_and_forum&controller=groupe&action=index&onglet=rejoints', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'groupe' && $mxAct === 'index' && $mxGabsiOnglet === 'rejoints'],
            ['label' => 'Créer un groupe', 'url' => 'index.php?page=gabsi_community_and_forum&controller=groupe&action=form', 'active' => $mxCurrentTask === 'gabsi_community_and_forum' && $mxCtrl === 'groupe' && $mxAct === 'form'],
        ],
    ],
    'mezen_rendez_vous' => [
        'admin' => [
            ['label' => 'Tableau de bord', 'url' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=index', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'admindashboard' && $mxAct === 'index'],
            ['label' => 'Tous les utilisateurs', 'url' => 'index.php?page=mezen_rendez_vous&controller=user&action=adminList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'user' && in_array($mxAct, ['adminlist', 'admineditform'], true)],
            ['label' => 'Médecins', 'url' => 'index.php?page=mezen_rendez_vous&controller=user&action=adminDoctors', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'user' && $mxAct === 'admindoctors'],
            ['label' => 'Patients', 'url' => 'index.php?page=mezen_rendez_vous&controller=user&action=adminPatients', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'user' && $mxAct === 'adminpatients'],
            ['label' => 'Ajouter un utilisateur', 'url' => 'index.php?page=mezen_rendez_vous&controller=user&action=adminCreateForm', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'user' && $mxAct === 'admincreateform'],
            ['label' => 'Tous les rendez-vous', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=adminList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && in_array($mxAct, ['adminlist', 'adminshow'], true)],
            ['label' => 'RDV par statut', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=adminByStatus', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && $mxAct === 'adminbystatus'],
            ['label' => 'Toutes les ordonnances', 'url' => 'index.php?page=mezen_rendez_vous&controller=ordonnance&action=adminList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'ordonnance' && in_array($mxAct, ['adminlist', 'adminshow'], true)],
            ['label' => 'Stats rendez-vous', 'url' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=statsRdv', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'admindashboard' && $mxAct === 'statsrdv'],
            ['label' => 'Stats médecins', 'url' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=statsDoctors', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'admindashboard' && $mxAct === 'statsdoctors'],
            ['label' => 'Stats médicaments', 'url' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=statsMeds', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'admindashboard' && $mxAct === 'statsmeds'],
            ['label' => 'Mon profil', 'url' => 'index.php?page=mezen_rendez_vous&controller=profile&action=index', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'profile'],
        ],
        'doctor' => [
            ['label' => 'Tableau de bord', 'url' => 'index.php?page=mezen_rendez_vous&controller=doctordashboard&action=index', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'doctordashboard'],
            ['label' => 'Agenda du jour', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=doctorToday', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && $mxAct === 'doctortoday'],
            ['label' => 'Demandes en attente', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=doctorPending', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && $mxAct === 'doctorpending'],
            ['label' => 'Historique RDV', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=doctorHistory', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && in_array($mxAct, ['doctorhistory', 'doctorshow'], true)],
            ['label' => 'Mes patients', 'url' => 'index.php?page=mezen_rendez_vous&controller=user&action=doctorPatients', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'user' && in_array($mxAct, ['doctorpatients', 'doctorpatientshow'], true)],
            ['label' => 'Toutes les ordonnances', 'url' => 'index.php?page=mezen_rendez_vous&controller=ordonnance&action=doctorList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'ordonnance' && in_array($mxAct, ['doctorlist', 'doctorshow', 'doctoreditform'], true)],
            ['label' => 'Nouvelle ordonnance', 'url' => 'index.php?page=mezen_rendez_vous&controller=ordonnance&action=doctorCreateForm', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'ordonnance' && $mxAct === 'doctorcreateform'],
            ['label' => 'Mon profil', 'url' => 'index.php?page=mezen_rendez_vous&controller=profile&action=index', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'profile'],
        ],
        'patient' => [
            ['label' => 'Tableau de bord', 'url' => 'index.php?page=mezen_rendez_vous&controller=patientdashboard&action=index', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'patientdashboard'],
            ['label' => 'Mes rendez-vous', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=patientList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && in_array($mxAct, ['patientlist', 'patientshow', 'patienteditform'], true)],
            ['label' => 'Prendre un rendez-vous', 'url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=patientCreateForm', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'rendezvous' && $mxAct === 'patientcreateform'],
            ['label' => 'Fiches de préparation', 'url' => 'index.php?page=mezen_rendez_vous&controller=ficherendezvous&action=patientList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'ficherendezvous'],
            ['label' => 'Mes ordonnances', 'url' => 'index.php?page=mezen_rendez_vous&controller=ordonnance&action=patientList', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'ordonnance'],
            ['label' => 'Mon profil', 'url' => 'index.php?page=mezen_rendez_vous&controller=profile&action=index', 'active' => $mxCurrentTask === 'mezen_rendez_vous' && $mxCtrl === 'profile'],
        ],
    ],
    'naim_doissier_medicale' => [
        'admin' => [
            ['label' => 'Statistiques', 'url' => 'index.php?page=naim_doissier_medicale&action=admin_overview', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && in_array($mxAct, ['admin_overview', 'home'], true)],
            ['label' => 'Utilisateurs & rôles', 'url' => 'index.php?page=naim_doissier_medicale&action=admin_users', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && $mxAct === 'admin_users'],
            ['label' => 'Dossiers médicaux', 'url' => 'index.php?page=naim_doissier_medicale&action=admin_dossiers', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && in_array($mxAct, ['admin_dossiers', 'admin_dossier'], true)],
            ['label' => 'Antécédents', 'url' => 'index.php?page=naim_doissier_medicale&action=admin_antecedents', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && $mxAct === 'admin_antecedents'],
            ['label' => 'Notes de consultation', 'url' => 'index.php?page=naim_doissier_medicale&action=admin_notes', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && $mxAct === 'admin_notes'],
        ],
        'doctor' => [
            ['label' => 'Patients', 'url' => 'index.php?page=naim_doissier_medicale&action=doctor', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && in_array($mxAct, ['doctor', 'doctor_patient', 'home'], true)],
        ],
        'patient' => [
            ['label' => 'Accueil', 'url' => 'index.php?page=naim_doissier_medicale&action=dashboard', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && in_array($mxAct, ['dashboard', 'profile', 'home'], true)],
            ['label' => 'Mon dossier', 'url' => 'index.php?page=naim_doissier_medicale&action=dossier', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && $mxAct === 'dossier'],
            ['label' => 'Antécédents', 'url' => 'index.php?page=naim_doissier_medicale&action=antecedents', 'active' => $mxCurrentTask === 'naim_doissier_medicale' && in_array($mxAct, ['antecedents', 'antecedent_edit'], true)],
        ],
    ],
    'ramez_glycimie' => [
        'admin' => [
            ['label' => 'Statistiques', 'url' => 'index.php?page=ramez_glycimie&controller=backstat&action=index&c=stat', 'active' => $mxCurrentTask === 'ramez_glycimie' && $mxRamezC === 'stat'],
            ['label' => 'Carnets', 'url' => 'index.php?page=ramez_glycimie&controller=backcarnet&action=index&c=carnet', 'active' => $mxCurrentTask === 'ramez_glycimie' && $mxRamezC === 'carnet'],
            ['label' => 'Mesures', 'url' => 'index.php?page=ramez_glycimie&controller=backmesure&action=index&c=mesure', 'active' => $mxCurrentTask === 'ramez_glycimie' && $mxRamezC === 'mesure'],
        ],
        'patient' => [
            ['label' => 'Mes carnets', 'url' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=index&c=carnet', 'active' => $mxCurrentTask === 'ramez_glycimie' && $mxRamezC === 'carnet' && $mxRamezA !== 'create'],
            ['label' => 'Nouveau carnet', 'url' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=index&c=carnet&a=create', 'active' => $mxCurrentTask === 'ramez_glycimie' && $mxRamezC === 'carnet' && $mxRamezA === 'create'],
        ],
    ],
    'thamer_vaccination' => [
        'admin' => [
            ['label' => 'Statistiques', 'url' => 'index.php?page=thamer_vaccination&space=admin&tache_page=overview', 'active' => $mxCurrentTask === 'thamer_vaccination' && $mxThamerPage === 'overview'],
            ['label' => 'Vaccinations', 'url' => 'index.php?page=thamer_vaccination&space=admin&tache_page=vaccinations', 'active' => $mxCurrentTask === 'thamer_vaccination' && $mxThamerPage === 'vaccinations'],
            ['label' => 'Carnets', 'url' => 'index.php?page=thamer_vaccination&space=admin&tache_page=carnets', 'active' => $mxCurrentTask === 'thamer_vaccination' && $mxThamerPage === 'carnets'],
        ],
        'doctor' => [
            ['label' => 'Aperçu', 'url' => 'index.php?page=thamer_vaccination&space=doctor&tache_page=overview', 'active' => $mxCurrentTask === 'thamer_vaccination' && $mxThamerPage === 'overview'],
            ['label' => 'Carnets', 'url' => 'index.php?page=thamer_vaccination&space=doctor&tache_page=carnets', 'active' => $mxCurrentTask === 'thamer_vaccination' && in_array($mxThamerPage, ['carnets', 'carnet'], true)],
            ['label' => 'Vaccinations', 'url' => 'index.php?page=thamer_vaccination&space=doctor&tache_page=vaccinations', 'active' => $mxCurrentTask === 'thamer_vaccination' && $mxThamerPage === 'vaccinations'],
        ],
        'patient' => [
            ['label' => 'Mon carnet', 'url' => 'index.php?page=thamer_vaccination&space=patient&tache_page=carnet', 'active' => $mxCurrentTask === 'thamer_vaccination'],
        ],
    ],
];

$mxTaskIconPaths = [
    'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'stethoscope' => '<path d="M4.5 4v5a4.5 4.5 0 0 0 9 0V4"/><path d="M9 13.5V16a5 5 0 0 0 10 0v-2"/><circle cx="19" cy="12" r="2"/>',
    'heart' => '<path d="M19.5 12.572l-7.5 7.428-7.5-7.428A5 5 0 1 1 12 6.006a5 5 0 1 1 7.5 6.572z"/>',
    'shield' => '<path d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z"/>',
];
?>
<div class="mx-backdrop" id="mxBackdrop" aria-hidden="true"></div>
<button type="button" class="mx-mob-btn" id="mxMobToggle" aria-controls="mxSidebar" aria-expanded="false">
  <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
  <span>Menu</span>
</button>

<aside class="mx-sidebar" id="mxSidebar" aria-label="Navigation générale The MediX">
  <div class="mx-sb-head">
    <a class="mx-brand" href="index.php?page=dashboard">
      <span class="mx-brand-mark">M</span>
      <span class="mx-brand-text">
        <span>The MediX</span>
        <small>Portail unifié</small>
      </span>
    </a>
    <button type="button" class="mx-close-btn" id="mxCloseBtn" aria-label="Fermer le menu">
      <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
  </div>

  <div class="mx-user-card">
    <span class="mx-user-av"><?= htmlspecialchars($mxInitials, ENT_QUOTES, 'UTF-8') ?></span>
    <div class="mx-user-meta">
      <strong><?= htmlspecialchars($mxUser, ENT_QUOTES, 'UTF-8') ?></strong>
      <span><?= htmlspecialchars($mxRoleLabel, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
  </div>

  <nav class="mx-nav-scroll" aria-label="Applications et sections">
    <a class="mx-home-link<?= $mxCurrentTask === 'dashboard' ? ' is-active' : '' ?>" href="index.php?page=dashboard">
      <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>
      <span>Tableau de bord général</span>
    </a>

    <div class="mx-section-label">Applications (<?= count($mxTasks) ?>)</div>

    <?php foreach ($mxTasks as $task):
      $taskKey = (string) $task['task'];
      $isCurrent = $taskKey === $mxCurrentTask;
      $subItems = $mxSubmenus[$taskKey][$mxRole] ?? [];
      $iconSvg = $mxTaskIconPaths[$task['icon']] ?? $mxTaskIconPaths['activity'];
    ?>
      <div class="mx-task-group<?= $isCurrent ? ' is-current is-open' : '' ?>">
        <div class="mx-task-row">
          <a class="mx-task-link" href="<?= htmlspecialchars($task['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>>
            <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><?= $iconSvg ?></svg>
            <span><?= htmlspecialchars($task['label'], ENT_QUOTES, 'UTF-8') ?></span>
          </a>
          <?php if (!empty($subItems)): ?>
            <button type="button"
                    class="mx-task-toggle"
                    aria-expanded="<?= $isCurrent ? 'true' : 'false' ?>"
                    aria-label="Afficher les sections de <?= htmlspecialchars($task['label'], ENT_QUOTES, 'UTF-8') ?>">
              <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
          <?php endif; ?>
        </div>
        <?php if (!empty($subItems)): ?>
          <div class="mx-subnav">
            <?php foreach ($subItems as $sub): ?>
              <a class="mx-sublink<?= !empty($sub['active']) ? ' is-active' : '' ?>"
                 href="<?= htmlspecialchars($sub['url'], ENT_QUOTES, 'UTF-8') ?>"<?= !empty($sub['active']) ? ' aria-current="page"' : '' ?>>
                <span><?= htmlspecialchars($sub['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (!empty($sub['badge'])): ?>
                  <span class="mx-badge"><?= (int) $sub['badge'] ?></span>
                <?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div class="mx-section-label">Accessibilité</div>
    <div class="mx-task-group<?= $mxCurrentTask === 'voice' ? ' is-current is-open' : '' ?>">
      <div class="mx-task-row">
        <a class="mx-task-link" href="index.php?page=voice&amp;controller=front&amp;action=index"<?= $mxCurrentTask === 'voice' && $mxCtrl !== 'back' ? ' aria-current="page"' : '' ?>>
          <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
          <span>Assistant Vocal</span>
        </a>
        <?php if ($mxRole === 'admin'): ?>
          <button type="button"
                  class="mx-task-toggle"
                  aria-expanded="<?= $mxCurrentTask === 'voice' ? 'true' : 'false' ?>"
                  aria-label="Afficher les sections Accessibilité vocale">
            <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        <?php endif; ?>
      </div>
      <?php if ($mxRole === 'admin'): ?>
        <div class="mx-subnav">
          <a class="mx-sublink<?= $mxCurrentTask === 'voice' && $mxCtrl !== 'back' ? ' is-active' : '' ?>" href="index.php?page=voice&amp;controller=front&amp;action=index">
            <span>Espace vocal (Front)</span>
          </a>
          <a class="mx-sublink<?= $mxCurrentTask === 'voice' && $mxCtrl === 'back' ? ' is-active' : '' ?>" href="index.php?page=voice&amp;controller=back&amp;action=index">
            <span>Admin commandes (Back)</span>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </nav>

  <div class="mx-sb-foot">
    <a class="mx-logout-link" href="index.php?page=logout">
      <svg class="mx-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      <span>Déconnexion</span>
    </a>
  </div>
</aside>
