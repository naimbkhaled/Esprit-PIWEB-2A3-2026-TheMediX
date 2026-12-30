<?php
// =============================================================================
// CONTROLLER Groupe : gestion des groupes par les patients (Front-Office)
// =============================================================================
class GabsiGroupeController extends GabsiController
{
    private int $uid;

    public function __construct()
    {
        parent::__construct();
        $this->uid = $this->currentUserId();
    }

    private function valider(array $d): array
    {
        $e = [];
        $regles = [
            'nom'         => [3, 50, 'Le nom du groupe'],
            'description' => [10, 300, 'La description'],
            'regles'      => [10, 500, 'Les règles du groupe']
        ];
        foreach ($regles as $k => [$min, $max, $l]) {
            $val = trim($d[$k] ?? '');
            $n = mb_strlen($val);
            if ($n === 0) {
                $e[$k] = "$l est obligatoire.";
            } elseif ($n < $min) {
                $e[$k] = "$l doit contenir au moins $min caractères.";
            } elseif ($n > $max) {
                $e[$k] = "$l ne doit pas dépasser $max caractères.";
            }
        }
        return $e;
    }

    private function buildGroupFilter(string $onglet, string $q, string $statut): array
    {
        $uid = (int)$this->uid;
        $w = "(g.statut = 'approuve' OR g.id_createur = $uid)";
        $p = [];

        if ($onglet === 'crees') {
            $w = "g.id_createur = $uid";
        } elseif ($onglet === 'rejoints') {
            $w = "g.id_createur != $uid AND EXISTS(SELECT 1 FROM membre_groupe mr WHERE mr.id_groupe = g.id AND mr.id_user = $uid AND mr.statut = 'accepte')";
        }

        if ($q !== '') {
            $w .= " AND (g.nom LIKE :q OR g.description LIKE :q OR CONCAT(u.prenom, ' ', u.nom) LIKE :q)";
            $p['q'] = '%' . $q . '%';
        }

        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $w .= " AND g.statut = :s";
            $p['s'] = $statut;
        }

