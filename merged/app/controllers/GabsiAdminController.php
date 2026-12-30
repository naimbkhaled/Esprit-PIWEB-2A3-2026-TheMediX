<?php
// =============================================================================
// CONTROLLER Admin : Back-Office THE MEDIX (Dashboard, 3 niveaux, Signalements)
// =============================================================================
class GabsiAdminController extends GabsiController
{
    private function requireAdmin(): void
    {
        if (($_SESSION['role'] ?? '') !== 'admin' || empty($_SESSION['admin_id'])) {
            $this->mezen_rendez_vous_redirect('admin-login');
        }
    }

    private function pendingSignalementsCount(): int
    {
        $c1 = (int)$this->run("SELECT COUNT(*) FROM publication_signalement WHERE statut = 'en_attente'")->fetchColumn();
        $c2 = (int)$this->run("SELECT COUNT(*) FROM commentaire_signalement WHERE statut = 'en_attente'")->fetchColumn();
        return $c1 + $c2;
    }

    private function renderBack(string $view, array $data = [], string $title = 'Administration', string $currentPage = '', string $headerTitle = ''): void
    {
        $data['pendingReports'] = $this->pendingSignalementsCount();
        $this->render($view, $data, 'back', $title, $currentPage, $headerTitle ?: $title);
    }

    // -------------------------------------------------------------------------
    // AUTHENTIFICATION
    // -------------------------------------------------------------------------
    public function login(): void
    {
        if (!empty($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === 'admin') {
            $this->mezen_rendez_vous_redirect('admin-dashboard');
        }

        $errors = [];
        $old = [];
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';
            $pw = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
            $old = ['login' => $id];

            $idLength = mb_strlen($id);
            if ($idLength === 0) {
                $errors['login'] = 'L’identifiant est obligatoire.';
            } elseif ($idLength < 3) {
                $errors['login'] = 'L’identifiant doit contenir au moins 3 caractères.';
            } elseif ($idLength > 30) {
                $errors['login'] = 'L’identifiant ne doit pas dépasser 30 caractères.';
            }
            if ($pw === '') {
                $errors['mdp'] = 'Le mot de passe est obligatoire.';
            } elseif (mb_strlen($pw) < 6) {
                $errors['mdp'] = 'Le mot de passe doit contenir au moins 6 caractères.';
            }

            if (!$errors) {
                $u = $this->run("SELECT id, mot_de_passe FROM user WHERE identifiant = :i AND role = 'admin'", ['i' => $id])->fetch();
                if ($u && password_verify($pw, $u['mot_de_passe'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$u['id'];
                    $_SESSION['role'] = 'admin';
                    $this->mezen_rendez_vous_flash('success', 'Bienvenue dans l’espace d’administration THE MEDIX.');
                    $this->mezen_rendez_vous_redirect('admin-dashboard');
                }
                $errors['mdp'] = 'Identifiant ou mot de passe administrateur incorrect.';
            }
        }

        $this->render('back/admin-login', compact('errors', 'old'), 'plain', 'Connexion administrateur');
    }

    public function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['role']);
        session_regenerate_id(true);
        $this->mezen_rendez_vous_redirect('admin-login');
    }

