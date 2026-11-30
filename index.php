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

// Chargement automatique des classes MVC (Controllers et Models à la racine)
spl_autoload_register(function ($classe) {
    foreach (['Controllers', 'Models'] as $dossier) {
        $f = __DIR__ . "/$dossier/$classe.php";
        if (is_file($f)) {
            require_once $f;
            return;
        }
    }
});

// Table de routage de la plateforme patient
$routes = [
    // Accueil & Groupes de soutien
    'home'                   => ['GroupeController', 'home'],
    'groupes'                => ['GroupeController', 'index'],
    'groupes-export'         => ['GroupeController', 'export'],
    'groupe-form'            => ['GroupeController', 'form'],
    'groupe-save'            => ['GroupeController', 'save'],
    'groupe-delete'          => ['GroupeController', 'delete'],
    'groupe-detail'          => ['GroupeController', 'detail'],
    'groupe-join'            => ['GroupeController', 'join'],
    'groupe-leave'           => ['GroupeController', 'leave'],
    'groupe-adhesion-approve'=> ['GroupeController', 'approveAdhesion'],
    'groupe-adhesion-reject' => ['GroupeController', 'rejectAdhesion'],
    'groupe-invite'          => ['GroupeController', 'invite'],

    // Publications (au sein d'un groupe)
    'publication-form'       => ['PublicationController', 'form'],
    'publication-save'       => ['PublicationController', 'save'],
    'publication-delete'     => ['PublicationController', 'delete'],
    'publication-detail'     => ['PublicationController', 'detail'],
    'publication-like'       => ['PublicationController', 'toggleLike'],

    // Commentaires (au sein d'une publication)
    'commentaire-save'       => ['CommentaireController', 'save'],
    'commentaire-delete'     => ['CommentaireController', 'delete'],
    'commentaire-like'       => ['CommentaireController', 'toggleLike'],
    'commentaire-report'     => ['CommentaireController', 'report'],
];

$page = $_GET['page'] ?? 'groupes';

if (!isset($routes[$page])) {
    http_response_code(404);
    die('<!DOCTYPE html><html><head><meta charset="utf-8"><title>Page non trouvée</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="p-5 text-center"><h1>404</h1><p>Cette page n’existe pas.</p><a href="index.php?page=groupes" class="btn btn-primary">Retour aux groupes</a></body></html>');
}

[$controleur, $methode] = $routes[$page];
(new $controleur())->$methode();