        return [$w, $p];
    }

    private function fetchGroupList(string $onglet, string $q, string $statut, ?int $limit = null, int $offset = 0): array
    {
        $uid = (int)$this->uid;
        [$w, $p] = $this->buildGroupFilter($onglet, $q, $statut);

        $countSql = "SELECT COUNT(DISTINCT g.id)
                     FROM groupe g
                     JOIN user u ON u.id = g.id_createur
                     WHERE $w";
        $total = (int)$this->run($countSql, $p)->fetchColumn();

        // Requête avec JOINTURE ENTRE LES 3 ENTITÉS : groupe <-> publication <-> commentaire
        $sql = "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                  (SELECT COUNT(*) FROM membre_groupe m2 WHERE m2.id_groupe = g.id AND m2.statut = 'accepte') AS nb_membres,
                  (SELECT m3.statut FROM membre_groupe m3 WHERE m3.id_groupe = g.id AND m3.id_user = $uid) AS statut_adhesion,
                  IF(g.id_createur = $uid, 1, 0) AS est_createur,
                  IF(EXISTS(SELECT 1 FROM membre_groupe m4 WHERE m4.id_groupe = g.id AND m4.id_user = $uid AND m4.statut = 'accepte'), 1, 0) AS est_membre,
                  COUNT(DISTINCT p.id) AS nb_publications,
                  COUNT(DISTINCT c.id) AS nb_commentaires
                FROM groupe g
                JOIN user u ON u.id = g.id_createur
                LEFT JOIN publication p ON p.id_groupe = g.id AND p.statut IN ('publiee', 'signalee')
                LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut IN ('publie', 'signale')
                WHERE $w
                GROUP BY g.id
                ORDER BY g.date_creation DESC, g.id DESC";

        $pList = $p;
        if ($limit !== null) {
            $sql .= " LIMIT :lim OFFSET :off";
            $pList['lim'] = $limit;
            $pList['off'] = $offset;
        }

        $rows = $this->run($sql, $pList)->fetchAll();
        $groupes = array_map([$this, 'hydrateGroupe'], $rows);

        return [$groupes, $total];
    }

    private function getTabCounts(): array
    {
        $uid = (int)$this->uid;
        return [
            'tous'     => (int)$this->run("SELECT COUNT(*) FROM groupe g WHERE (g.statut = 'approuve' OR g.id_createur = $uid)")->fetchColumn(),
            'crees'    => (int)$this->run("SELECT COUNT(*) FROM groupe g WHERE g.id_createur = $uid")->fetchColumn(),
            'rejoints' => (int)$this->run("SELECT COUNT(*) FROM groupe g JOIN membre_groupe m ON m.id_groupe = g.id WHERE m.id_user = $uid AND m.statut = 'accepte' AND g.id_createur != $uid")->fetchColumn(),
        ];
    }

    public function home(): void
    {
        $this->mezen_rendez_vous_redirect('groupes');
    }

    public function index(): void
    {
        $onglet = $_GET['onglet'] ?? 'tous';
        if (!in_array($onglet, ['tous', 'crees', 'rejoints'], true)) {
            $onglet = 'tous';
        }
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';

        [, $totalPre] = $this->fetchGroupList($onglet, $q, $statut, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));
        $offset = ($page - 1) * PER_PAGE;

        [$groupes, $total] = $this->fetchGroupList($onglet, $q, $statut, PER_PAGE, $offset);
        $tabCounts = $this->getTabCounts();

        $this->render(
            'front/groupes',
            compact('groupes', 'onglet', 'q', 'statut', 'page', 'pages', 'total', 'tabCounts'),
            'front',
            'Groupes de soutien',
            'groupes',
            'Groupes de soutien'
        );
    }

    /**
     * Endpoint AJAX pour la recherche instantanée à chaque frappe sur le clavier
     */
    public function liveSearch(): void
    {
        $onglet = $_GET['onglet'] ?? 'tous';
        if (!in_array($onglet, ['tous', 'crees', 'rejoints'], true)) {
            $onglet = 'tous';
        }
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';

        [, $totalPre] = $this->fetchGroupList($onglet, $q, $statut, 1, 0);
        $pages = max(1, (int)ceil($totalPre / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));
        $offset = ($page - 1) * PER_PAGE;

        [$groupes, $total] = $this->fetchGroupList($onglet, $q, $statut, PER_PAGE, $offset);
        $qs = ['q' => $q, 'statut' => $statut, 'onglet' => $onglet];

        $cardsHtml = $this->renderPartial('front/_groupes-list', compact('groupes', 'onglet'));
        $paginationHtml = gabsi_community_and_forum_pagination($page, $pages, 'groupes', $qs);

        $this->jsonResponse([
            'cardsHtml'      => $cardsHtml,
            'paginationHtml' => $paginationHtml,
            'total'          => $total,
            'page'           => $page,
            'pages'          => $pages
        ]);
    }

    public function export(): void
    {
        $onglet = $_GET['onglet'] ?? 'tous';
        if (!in_array($onglet, ['tous', 'crees', 'rejoints'], true)) {
            $onglet = 'tous';
        }
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';

        [$groupes] = $this->fetchGroupList($onglet, $q, $statut, null, 0);
        $labels = ['tous' => 'Tous les groupes', 'crees' => 'Mes groupes créés', 'rejoints' => 'Groupes rejoints'];
        $filtreLabel = $labels[$onglet] ?? 'Tous les groupes';
        if ($statut !== '') $filtreLabel .= ' (' . $statut . ')';
        if ($q !== '') $filtreLabel .= ' — Recherche : "' . $q . '"';

        $this->exporterExcel($groupes, $filtreLabel);
    }

    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $old = [];
        $groupe = null;

        if ($id) {
            $g = $this->trouverGroupe($id);
            if (!$g) {
                $this->mezen_rendez_vous_flash('danger', 'Groupe introuvable.');
                $this->mezen_rendez_vous_redirect('groupes');
            }
            if ($g->getIdCreateur() !== $this->uid) {
                $this->mezen_rendez_vous_flash('danger', 'Accès refusé : la modification ne peut s’appliquer que pour le créateur propriétaire du groupe.');
                $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $id]);
            }
            $groupe = $g;
            $old = [
                'nom'         => $g->getNom(),
                'description' => $g->getDescription(),
                'regles'      => $g->getRegles(),
                'logo'        => $g->getLogo()
            ];
        }

        $this->render(
            'front/groupe-form',
            ['id' => $id, 'old' => $old, 'errors' => [], 'groupe' => $groupe],
            'front',
            $id ? 'Modifier le groupe' : 'Créer un groupe',
            'groupe-form',
            $id ? 'Modifier mon groupe' : 'Créer un nouveau groupe'
        );
    }

    public function save(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $d = [
            'nom'         => trim($_POST['nom'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'regles'      => trim($_POST['regles'] ?? '')
        ];

        $existingGroupe = null;
        if ($id) {
            $existingGroupe = $this->trouverGroupe($id);
            if (!$existingGroupe || $existingGroupe->getIdCreateur() !== $this->uid) {
                $this->mezen_rendez_vous_flash('danger', 'Accès refusé : seule la personne propriétaire peut modifier ce groupe.');
                $this->mezen_rendez_vous_redirect('groupes');
            }
        }

        $errors = $this->valider($d);

        // Upload du logo du groupe (optionnel, JPG/PNG/GIF/WEBP max 3 Mo)
        $logoError = null;
        $uploadedLogo = null;
        if (!empty($_FILES['logo']['name'])) {
            $uploadedLogo = $this->uploadFile($_FILES['logo'], 'groupes', ['jpg', 'jpeg', 'png', 'gif', 'webp'], 3 * 1024 * 1024, $logoError);
            if ($logoError !== null) {
                $errors['logo'] = $logoError;
            }
        }

        if ($errors) {
            $d['logo'] = $existingGroupe ? $existingGroupe->getLogo() : null;
            $this->render(
                'front/groupe-form',
                ['id' => $id, 'old' => $d, 'errors' => $errors, 'groupe' => $existingGroupe],
                'front',
                $id ? 'Modifier le groupe' : 'Créer un groupe',
                'groupe-form'
            );
            return;
        }

        $logoPath = $existingGroupe ? $existingGroupe->getLogo() : null;
        if (!empty($_POST['remove_logo']) && $logoPath) {
            $fullOld = PUBLIC_PATH . '/' . $logoPath;
            if (is_file($fullOld)) @unlink($fullOld);
            $logoPath = null;
        }
        if ($uploadedLogo !== null) {
            if ($logoPath) {
                $fullOld = PUBLIC_PATH . '/' . $logoPath;
                if (is_file($fullOld)) @unlink($fullOld);
            }
            $logoPath = $uploadedLogo;
        }

        $p = [
            'nom'         => $d['nom'],
            'description' => $d['description'],
            'regles'      => $d['regles'],
            'logo'        => $logoPath
        ];

        if ($id) {
            // Si le groupe avait été rejeté, la modification le repasse en attente d'approbation
            $this->run(
                "UPDATE groupe
                 SET nom = :nom, description = :description, regles = :regles, logo = :logo,
                     statut = IF(statut = 'rejete', 'en_attente', statut),
                     motif_rejet = IF(statut = 'rejete', NULL, motif_rejet)
                 WHERE id = :id AND id_createur = :uid",
                $p + ['id' => $id, 'uid' => $this->uid]
            );
            $this->mezen_rendez_vous_flash('success', 'Le groupe a été modifié avec succès.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $id]);
        } else {
            // Tout nouveau groupe démarre avec statut = 'en_attente' (approbation admin requise)
            $this->run(
                "INSERT INTO groupe (nom, description, regles, logo, statut, id_createur)
                 VALUES (:nom, :description, :regles, :logo, 'en_attente', :uid)",
                $p + ['uid' => $this->uid]
            );
            $newId = (int)$this->db->lastInsertId();
            $this->run(
                "INSERT INTO membre_groupe (id_user, id_groupe, statut, date_demande, date_adhesion)
                 VALUES (:uid, :gid, 'accepte', NOW(), NOW())",
                ['uid' => $this->uid, 'gid' => $newId]
            );
            $this->mezen_rendez_vous_flash('success', 'Votre groupe a été créé ! Il est actuellement « En attente » de validation par l’administrateur.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $newId]);
        }
    }

    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();
        $id = (int)($_POST['id'] ?? 0);

        $g = $this->trouverGroupe($id);
        if (!$g || $g->getIdCreateur() !== $this->uid) {
            $this->mezen_rendez_vous_flash('danger', 'Accès refusé : la suppression ne peut s’appliquer que pour le créateur propriétaire du groupe.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        if ($g->getLogo()) {
            $full = PUBLIC_PATH . '/' . $g->getLogo();
            if (is_file($full)) @unlink($full);
        }

        $this->run("DELETE FROM groupe WHERE id = :id AND id_createur = :uid", ['id' => $id, 'uid' => $this->uid]);
        $this->mezen_rendez_vous_flash('success', 'Le groupe a été supprimé.');
        $this->mezen_rendez_vous_redirect('groupes');
    }

    private function fetchGroupPublications(int $gid, string $q, string $cat, string $type, string $tri, int $page, int $perPage = 4): array
    {
        $uid = (int)$this->uid;
        $wPub = "p.id_groupe = :gid AND p.statut IN ('publiee', 'signalee')";
        $pPub = ['gid' => $gid];

        if ($q !== '') {
            $wPub .= " AND (p.titre LIKE :q OR p.contenu LIKE :q)";
            $pPub['q'] = '%' . $q . '%';
        }
        if ($cat !== '') {
            $wPub .= " AND p.categorie = :cat";
            $pPub['cat'] = $cat;
        }
        if ($type !== '' && in_array($type, ['question', 'experience', 'conseil'], true)) {
            $wPub .= " AND p.type_publication = :type";
            $pPub['type'] = $type;
        }

        $totalPub = (int)$this->run("SELECT COUNT(*) FROM publication p WHERE $wPub", $pPub)->fetchColumn();
        $pagesPub = max(1, (int)ceil($totalPub / $perPage));
        $page = min($pagesPub, max(1, $page));
        $offset = ($page - 1) * $perPage;

        $orderSql = "p.date_publication DESC, p.id DESC";
        if ($tri === 'ancien') {
            $orderSql = "p.date_publication ASC, p.id ASC";
        } elseif ($tri === 'likes') {
            $orderSql = "nb_likes DESC, p.date_publication DESC";
        }

        // JOINTURE ENTRE LES 3 ENTITÉS : groupe <-> publication <-> commentaire
        $sqlPub = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
                      (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id AND pl.type = 'like') AS nb_likes,
                      (SELECT COUNT(*) FROM publication_like pl_d WHERE pl_d.id_publication = p.id AND pl_d.type = 'dislike') AS nb_dislikes,
                      COUNT(DISTINCT c.id) AS nb_commentaires,
                      (SELECT pl2.type FROM publication_like pl2 WHERE pl2.id_publication = p.id AND pl2.id_user = $uid LIMIT 1) AS user_reaction
                   FROM publication p
                   JOIN groupe g ON g.id = p.id_groupe
                   JOIN user u ON u.id = p.id_utilisateur
                   LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut IN ('publie', 'signale')
                   WHERE $wPub
                   GROUP BY p.id
                   ORDER BY $orderSql
                   LIMIT :lim OFFSET :off";

        $pList = $pPub;
        $pList['lim'] = $perPage;
        $pList['off'] = $offset;

        $rowsPub = $this->run($sqlPub, $pList)->fetchAll();
        $publications = array_map([$this, 'hydratePublication'], $rowsPub);

        return [$publications, $totalPub, $page, $pagesPub];
    }

    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $groupe = $this->trouverGroupe($id);

        if (!$groupe || ($groupe->getStatut() !== 'approuve' && $groupe->getIdCreateur() !== $this->uid)) {
            $this->mezen_rendez_vous_flash('danger', 'Groupe introuvable ou non accessible pour le moment.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        // Membres actifs du groupe
        $membres = $this->run(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom, u.identifiant, m.date_adhesion,
                    IF(u.id = :owner, 1, 0) AS est_createur
             FROM membre_groupe m
             JOIN user u ON u.id = m.id_user
             WHERE m.id_groupe = :gid AND m.statut = 'accepte'
             ORDER BY est_createur DESC, m.date_adhesion ASC",
            ['gid' => $id, 'owner' => $groupe->getIdCreateur()]
        )->fetchAll();

        // Demandes d'adhésion en attente (visibles uniquement par le créateur)
        $demandesAdhesion = [];
        if ($groupe->getIdCreateur() === $this->uid) {
            $rowsDemandes = $this->run(
                "SELECT u.id AS id_user, CONCAT(u.prenom, ' ', u.nom) AS nom_user, u.email AS email_user,
                        m.id_groupe, g.nom AS nom_groupe, m.statut, m.date_demande
                 FROM membre_groupe m
                 JOIN user u ON u.id = m.id_user
                 JOIN groupe g ON g.id = m.id_groupe
                 WHERE m.id_groupe = :gid AND m.statut = 'en_attente'
                 ORDER BY m.date_demande ASC",
                ['gid' => $id]
            )->fetchAll();
            $demandesAdhesion = array_map(function ($r) {
                return new GabsiDemandeAdhesion(
                    (int)$r['id_user'],
                    $r['nom_user'],
                    $r['email_user'],
                    (int)$r['id_groupe'],
                    $r['nom_groupe'],
                    $r['statut'],
                    $r['date_demande']
                );
            }, $rowsDemandes);
        }

        $publications = [];
        $totalPub = 0;
        $pagePub = 1;
        $pagesPub = 1;
        $derniersCommentaires = [];

        $q = trim($_GET['q'] ?? '');
        $cat = trim($_GET['cat'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $tri = $_GET['tri'] ?? 'recent';
        $pp = (int)($_GET['pp'] ?? 1);

        if ($groupe->getEstMembre()) {
            [$publications, $totalPub, $pagePub, $pagesPub] = $this->fetchGroupPublications($id, $q, $cat, $type, $tri, $pp, 4);

            // Jointure explicite des 3 entités (groupe + publication + commentaire) pour les derniers commentaires du groupe
            $rowsComms = $this->run(
                "SELECT c.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur,
                        p.titre AS titre_publication, g.nom AS nom_groupe
                 FROM commentaire c
                 JOIN publication p ON p.id = c.id_publication
                 JOIN groupe g ON g.id = p.id_groupe
                 JOIN user u ON u.id = c.id_utilisateur
                 WHERE g.id = :gid AND p.statut IN ('publiee', 'signalee') AND c.statut IN ('publie', 'signale')
                 ORDER BY c.date_commentaire DESC
                 LIMIT 5",
                ['gid' => $id]
            )->fetchAll();
            $derniersCommentaires = array_map([$this, 'hydrateCommentaire'], $rowsComms);
        }

        // Liste complète des utilisateurs aléatoires / patients de la plateforme à inviter
        $patientsAInviter = $this->run(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom_complet, u.identifiant, u.email,
                    IF(EXISTS(SELECT 1 FROM invitation inv WHERE inv.id_groupe = :gid AND inv.id_invite = u.id AND inv.statut = 'en_attente'), 1, 0) AS deja_invite
             FROM user u
             WHERE u.role = 'patient'
               AND u.id != :uid
               AND u.id NOT IN (SELECT id_user FROM membre_groupe WHERE id_groupe = :gid AND statut = 'accepte')
             ORDER BY u.prenom, u.nom",
            ['uid' => $this->uid, 'gid' => $id]
        )->fetchAll();

        $this->render(
            'front/groupe-detail',
            compact(
                'groupe', 'membres', 'demandesAdhesion', 'publications', 'totalPub', 'pagePub', 'pagesPub',
                'derniersCommentaires', 'q', 'cat', 'type', 'tri', 'patientsAInviter'
            ),
            'front',
            $groupe->getNom(),
            'groupes',
            $groupe->getNom()
        );
    }

    /**
     * Endpoint AJAX pour la recherche instantanée de publications à l'intérieur d'un groupe
     */
    public function publicationsSearch(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $groupe = $this->trouverGroupe($id);

        if (!$groupe || !$groupe->getEstMembre()) {
            $this->jsonResponse(['error' => 'Non autorisé'], 403);
        }

        $q = trim($_GET['q'] ?? '');
        $cat = trim($_GET['cat'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $tri = $_GET['tri'] ?? 'recent';
        $pp = (int)($_GET['pp'] ?? 1);

        [$publications, $totalPub, $pagePub, $pagesPub] = $this->fetchGroupPublications($id, $q, $cat, $type, $tri, $pp, 4);
        $qs = ['id' => $id, 'q' => $q, 'cat' => $cat, 'type' => $type, 'tri' => $tri];

        $html = $this->renderPartial('front/_publications-list', [
            'publications' => $publications,
            'groupe'       => $groupe,
            'currentUid'   => $this->uid
        ]);
        $paginationHtml = gabsi_community_and_forum_pagination($pagePub, $pagesPub, 'groupe-detail', $qs, 'pp');

        $this->jsonResponse([
            'html'           => $html,
            'paginationHtml' => $paginationHtml,
            'total'          => $totalPub
        ]);
    }

    /**
     * Endpoint AJAX pour la recherche instantanée de membres/utilisateurs sur le clavier
     */
    public function usersSearch(): void
    {
        $gid = (int)($_GET['id'] ?? 0);
        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        $users = $this->run(
            "SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom_complet, u.identifiant, u.email,
                    IF(EXISTS(SELECT 1 FROM invitation inv WHERE inv.id_groupe = :gid AND inv.id_invite = u.id AND inv.statut = 'en_attente'), 1, 0) AS deja_invite
             FROM user u
             WHERE u.role = 'patient'
               AND u.id != :uid
               AND u.id NOT IN (SELECT id_user FROM membre_groupe WHERE id_groupe = :gid AND statut = 'accepte')
               AND (u.nom LIKE :q OR u.prenom LIKE :q OR u.identifiant LIKE :q OR CONCAT(u.prenom, ' ', u.nom) LIKE :q)
             ORDER BY u.prenom, u.nom
             LIMIT 20",
            ['uid' => $this->uid, 'gid' => $gid, 'q' => $like]
        )->fetchAll();

        $this->jsonResponse(['users' => $users]);
    }

    public function join(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();
        $id = (int)($_POST['id'] ?? 0);

        $g = $this->trouverGroupe($id);
        if (!$g || $g->getStatut() !== 'approuve') {
            $this->mezen_rendez_vous_flash('danger', 'Ce groupe n’est pas encore approuvé ou est introuvable.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        if ($g->getEstMembre()) {
            $this->mezen_rendez_vous_flash('info', 'Vous êtes déjà membre de ce groupe.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $id]);
        }

        $this->run(
            "INSERT INTO membre_groupe (id_user, id_groupe, statut, date_demande, date_adhesion)
             VALUES (:uid, :gid, 'en_attente', NOW(), NULL)
             ON DUPLICATE KEY UPDATE statut = 'en_attente', date_demande = NOW()",
            ['uid' => $this->uid, 'gid' => $id]
        );

        $this->mezen_rendez_vous_flash('success', 'Votre demande d’adhésion a été envoyée au créateur du groupe. Vous recevrez l’accès dès son approbation.');
        $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $id]);
    }

    public function leave(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();
        $id = (int)($_POST['id'] ?? 0);

        $g = $this->trouverGroupe($id);
        if (!$g) {
            $this->mezen_rendez_vous_redirect('groupes');
        }

        if ($g->getIdCreateur() === $this->uid) {
            $this->mezen_rendez_vous_flash('danger', 'Le créateur ne peut pas quitter son propre groupe. Vous pouvez le modifier ou le supprimer.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $id]);
        }

        $this->run("DELETE FROM membre_groupe WHERE id_user = :uid AND id_groupe = :gid", ['uid' => $this->uid, 'gid' => $id]);
        $this->mezen_rendez_vous_flash('info', 'Vous avez quitté le groupe.');
        $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $id]);
    }

    public function approveAdhesion(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $gid = (int)($_POST['id_groupe'] ?? 0);
        $uid = (int)($_POST['id_user'] ?? 0);

        $g = $this->trouverGroupe($gid);
        if (!$g || $g->getIdCreateur() !== $this->uid) {
            $this->mezen_rendez_vous_flash('danger', 'Accès refusé : seul le créateur peut approuver une adhésion.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        $this->run("UPDATE membre_groupe SET statut = 'accepte', date_adhesion = NOW() WHERE id_user = :uid AND id_groupe = :gid", ['uid' => $uid, 'gid' => $gid]);
        $this->mezen_rendez_vous_flash('success', 'La demande d’adhésion a été acceptée avec succès.');
        $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
    }

    public function rejectAdhesion(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $gid = (int)($_POST['id_groupe'] ?? 0);
        $uid = (int)($_POST['id_user'] ?? 0);

        $g = $this->trouverGroupe($gid);
        if (!$g || $g->getIdCreateur() !== $this->uid) {
            $this->mezen_rendez_vous_flash('danger', 'Accès refusé : seul le créateur peut rejeter une adhésion.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        $this->run("UPDATE membre_groupe SET statut = 'refuse' WHERE id_user = :uid AND id_groupe = :gid", ['uid' => $uid, 'gid' => $gid]);
        $this->mezen_rendez_vous_flash('info', 'La demande d’adhésion a été refusée.');
        $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
    }

    public function invite(): void
    {
        if (!$this->isPost()) {
            $this->mezen_rendez_vous_redirect('groupes');
        }
        $this->csrfCheck();

        $gid = (int)($_POST['id'] ?? 0);
        $g = $this->trouverGroupe($gid);

        if (!$g || !$g->getEstMembre()) {
            $this->mezen_rendez_vous_flash('danger', 'Vous devez être membre de ce groupe pour inviter quelqu’un.');
            $this->mezen_rendez_vous_redirect('groupes');
        }

        $inviteeId = (int)($_POST['id_invite'] ?? 0);
        if ($inviteeId <= 0) {
            $this->mezen_rendez_vous_flash('danger', 'Veuillez sélectionner un utilisateur valide de la plateforme.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
        }

        if ($inviteeId === $this->uid) {
            $this->mezen_rendez_vous_flash('info', 'Vous ne pouvez pas vous auto-inviter.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
        }

        $dejaMembre = (int)$this->run("SELECT COUNT(*) FROM membre_groupe WHERE id_user = :u AND id_groupe = :g AND statut = 'accepte'", ['u' => $inviteeId, 'g' => $gid])->fetchColumn();
        if ($dejaMembre > 0) {
            $this->mezen_rendez_vous_flash('info', 'Cette personne est déjà membre de ce groupe.');
            $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
        }

        $this->run(
            "INSERT INTO invitation (id_groupe, id_invite, id_inviteur, statut, date_invitation)
             VALUES (:g, :i, :u, 'en_attente', NOW())
             ON DUPLICATE KEY UPDATE date_invitation = NOW(), statut = 'en_attente'",
            ['g' => $gid, 'i' => $inviteeId, 'u' => $this->uid]
        );

        $this->mezen_rendez_vous_flash('success', 'Invitation envoyée avec succès au patient.');
        $this->mezen_rendez_vous_redirect('groupe-detail', ['id' => $gid]);
    }

    private function trouverGroupe(int $id): ?GabsiGroupe
    {
        $uid = (int)$this->uid;
        $sql = "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                  (SELECT COUNT(*) FROM membre_groupe m WHERE m.id_groupe = g.id AND m.statut = 'accepte') AS nb_membres,
                  (SELECT m2.statut FROM membre_groupe m2 WHERE m2.id_groupe = g.id AND m2.id_user = $uid) AS statut_adhesion,
                  IF(g.id_createur = $uid, 1, 0) AS est_createur,
                  IF(EXISTS(SELECT 1 FROM membre_groupe m3 WHERE m3.id_groupe = g.id AND m3.id_user = $uid AND m3.statut = 'accepte'), 1, 0) AS est_membre,
                  COUNT(DISTINCT p.id) AS nb_publications,
                  COUNT(DISTINCT c.id) AS nb_commentaires
                FROM groupe g
                JOIN user u ON u.id = g.id_createur
                LEFT JOIN publication p ON p.id_groupe = g.id AND p.statut IN ('publiee', 'signalee')
                LEFT JOIN commentaire c ON c.id_publication = p.id AND c.statut IN ('publie', 'signale')
                WHERE g.id = :gid
                GROUP BY g.id";
        $row = $this->run($sql, ['gid' => $id])->fetch();
        return $row ? $this->hydrateGroupe($row) : null;
    }
}