    // -------------------------------------------------------------------------
    // DASHBOARD STATISTIQUES (chart.css + chart.js)
    // -------------------------------------------------------------------------
    public function dashboard(): void
    {
        $this->requireAdmin();

        $totalPatients = (int)$this->run("SELECT COUNT(*) FROM user WHERE role = 'patient'")->fetchColumn();
        $totalGroupes = (int)$this->run("SELECT COUNT(*) FROM groupe")->fetchColumn();
        $groupesApprouves = (int)$this->run("SELECT COUNT(*) FROM groupe WHERE statut = 'approuve'")->fetchColumn();
        $groupesAttente = (int)$this->run("SELECT COUNT(*) FROM groupe WHERE statut = 'en_attente'")->fetchColumn();
        $groupesRejetes = (int)$this->run("SELECT COUNT(*) FROM groupe WHERE statut = 'rejete'")->fetchColumn();
        $groupesBloques = (int)$this->run("SELECT COUNT(*) FROM groupe WHERE statut = 'bloque'")->fetchColumn();

        $totalPubs = (int)$this->run("SELECT COUNT(*) FROM publication WHERE statut != 'supprimee'")->fetchColumn();
        $pubsSignalees = (int)$this->run("SELECT COUNT(*) FROM publication WHERE statut = 'signalee'")->fetchColumn();
        $pubsMasquees = (int)$this->run("SELECT COUNT(*) FROM publication WHERE statut = 'masquee'")->fetchColumn();

        $totalComms = (int)$this->run("SELECT COUNT(*) FROM commentaire WHERE statut != 'supprime'")->fetchColumn();
        $pendingReports = $this->pendingSignalementsCount();

        // Jointure des 3 entités pour les groupes les plus actifs (Top 6 Bar Chart + Tableau détaillé)
        $detailGroupes = $this->run(
            "SELECT g.id, g.nom, g.statut, g.date_creation, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                    (SELECT COUNT(*) FROM membre_groupe m WHERE m.id_groupe = g.id AND m.statut = 'accepte') AS nb_membres,
                    COUNT(DISTINCT p.id) AS nb_publications,
                    COUNT(DISTINCT c.id) AS nb_commentaires
             FROM groupe g
             JOIN user u ON u.id = g.id_createur
             LEFT JOIN publication p ON p.id_groupe = g.id AND p.statut != 'supprimee'
             LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut != 'supprime'
             GROUP BY g.id
             ORDER BY nb_publications DESC, nb_commentaires DESC, g.id DESC"
        )->fetchAll();

        $topBars = [];
        foreach (array_slice($detailGroupes, 0, 6) as $dg) {
            $topBars[] = [
                'label' => $dg['nom'],
                'total' => (int)$dg['nb_publications'] + (int)$dg['nb_commentaires'],
                'done'  => (int)$dg['nb_publications']
            ];
        }

        // Tendance par période (publications + commentaires sur les 6 dernières dates/semaines)
        $weekly = [];
        for ($i = 5; $i >= 0; $i--) {
            $dStart = date('Y-m-d 00:00:00', strtotime("-{$i} weeks"));
            $dEnd = date('Y-m-d 23:59:59', strtotime("-" . max(0, $i - 1) . " weeks"));
            if ($i === 0) {
                $dStart = date('Y-m-d 00:00:00', strtotime('monday this week'));
                $dEnd = date('Y-m-d 23:59:59');
            }
            $label = date('d/m', strtotime($dStart));
            $nbP = (int)$this->run("SELECT COUNT(*) FROM publication WHERE date_publication BETWEEN :a AND :b", ['a' => $dStart, 'b' => $dEnd])->fetchColumn();
            $nbC = (int)$this->run("SELECT COUNT(*) FROM commentaire WHERE date_commentaire BETWEEN :a AND :b", ['a' => $dStart, 'b' => $dEnd])->fetchColumn();
            $weekly[] = ['label' => $label, 'total' => $nbP + $nbC, 'done' => $nbP];
        }

        $chartPayload = [
            'stats' => [
                'approuve'   => $groupesApprouves,
                'en_attente' => $groupesAttente,
                'rejete'     => $groupesRejetes + $groupesBloques
            ],
            'weekly' => $weekly,
            'top'    => $topBars
        ];

        $this->renderBack(
            'back/admin-dashboard',
            compact(
                'totalPatients', 'totalGroupes', 'groupesApprouves', 'groupesAttente', 'groupesRejetes', 'groupesBloques',
                'totalPubs', 'pubsSignalees', 'pubsMasquees', 'totalComms', 'pendingReports',
                'detailGroupes', 'chartPayload'
            ),
            'Dashboard Statistiques',
            'admin-dashboard',
            'Statistiques & Modération'
        );
    }

    // -------------------------------------------------------------------------
    // NIVEAU 1 — GESTION DES GROUPES
    // -------------------------------------------------------------------------
    private function fetchAdminGroups(string $q, string $statut, ?int $limit = null, int $offset = 0): array
    {
        $w = "1=1";
        $p = [];
        if ($q !== '') {
            $w .= " AND (g.nom LIKE :q OR g.description LIKE :q OR CONCAT(u.prenom, ' ', u.nom) LIKE :q)";
            $p['q'] = '%' . $q . '%';
        }
        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $w .= " AND g.statut = :s";
            $p['s'] = $statut;
        }

        $total = (int)$this->run("SELECT COUNT(DISTINCT g.id) FROM groupe g JOIN user u ON u.id = g.id_createur WHERE $w", $p)->fetchColumn();

        $sql = "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                  (SELECT COUNT(*) FROM membre_groupe m WHERE m.id_groupe = g.id AND m.statut = 'accepte') AS nb_membres,
                  COUNT(DISTINCT p.id) AS nb_publications,
                  COUNT(DISTINCT c.id) AS nb_commentaires
                FROM groupe g
                JOIN user u ON u.id = g.id_createur
                LEFT JOIN publication p ON p.id_groupe = g.id AND p.statut != 'supprimee'
                LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut != 'supprime'
                WHERE $w
                GROUP BY g.id
                ORDER BY FIELD(g.statut, 'en_attente', 'approuve', 'rejete', 'bloque'), g.date_creation DESC, g.id DESC";

        $pList = $p;
        if ($limit !== null) {
            $sql .= " LIMIT :lim OFFSET :off";
            $pList['lim'] = $limit;
            $pList['off'] = $offset;
        }

