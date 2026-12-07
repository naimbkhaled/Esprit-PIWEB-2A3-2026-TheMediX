<?php
// =============================================================================
// THE MEDIX - ROUTEUR & FRONT CONTROLLER : index.php?page=...
// =============================================================================
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

spl_autoload_register(function ($classe) {
    foreach (['Controllers', 'Models'] as $dossier) {
        $f = __DIR__ . "/$dossier/$classe.php";
        if (is_file($f)) {
            require_once $f;
            return;
        }
    }
});

$routes = [
    // FRONT OFFICE — Espace Patient
    'home'                        => ['GroupeController', 'home'],
    'groupes'                     => ['GroupeController', 'index'],
    'groupes-search'              => ['GroupeController', 'liveSearch'],
    'groupes-export'              => ['GroupeController', 'export'],
    'groupe-form'                 => ['GroupeController', 'form'],
    'groupe-save'                 => ['GroupeController', 'save'],
    'groupe-delete'               => ['GroupeController', 'delete'],
    'groupe-detail'               => ['GroupeController', 'detail'],
    'groupe-publications-search'  => ['GroupeController', 'publicationsSearch'],
    'users-search'                => ['GroupeController', 'usersSearch'],
    'groupe-join'                 => ['GroupeController', 'join'],
    'groupe-leave'                => ['GroupeController', 'leave'],
    'groupe-adhesion-approve'     => ['GroupeController', 'approveAdhesion'],
    'groupe-adhesion-reject'      => ['GroupeController', 'rejectAdhesion'],
    'groupe-invite'               => ['GroupeController', 'invite'],

    // FRONT OFFICE — Publications & Commentaires
    'publication-form'            => ['PublicationController', 'form'],
    'publication-save'            => ['PublicationController', 'save'],
    'publication-delete'          => ['PublicationController', 'delete'],
    'publication-detail'          => ['PublicationController', 'detail'],
    'publication-like'            => ['PublicationController', 'toggleLike'],
    'publication-report'          => ['PublicationController', 'report'],

    'commentaire-save'            => ['CommentaireController', 'save'],
    'commentaire-delete'          => ['CommentaireController', 'delete'],
    'commentaire-like'            => ['CommentaireController', 'toggleLike'],
    'commentaire-report'          => ['CommentaireController', 'report'],

    // BACK OFFICE — Espace Administrateur
    'admin-login'                 => ['AdminController', 'login'],
    'admin-logout'                => ['AdminController', 'logout'],
    'admin-dashboard'             => ['AdminController', 'dashboard'],
    'admin-groupes'               => ['AdminController', 'index'],
    'admin-groupes-search'        => ['AdminController', 'groupesSearch'],
    'admin-groupes-export'        => ['AdminController', 'exportGroupes'],
    'admin-groupe-detail'         => ['AdminController', 'groupeDetail'],
    'admin-groupe-pubs-search'    => ['AdminController', 'groupePubsSearch'],
    'admin-approve'               => ['AdminController', 'approveGroup'],
    'admin-reject'                => ['AdminController', 'rejectGroup'],
    'admin-block'                 => ['AdminController', 'blockGroup'],
    'admin-group-delete'          => ['AdminController', 'deleteGroup'],

    'admin-publications'          => ['AdminController', 'publications'],
    'admin-publications-search'   => ['AdminController', 'publicationsSearch'],
    'admin-publications-export'   => ['AdminController', 'exportPublications'],
    'admin-publication-detail'    => ['AdminController', 'publicationDetail'],
    'admin-pub-hide'              => ['AdminController', 'toggleHidePub'],
    'admin-pub-delete'            => ['AdminController', 'deletePub'],

    'admin-comm-hide'             => ['AdminController', 'toggleHideComm'],
    'admin-comm-delete'           => ['AdminController', 'deleteComm'],
    'admin-commentaires-export'   => ['AdminController', 'exportCommentaires'],

    'admin-signalements'          => ['AdminController', 'signalements'],
    'admin-report-pub-resolve'    => ['AdminController', 'resolvePubReport'],
    'admin-report-comm-resolve'   => ['AdminController', 'resolveCommReport'],
];

$page = $_GET['page'] ?? 'groupes';

if (!isset($routes[$page])) {
    http_response_code(404);
    die('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Page non trouvée</title><link rel="stylesheet" href="assets/css/dossier.css"></head><body style="padding:3rem;text-align:center"><div class="card" style="max-width:480px;margin:auto"><h2>404 — Page introuvable</h2><p style="margin:1rem 0;color:var(--mu)">Cette page n’existe pas.</p><a href="index.php?page=groupes" class="btn pri">Retour à THE MEDIX</a></div></body></html>');
}

[$controleur, $methode] = $routes[$page];
(new $controleur())->$methode();