        $rows = $this->run($sql, $pList)->fetchAll();
        return [array_map([$this, 'hydrateGroupe'], $rows), $total];
    }

    public function index(): void
    {
        $this->requireAdmin();
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';

        [, $totalPre] = $this->fetchAdminGroups($q, $statut, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));

        [$groupes, $total] = $this->fetchAdminGroups($q, $statut, PER_PAGE, ($page - 1) * PER_PAGE);

        $this->renderBack(
            'back/admin-groupes',
            compact('groupes', 'q', 'statut', 'page', 'pages', 'total'),
            'Gestion des groupes',
            'admin-groupes',
            'Niveau 1 · Gestion des groupes'
        );
    }

    public function groupesSearch(): void
    {
        $this->requireAdmin();
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';

        [, $totalPre] = $this->fetchAdminGroups($q, $statut, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));

        [$groupes, $total] = $this->fetchAdminGroups($q, $statut, PER_PAGE, ($page - 1) * PER_PAGE);
        $qs = ['q' => $q, 'statut' => $statut];

        $html = $this->renderPartial('back/_admin-groupes-rows', compact('groupes'));
        $pag = gabsi_community_and_forum_pagination($page, $pages, 'admin-groupes', $qs);

        $this->jsonResponse(['html' => $html, 'paginationHtml' => $pag, 'total' => $total]);
    }

    public function exportGroupes(): void
    {
        $this->requireAdmin();
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        [$groupes] = $this->fetchAdminGroups($q, $statut, null, 0);
        $admin = $this->currentAdmin();
        $filtre = ($statut !== '' ? "Statut: $statut" : 'Tous') . ($q !== '' ? " | Recherche: $q" : '');
        $this->exporterExcel($groupes, $filtre, $admin ? $admin->getNomComplet() : 'Administrateur');
    }

    public function approveGroup(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $this->run("UPDATE groupe SET statut = 'approuve', motif_rejet = NULL WHERE id = :id", ['id' => $id]);
            $this->mezen_rendez_vous_flash('success', 'Le groupe a été approuvé et est désormais visible aux patients.');
        }
        $ret = $_POST['redirect'] ?? 'admin-groupes';
        if ($ret === 'detail') $this->mezen_rendez_vous_redirect('admin-groupe-detail', ['id' => (int)($_POST['id'] ?? 0)]);
        $this->mezen_rendez_vous_redirect('admin-groupes');
    }

    public function rejectGroup(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $motif = trim($_POST['motif'] ?? '');
            if (mb_strlen($motif) < 5 || mb_strlen($motif) > 200) {
                $this->mezen_rendez_vous_flash('danger', 'La cause du rejet doit contenir entre 5 et 200 caractères.');
            } else {
                $this->run("UPDATE groupe SET statut = 'rejete', motif_rejet = :m WHERE id = :id", ['m' => $motif, 'id' => $id]);
                $this->mezen_rendez_vous_flash('success', 'Le groupe a été rejeté avec la cause précisée.');
            }
        }
        $ret = $_POST['redirect'] ?? 'admin-groupes';
        if ($ret === 'detail') $this->mezen_rendez_vous_redirect('admin-groupe-detail', ['id' => (int)($_POST['id'] ?? 0)]);
        $this->mezen_rendez_vous_redirect('admin-groupes');
    }

    public function blockGroup(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $cur = $this->run("SELECT statut FROM groupe WHERE id = :id", ['id' => $id])->fetchColumn();
            $newSt = ($cur === 'bloque') ? 'approuve' : 'bloque';
            $this->run("UPDATE groupe SET statut = :s WHERE id = :id", ['s' => $newSt, 'id' => $id]);
            $this->mezen_rendez_vous_flash('success', $newSt === 'bloque' ? 'Le groupe a été bloqué.' : 'Le groupe a été débloqué.');
        }
        $ret = $_POST['redirect'] ?? 'admin-groupes';
        if ($ret === 'detail') $this->mezen_rendez_vous_redirect('admin-groupe-detail', ['id' => (int)($_POST['id'] ?? 0)]);
        $this->mezen_rendez_vous_redirect('admin-groupes');
    }

    public function deleteGroup(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $logo = $this->run("SELECT logo FROM groupe WHERE id = :id", ['id' => $id])->fetchColumn();
            if ($logo && is_file(PUBLIC_PATH . '/' . $logo)) @unlink(PUBLIC_PATH . '/' . $logo);
            $this->run("DELETE FROM groupe WHERE id = :id", ['id' => $id]);
            $this->mezen_rendez_vous_flash('success', 'Le groupe a été supprimé définitivement.');
        }
        $this->mezen_rendez_vous_redirect('admin-groupes');
    }

    // -------------------------------------------------------------------------
    // NIVEAU 2 — DÉTAILS DU GROUPE + PUBLICATIONS DU GROUPE
    // -------------------------------------------------------------------------
    private function fetchAdminGroupPublications(int $gid, string $q, string $statut, int $auteurId, string $tri, ?int $limit = null, int $offset = 0): array
    {
        $w = "p.id_groupe = :gid AND p.statut != 'supprimee'";
        $p = ['gid' => $gid];

        if ($q !== '') {
            $w .= " AND (p.titre LIKE :q OR p.contenu LIKE :q)";
            $p['q'] = '%' . $q . '%';
        }
        if ($statut !== '' && in_array($statut, ['publiee', 'masquee', 'signalee'], true)) {
            $w .= " AND p.statut = :st";
            $p['st'] = $statut;
        }
        if ($auteurId > 0) {
            $w .= " AND p.id_utilisateur = :au";
            $p['au'] = $auteurId;
        }

        $order = "p.date_publication DESC, p.id DESC";
        if ($tri === 'ancien') $order = "p.date_publication ASC";
        elseif ($tri === 'auteur') $order = "nom_auteur ASC, p.date_publication DESC";
        elseif ($tri === 'statut') $order = "FIELD(p.statut, 'signalee', 'masquee', 'publiee'), p.date_publication DESC";

        $total = (int)$this->run("SELECT COUNT(*) FROM publication p WHERE $w", $p)->fetchColumn();

        $sql = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
                  (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id AND pl.type = 'like') AS nb_likes,
                  (SELECT COUNT(*) FROM publication_like pl_d WHERE pl_d.id_publication = p.id AND pl_d.type = 'dislike') AS nb_dislikes,
                  COUNT(DISTINCT c.id) AS nb_commentaires
                FROM publication p
                JOIN groupe g ON g.id = p.id_groupe
                JOIN user u ON u.id = p.id_utilisateur
                LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut != 'supprime'
                WHERE $w
                GROUP BY p.id
                ORDER BY $order";

        $pList = $p;
        if ($limit !== null) {
            $sql .= " LIMIT :lim OFFSET :off";
            $pList['lim'] = $limit;
            $pList['off'] = $offset;
        }

        $rows = $this->run($sql, $pList)->fetchAll();
        return [array_map([$this, 'hydratePublication'], $rows), $total];
    }

    public function groupeDetail(): void
    {
        $this->requireAdmin();
        $id = (int)($_GET['id'] ?? 0);

        $row = $this->run(
            "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
               (SELECT COUNT(*) FROM membre_groupe m WHERE m.id_groupe = g.id AND m.statut = 'accepte') AS nb_membres,
               COUNT(DISTINCT p.id) AS nb_publications,
               COUNT(DISTINCT c.id) AS nb_commentaires
             FROM groupe g
             JOIN user u ON u.id = g.id_createur
             LEFT JOIN publication p ON p.id_groupe = g.id AND p.statut != 'supprimee'
             LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut != 'supprime'
             WHERE g.id = :gid
             GROUP BY g.id",
            ['gid' => $id]
        )->fetch();

        if (!$row) {
            $this->mezen_rendez_vous_flash('danger', 'Groupe introuvable.');
            $this->mezen_rendez_vous_redirect('admin-groupes');
        }
        $groupe = $this->hydrateGroupe($row);

        $membres = $this->run(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom, u.email, u.identifiant, m.date_adhesion,
                    IF(u.id = :owner, 1, 0) AS est_createur
             FROM membre_groupe m
             JOIN user u ON u.id = m.id_user
             WHERE m.id_groupe = :gid AND m.statut = 'accepte'
             ORDER BY est_createur DESC, m.date_adhesion ASC",
            ['gid' => $id, 'owner' => $groupe->getIdCreateur()]
        )->fetchAll();

        $auteurs = $this->run(
            "SELECT DISTINCT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom
             FROM publication p JOIN user u ON u.id = p.id_utilisateur
             WHERE p.id_groupe = :gid ORDER BY nom",
            ['gid' => $id]
        )->fetchAll();

        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        $auteurId = (int)($_GET['auteur'] ?? 0);
        $tri = $_GET['tri'] ?? 'recent';

        [, $totalPre] = $this->fetchAdminGroupPublications($id, $q, $statut, $auteurId, $tri, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['pp'] ?? 1)));

        [$publications, $totalPub] = $this->fetchAdminGroupPublications($id, $q, $statut, $auteurId, $tri, PER_PAGE, ($page - 1) * PER_PAGE);

        $this->renderBack(
            'back/admin-groupe-detail',
            compact('groupe', 'membres', 'auteurs', 'publications', 'totalPub', 'page', 'pages', 'q', 'statut', 'auteurId', 'tri'),
            'Détails groupe · ' . $groupe->getNom(),
            'admin-groupes',
            'Niveau 2 · Publications du groupe'
        );
    }

    public function groupePubsSearch(): void
    {
        $this->requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        $auteurId = (int)($_GET['auteur'] ?? 0);
        $tri = $_GET['tri'] ?? 'recent';

        [, $totalPre] = $this->fetchAdminGroupPublications($id, $q, $statut, $auteurId, $tri, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['pp'] ?? 1)));

        [$publications, $totalPub] = $this->fetchAdminGroupPublications($id, $q, $statut, $auteurId, $tri, PER_PAGE, ($page - 1) * PER_PAGE);
        $qs = ['id' => $id, 'q' => $q, 'statut' => $statut, 'auteur' => $auteurId, 'tri' => $tri];

        $html = $this->renderPartial('back/_admin-publications-rows', ['publications' => $publications, 'showGroupCol' => false]);
        $pag = gabsi_community_and_forum_pagination($page, $pages, 'admin-groupe-detail', $qs, 'pp');

        $this->jsonResponse(['html' => $html, 'paginationHtml' => $pag, 'total' => $totalPub]);
    }

    // -------------------------------------------------------------------------
    // GESTION GLOBALE DES PUBLICATIONS (Toutes les publications + Excel)
    // -------------------------------------------------------------------------
    private function fetchAllAdminPublications(string $q, int $gid, string $statut, string $tri, ?int $limit = null, int $offset = 0): array
    {
        $w = "p.statut != 'supprimee'";
        $p = [];

        if ($q !== '') {
            $w .= " AND (p.titre LIKE :q OR p.contenu LIKE :q OR g.nom LIKE :q)";
            $p['q'] = '%' . $q . '%';
        }
        if ($gid > 0) {
            $w .= " AND p.id_groupe = :gid";
            $p['gid'] = $gid;
        }
        if ($statut !== '' && in_array($statut, ['publiee', 'masquee', 'signalee'], true)) {
            $w .= " AND p.statut = :st";
            $p['st'] = $statut;
        }

        $order = "FIELD(p.statut, 'signalee', 'masquee', 'publiee'), p.date_publication DESC";
        if ($tri === 'recent') $order = "p.date_publication DESC";
        elseif ($tri === 'ancien') $order = "p.date_publication ASC";

        $total = (int)$this->run("SELECT COUNT(*) FROM publication p JOIN groupe g ON g.id = p.id_groupe WHERE $w", $p)->fetchColumn();

        $sql = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
                  (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id AND pl.type = 'like') AS nb_likes,
                  (SELECT COUNT(*) FROM publication_like pl_d WHERE pl_d.id_publication = p.id AND pl_d.type = 'dislike') AS nb_dislikes,
                  COUNT(DISTINCT c.id) AS nb_commentaires
                FROM publication p
                JOIN groupe g ON g.id = p.id_groupe
                JOIN user u ON u.id = p.id_utilisateur
                LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut != 'supprime'
                WHERE $w
                GROUP BY p.id
                ORDER BY $order";

        $pList = $p;
        if ($limit !== null) {
            $sql .= " LIMIT :lim OFFSET :off";
            $pList['lim'] = $limit;
            $pList['off'] = $offset;
        }

        $rows = $this->run($sql, $pList)->fetchAll();
        return [array_map([$this, 'hydratePublication'], $rows), $total];
    }

    public function publications(): void
    {
        $this->requireAdmin();
        $q = trim($_GET['q'] ?? '');
        $gid = (int)($_GET['groupe_id'] ?? 0);
        $statut = $_GET['statut'] ?? '';
        $tri = $_GET['tri'] ?? 'signalee';

        [, $totalPre] = $this->fetchAllAdminPublications($q, $gid, $statut, $tri, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));

        [$publications, $total] = $this->fetchAllAdminPublications($q, $gid, $statut, $tri, PER_PAGE, ($page - 1) * PER_PAGE);
        $groupesList = $this->run("SELECT id, nom FROM groupe ORDER BY nom")->fetchAll();

        $this->renderBack(
            'back/admin-publications',
            compact('publications', 'groupesList', 'q', 'gid', 'statut', 'tri', 'page', 'pages', 'total'),
            'Toutes les publications',
            'admin-publications',
            'Gestion des publications'
        );
    }

    public function publicationsSearch(): void
    {
        $this->requireAdmin();
        $q = trim($_GET['q'] ?? '');
        $gid = (int)($_GET['groupe_id'] ?? 0);
        $statut = $_GET['statut'] ?? '';
        $tri = $_GET['tri'] ?? 'signalee';

        [, $totalPre] = $this->fetchAllAdminPublications($q, $gid, $statut, $tri, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));

        [$publications, $total] = $this->fetchAllAdminPublications($q, $gid, $statut, $tri, PER_PAGE, ($page - 1) * PER_PAGE);
        $qs = ['q' => $q, 'groupe_id' => $gid, 'statut' => $statut, 'tri' => $tri];

        $html = $this->renderPartial('back/_admin-publications-rows', ['publications' => $publications, 'showGroupCol' => true]);
        $pag = gabsi_community_and_forum_pagination($page, $pages, 'admin-publications', $qs);

        $this->jsonResponse(['html' => $html, 'paginationHtml' => $pag, 'total' => $total]);
    }

    public function exportPublications(): void
    {
        $this->requireAdmin();
        $gid = (int)($_GET['groupe_id'] ?? 0);
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        [$publications] = $this->fetchAllAdminPublications($q, $gid, $statut, 'recent', null, 0);
        $admin = $this->currentAdmin();
        $this->exporterPublicationsExcel($publications, $gid > 0 ? "Groupe #$gid" : 'Toutes les publications', $admin ? $admin->getNomComplet() : 'Administrateur');
    }

    public function toggleHidePub(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $row = $this->run("SELECT statut, id_groupe FROM publication WHERE id = :id", ['id' => $id])->fetch();
            if ($row) {
                $newSt = ($row['statut'] === 'masquee') ? 'publiee' : 'masquee';
                $this->run("UPDATE publication SET statut = :s WHERE id = :id", ['s' => $newSt, 'id' => $id]);
                if ($newSt === 'masquee') {
                    $this->run("UPDATE publication_signalement SET statut = 'traite' WHERE id_publication = :id", ['id' => $id]);
                }
                $this->mezen_rendez_vous_flash('success', $newSt === 'masquee' ? 'La publication est maintenant masquée aux patients.' : 'La publication est de nouveau visible.');
            }
        }
        $ret = $_POST['redirect'] ?? '';
        if ($ret === 'detail') $this->mezen_rendez_vous_redirect('admin-publication-detail', ['id' => (int)($_POST['id'] ?? 0)]);
        if ($ret === 'groupe') $this->mezen_rendez_vous_redirect('admin-groupe-detail', ['id' => (int)($row['id_groupe'] ?? 0)]);
        if ($ret === 'signalements') $this->mezen_rendez_vous_redirect('admin-signalements');
        $this->mezen_rendez_vous_redirect('admin-publications');
    }

    public function deletePub(): void
    {
        $this->requireAdmin();
        $gid = 0;
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $row = $this->run("SELECT id_groupe, image_path, fichier_path FROM publication WHERE id = :id", ['id' => $id])->fetch();
            if ($row) {
                $gid = (int)$row['id_groupe'];
                if (!empty($row['image_path']) && is_file(PUBLIC_PATH . '/' . $row['image_path'])) @unlink(PUBLIC_PATH . '/' . $row['image_path']);
                if (!empty($row['fichier_path']) && is_file(PUBLIC_PATH . '/' . $row['fichier_path'])) @unlink(PUBLIC_PATH . '/' . $row['fichier_path']);
                $this->run("DELETE FROM publication WHERE id = :id", ['id' => $id]);
                $this->mezen_rendez_vous_flash('success', 'La publication a été supprimée définitivement.');
            }
        }
        $ret = $_POST['redirect'] ?? '';
        if ($ret === 'groupe' && $gid > 0) $this->mezen_rendez_vous_redirect('admin-groupe-detail', ['id' => $gid]);
        if ($ret === 'signalements') $this->mezen_rendez_vous_redirect('admin-signalements');
        $this->mezen_rendez_vous_redirect('admin-publications');
    }

    // -------------------------------------------------------------------------
    // NIVEAU 3 — DÉTAILS PUBLICATION & COMMENTAIRES DE LA PUBLICATION
    // -------------------------------------------------------------------------
    public function publicationDetail(): void
    {
        $this->requireAdmin();
        $id = (int)($_GET['id'] ?? 0);

        $row = $this->run(
            "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
               (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id AND pl.type = 'like') AS nb_likes,
               (SELECT COUNT(*) FROM publication_like pl_d WHERE pl_d.id_publication = p.id AND pl_d.type = 'dislike') AS nb_dislikes,
               COUNT(DISTINCT c.id) AS nb_commentaires
             FROM publication p
             JOIN groupe g ON g.id = p.id_groupe
             JOIN user u ON u.id = p.id_utilisateur
             LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut != 'supprime'
             WHERE p.id = :id AND p.statut != 'supprimee'
             GROUP BY p.id",
            ['id' => $id]
        )->fetch();

        if (!$row) {
            $this->mezen_rendez_vous_flash('danger', 'Publication introuvable.');
            $this->mezen_rendez_vous_redirect('admin-groupes');
        }
        $publication = $this->hydratePublication($row);

        $rowsComms = $this->run(
            "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur,
                    p.titre AS titre_publication, g.nom AS nom_groupe,
                    (SELECT COUNT(*) FROM commentaire_like cl WHERE cl.id_commentaire = c.id) AS nb_likes
             FROM commentaire c
             JOIN publication p ON p.id = c.id_publication
             JOIN groupe g ON g.id = p.id_groupe
             JOIN user u ON u.id = c.id_utilisateur
             WHERE c.id_publication = :pid AND c.statut != 'supprime'
             ORDER BY c.date_commentaire ASC",
            ['pid' => $id]
        )->fetchAll();
        $commentaires = array_map([$this, 'hydrateCommentaire'], $rowsComms);

        // Signalements liés à cette publication
        $pubReports = $this->run(
            "SELECT ps.*, CONCAT(u.prenom, ' ', u.nom) AS nom_signaleur
             FROM publication_signalement ps
             JOIN user u ON u.id = ps.id_utilisateur
             WHERE ps.id_publication = :pid
             ORDER BY ps.date_signalement DESC",
            ['pid' => $id]
        )->fetchAll();

        // Signalements liés aux commentaires de cette publication
        $commReports = $this->run(
            "SELECT cs.*, c.contenu, c.statut AS comm_statut, CONCAT(u.prenom, ' ', u.nom) AS nom_signaleur
             FROM commentaire_signalement cs
             JOIN commentaire c ON c.id = cs.id_commentaire
             JOIN user u ON u.id = cs.id_utilisateur
             WHERE c.id_publication = :pid
             ORDER BY cs.date_signalement DESC",
            ['pid' => $id]
        )->fetchAll();

        $this->renderBack(
            'back/admin-publication-detail',
            compact('publication', 'commentaires', 'pubReports', 'commReports'),
            'Détails publication · ' . $publication->getTitre(),
            'admin-publications',
            'Niveau 3 · Commentaires de la publication'
        );
    }

    public function exportCommentaires(): void
    {
        $this->requireAdmin();
        $pid = (int)($_GET['publication_id'] ?? 0);
        $w = "c.statut != 'supprime'";
        $p = [];
        if ($pid > 0) {
            $w .= " AND c.id_publication = :pid";
            $p['pid'] = $pid;
        }
        $rows = $this->run(
            "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur,
                    p.titre AS titre_publication, g.nom AS nom_groupe
             FROM commentaire c
             JOIN publication p ON p.id = c.id_publication
             JOIN groupe g ON g.id = p.id_groupe
             JOIN user u ON u.id = c.id_utilisateur
             WHERE $w
             ORDER BY c.date_commentaire DESC",
            $p
        )->fetchAll();
        $commentaires = array_map([$this, 'hydrateCommentaire'], $rows);
        $admin = $this->currentAdmin();
        $this->exporterCommentairesExcel($commentaires, $pid > 0 ? "Publication #$pid" : 'Tous les commentaires', $admin ? $admin->getNomComplet() : 'Administrateur');
    }

    public function toggleHideComm(): void
    {
        $this->requireAdmin();
        $pid = 0;
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $row = $this->run("SELECT statut, id_publication FROM commentaire WHERE id = :id", ['id' => $id])->fetch();
            if ($row) {
                $pid = (int)$row['id_publication'];
                $newSt = ($row['statut'] === 'masque') ? 'publie' : 'masque';
                $this->run("UPDATE commentaire SET statut = :s WHERE id = :id", ['s' => $newSt, 'id' => $id]);
                if ($newSt === 'masque') {
                    $this->run("UPDATE commentaire_signalement SET statut = 'traite' WHERE id_commentaire = :id", ['id' => $id]);
                }
                $this->mezen_rendez_vous_flash('success', $newSt === 'masque' ? 'Le commentaire a été masqué aux patients.' : 'Le commentaire est de nouveau visible.');
            }
        }
        $ret = $_POST['redirect'] ?? '';
        if ($ret === 'signalements') $this->mezen_rendez_vous_redirect('admin-signalements');
        $this->mezen_rendez_vous_redirect('admin-publication-detail', ['id' => $pid ?: (int)($_POST['id_publication'] ?? 0)]);
    }

    public function deleteComm(): void
    {
        $this->requireAdmin();
        $pid = 0;
        if ($this->isPost()) {
            $this->csrfCheck();
            $id = (int)($_POST['id'] ?? 0);
            $pid = (int)$this->run("SELECT id_publication FROM commentaire WHERE id = :id", ['id' => $id])->fetchColumn();
            $this->run("DELETE FROM commentaire WHERE id = :id", ['id' => $id]);
            $this->mezen_rendez_vous_flash('success', 'Le commentaire a été supprimé définitivement.');
        }
        $ret = $_POST['redirect'] ?? '';
        if ($ret === 'signalements') $this->mezen_rendez_vous_redirect('admin-signalements');
        $this->mezen_rendez_vous_redirect('admin-publication-detail', ['id' => $pid ?: (int)($_POST['id_publication'] ?? 0)]);
    }

    // -------------------------------------------------------------------------
    // PAGE INDÉPENDANTE — SIGNALEMENTS (Publications & Commentaires)
    // -------------------------------------------------------------------------
    public function signalements(): void
    {
        $this->requireAdmin();
        $filtre = $_GET['statut'] ?? 'en_attente';
        if (!in_array($filtre, ['en_attente', 'traite', 'tous'], true)) {
            $filtre = 'en_attente';
        }

        $wPub = $filtre === 'tous' ? '1=1' : "ps.statut = :st";
        $wComm = $filtre === 'tous' ? '1=1' : "cs.statut = :st";
        $p = $filtre === 'tous' ? [] : ['st' => $filtre];

        $rowsPubRep = $this->run(
            "SELECT ps.*, p.titre, p.contenu, p.statut AS pub_statut, p.id_groupe, g.nom AS nom_groupe,
                    CONCAT(us.prenom, ' ', us.nom) AS nom_signaleur,
                    CONCAT(ua.prenom, ' ', ua.nom) AS nom_auteur
             FROM publication_signalement ps
             JOIN publication p ON p.id = ps.id_publication
             JOIN groupe g ON g.id = p.id_groupe
             JOIN user us ON us.id = ps.id_utilisateur
             JOIN user ua ON ua.id = p.id_utilisateur
             WHERE $wPub
             ORDER BY ps.date_signalement DESC",
            $p
        )->fetchAll();

        $pubSignalements = array_map(function ($r) {
            return new GabsiSignalement(
                (int)$r['id'],
                'publication',
                (int)$r['id_publication'],
                $r['titre'],
                (int)$r['id_publication'],
                (int)$r['id_groupe'],
                $r['nom_groupe'],
                $r['titre'],
                (int)$r['id_utilisateur'],
                $r['nom_signaleur'],
                $r['nom_auteur'],
                $r['motif'],
                $r['statut'],
                $r['pub_statut'],
                $r['date_signalement']
            );
        }, $rowsPubRep);

        $rowsCommRep = $this->run(
            "SELECT cs.*, c.contenu, c.statut AS comm_statut, c.id_publication, p.titre AS titre_pub,
                    p.id_groupe, g.nom AS nom_groupe,
                    CONCAT(us.prenom, ' ', us.nom) AS nom_signaleur,
                    CONCAT(ua.prenom, ' ', ua.nom) AS nom_auteur
             FROM commentaire_signalement cs
             JOIN commentaire c ON c.id = cs.id_commentaire
             JOIN publication p ON p.id = c.id_publication
             JOIN groupe g ON g.id = p.id_groupe
             JOIN user us ON us.id = cs.id_utilisateur
             JOIN user ua ON ua.id = c.id_utilisateur
             WHERE $wComm
             ORDER BY cs.date_signalement DESC",
            $p
        )->fetchAll();

        $commSignalements = array_map(function ($r) {
            return new GabsiSignalement(
                (int)$r['id'],
                'commentaire',
                (int)$r['id_commentaire'],
                $r['contenu'],
                (int)$r['id_publication'],
                (int)$r['id_groupe'],
                $r['nom_groupe'],
                $r['titre_pub'],
                (int)$r['id_utilisateur'],
                $r['nom_signaleur'],
                $r['nom_auteur'],
                $r['motif'],
                $r['statut'],
                $r['comm_statut'],
                $r['date_signalement']
            );
        }, $rowsCommRep);

        $this->renderBack(
            'back/admin-signalements',
            compact('pubSignalements', 'commSignalements', 'filtre'),
            'Centre de Signalements',
            'admin-signalements',
            'Signalements · Modération rapide'
        );
    }

    public function resolvePubReport(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $rid = (int)($_POST['report_id'] ?? 0);
            $pid = (int)($_POST['id_publication'] ?? 0);
            $action = $_POST['decision'] ?? 'keep';

            if ($action === 'hide') {
                $this->run("UPDATE publication SET statut = 'masquee' WHERE id = :id", ['id' => $pid]);
                $this->run("UPDATE publication_signalement SET statut = 'traite' WHERE id_publication = :id", ['id' => $pid]);
                $this->mezen_rendez_vous_flash('success', 'La publication signalée a été masquée aux patients.');
            } elseif ($action === 'delete') {
                $row = $this->run("SELECT image_path, fichier_path FROM publication WHERE id = :id", ['id' => $pid])->fetch();
                if ($row) {
                    if (!empty($row['image_path']) && is_file(PUBLIC_PATH . '/' . $row['image_path'])) @unlink(PUBLIC_PATH . '/' . $row['image_path']);
                    if (!empty($row['fichier_path']) && is_file(PUBLIC_PATH . '/' . $row['fichier_path'])) @unlink(PUBLIC_PATH . '/' . $row['fichier_path']);
                }
                $this->run("DELETE FROM publication WHERE id = :id", ['id' => $pid]);
                $this->mezen_rendez_vous_flash('success', 'La publication signalée a été supprimée.');
            } else {
                $this->run("UPDATE publication SET statut = 'publiee' WHERE id = :id AND statut = 'signalee'", ['id' => $pid]);
                $this->run("UPDATE publication_signalement SET statut = 'traite' WHERE id = :rid OR id_publication = :pid", ['rid' => $rid, 'pid' => $pid]);
                $this->mezen_rendez_vous_flash('info', 'La publication a été conservée et le signalement marqué comme traité.');
            }
        }
        $ret = $_POST['redirect'] ?? 'signalements';
        if ($ret === 'detail') $this->mezen_rendez_vous_redirect('admin-publication-detail', ['id' => (int)($_POST['id_publication'] ?? 0)]);
        $this->mezen_rendez_vous_redirect('admin-signalements');
    }

    public function resolveCommReport(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->csrfCheck();
            $rid = (int)($_POST['report_id'] ?? 0);
            $cid = (int)($_POST['id_commentaire'] ?? 0);
            $pid = (int)($_POST['id_publication'] ?? 0);
            $action = $_POST['decision'] ?? 'keep';

            if ($action === 'hide') {
                $this->run("UPDATE commentaire SET statut = 'masque' WHERE id = :id", ['id' => $cid]);
                $this->run("UPDATE commentaire_signalement SET statut = 'traite' WHERE id_commentaire = :id", ['id' => $cid]);
                $this->mezen_rendez_vous_flash('success', 'Le commentaire signalé a été masqué.');
            } elseif ($action === 'delete') {
                $this->run("DELETE FROM commentaire WHERE id = :id", ['id' => $cid]);
                $this->mezen_rendez_vous_flash('success', 'Le commentaire signalé a été supprimé définitivement.');
            } else {
                $this->run("UPDATE commentaire SET statut = 'publie' WHERE id = :id AND statut = 'signale'", ['id' => $cid]);
                $this->run("UPDATE commentaire_signalement SET statut = 'traite' WHERE id = :rid OR id_commentaire = :cid", ['rid' => $rid, 'cid' => $cid]);
                $this->mezen_rendez_vous_flash('info', 'Le commentaire a été conservé et le signalement classé comme traité.');
            }
        }
        $ret = $_POST['redirect'] ?? 'signalements';
        if ($ret === 'detail' && !empty($pid)) $this->mezen_rendez_vous_redirect('admin-publication-detail', ['id' => $pid]);
        $this->mezen_rendez_vous_redirect('admin-signalements');
    }
}
