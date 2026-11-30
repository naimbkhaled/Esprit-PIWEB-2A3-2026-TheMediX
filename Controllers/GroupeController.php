<?php
// =============================================================================
// CONTROLLER Groupe : gestion des groupes par les patients (Front-Office)
// =============================================================================
class GroupeController extends Controller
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

    public function home(): void
    {
        $this->redirect('groupes');
    }

    public function index(): void
    {
        $mine = ($_GET['onglet'] ?? '') === 'mes';
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        $uid = (int)$this->uid;

        $w = "1=1";
        $p = [];

        if ($mine) {
            $w .= " AND (g.id_createur = $uid OR (m.id_user = $uid AND m.statut = 'accepte'))";
        }

        if ($q !== '') {
            $w .= " AND (g.nom LIKE :q OR g.description LIKE :q)";
            $p['q'] = '%' . $q . '%';
        }

        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $w .= " AND g.statut = :s";
            $p['s'] = $statut;
        }

        $countSql = "SELECT COUNT(DISTINCT g.id) FROM groupe g 
                     LEFT JOIN membre_groupe m ON m.id_groupe = g.id AND m.id_user = $uid 
                     WHERE $w";
        $total = (int)$this->run($countSql, $p)->fetchColumn();
        $pages = max(1, (int)ceil($total / PER_PAGE));
        $page = min($pages, max(1, (int)($_GET['p'] ?? 1)));
        $offset = ($page - 1) * PER_PAGE;

        $sql = "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                  (SELECT COUNT(*) FROM membre_groupe m2 WHERE m2.id_groupe = g.id AND m2.statut = 'accepte') AS nb_membres,
                  (SELECT m3.statut FROM membre_groupe m3 WHERE m3.id_groupe = g.id AND m3.id_user = $uid) AS statut_adhesion,
                  IF(g.id_createur = $uid, 1, 0) AS est_createur,
                  IF(EXISTS(SELECT 1 FROM membre_groupe m4 WHERE m4.id_groupe = g.id AND m4.id_user = $uid AND m4.statut = 'accepte'), 1, 0) AS est_membre
                FROM groupe g
                JOIN user u ON u.id = g.id_createur
                LEFT JOIN membre_groupe m ON m.id_groupe = g.id AND m.id_user = $uid
                WHERE $w
                GROUP BY g.id
                ORDER BY g.date_creation DESC, g.id DESC
                LIMIT :lim OFFSET :off";

        $pList = $p;
        $pList['lim'] = PER_PAGE;
        $pList['off'] = $offset;

        $rows = $this->run($sql, $pList)->fetchAll();
        $groupes = array_map([$this, 'hydrateGroupe'], $rows);

        $this->render('front/groupes', compact('groupes', 'mine', 'q', 'statut', 'page', 'pages', 'total'), 'front', 'Groupes de soutien', 'groupes');
    }

    public function export(): void
    {
        $mine = ($_GET['onglet'] ?? '') === 'mes';
        $q = trim($_GET['q'] ?? '');
        $statut = $_GET['statut'] ?? '';
        $uid = (int)$this->uid;

        $w = "1=1";
        $p = [];

        if ($mine) {
            $w .= " AND (g.id_createur = $uid OR (m.id_user = $uid AND m.statut = 'accepte'))";
        }
        if ($q !== '') {
            $w .= " AND (g.nom LIKE :q OR g.description LIKE :q)";
            $p['q'] = '%' . $q . '%';
        }
        if ($statut !== '' && in_array($statut, self::STATUTS, true)) {
            $w .= " AND g.statut = :s";
            $p['s'] = $statut;
        }

        $sql = "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                  (SELECT COUNT(*) FROM membre_groupe m2 WHERE m2.id_groupe = g.id AND m2.statut = 'accepte') AS nb_membres,
                  (SELECT m3.statut FROM membre_groupe m3 WHERE m3.id_groupe = g.id AND m3.id_user = $uid) AS statut_adhesion,
                  IF(g.id_createur = $uid, 1, 0) AS est_createur,
                  IF(EXISTS(SELECT 1 FROM membre_groupe m4 WHERE m4.id_groupe = g.id AND m4.id_user = $uid AND m4.statut = 'accepte'), 1, 0) AS est_membre
                FROM groupe g
                JOIN user u ON u.id = g.id_createur
                LEFT JOIN membre_groupe m ON m.id_groupe = g.id AND m.id_user = $uid
                WHERE $w
                GROUP BY g.id
                ORDER BY g.date_creation DESC";

        $rows = $this->run($sql, $p)->fetchAll();
        $groupes = array_map([$this, 'hydrateGroupe'], $rows);
        $this->exporterCsv($groupes);
    }

    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $old = [];
        $groupe = null;

        if ($id) {
            $g = $this->trouverGroupe($id);
            if (!$g) {
                $this->flash('danger', 'Groupe introuvable.');
                $this->redirect('groupes');
            }
            // SEUL LE PROPRIÉTAIRE PEUT MODIFIER SON GROUPE
            if ($g->getIdCreateur() !== $this->uid) {
                $this->flash('danger', 'Accès refusé : la modification ne peut s’appliquer que pour le créateur propriétaire du groupe.');
                $this->redirect('groupe-detail', ['id' => $id]);
            }
            $groupe = $g;
            $old = [
                'nom'         => $g->getNom(),
                'description' => $g->getDescription(),
                'regles'      => $g->getRegles()
            ];
        }

        $this->render('front/groupe-form', ['id' => $id, 'old' => $old, 'errors' => [], 'groupe' => $groupe], 'front', $id ? 'Modifier le groupe' : 'Créer un groupe', 'groupe-form');
    }

    public function save(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $d = [
            'nom'         => trim($_POST['nom'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'regles'      => trim($_POST['regles'] ?? '')
        ];

        if ($id) {
            $g = $this->trouverGroupe($id);
            if (!$g || $g->getIdCreateur() !== $this->uid) {
                $this->flash('danger', 'Accès refusé : seule la personne propriétaire peut modifier ce groupe.');
                $this->redirect('groupes');
            }
        }

        $errors = $this->valider($d);
        if ($errors) {
            $this->render('front/groupe-form', ['id' => $id, 'old' => $d, 'errors' => $errors], 'front', $id ? 'Modifier le groupe' : 'Créer un groupe', 'groupe-form');
            return;
        }

        $p = [
            'nom'         => $d['nom'],
            'description' => $d['description'],
            'regles'      => $d['regles']
        ];

        if ($id) {
            $this->run("UPDATE groupe SET nom = :nom, description = :description, regles = :regles WHERE id = :id AND id_createur = :uid", $p + ['id' => $id, 'uid' => $this->uid]);
            $this->flash('success', 'Le groupe a été modifié avec succès.');
            $this->redirect('groupe-detail', ['id' => $id]);
        } else {
            $this->run("INSERT INTO groupe (nom, description, regles, statut, id_createur) VALUES (:nom, :description, :regles, 'approuve', :uid)", $p + ['uid' => $this->uid]);
            $newId = (int)$this->db->lastInsertId();
            // Le créateur est automatiquement membre actif de son propre groupe
            $this->run("INSERT INTO membre_groupe (id_user, id_groupe, statut, date_demande, date_adhesion) VALUES (:uid, :gid, 'accepte', NOW(), NOW())", ['uid' => $this->uid, 'gid' => $newId]);
            $this->flash('success', 'Votre groupe a été créé avec succès.');
            $this->redirect('groupe-detail', ['id' => $newId]);
        }
    }

    public function delete(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();
        $id = (int)($_POST['id'] ?? 0);

        // SEUL LE PROPRIÉTAIRE PEUT SUPPRIMER
        $g = $this->trouverGroupe($id);
        if (!$g || $g->getIdCreateur() !== $this->uid) {
            $this->flash('danger', 'Accès refusé : la suppression ne peut s’appliquer que pour le créateur propriétaire du groupe.');
            $this->redirect('groupes');
        }

        $this->run("DELETE FROM groupe WHERE id = :id AND id_createur = :uid", ['id' => $id, 'uid' => $this->uid]);
        $this->flash('success', 'Le groupe a été supprimé.');
        $this->redirect('groupes');
    }

    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $groupe = $this->trouverGroupe($id);

        if (!$groupe) {
            $this->flash('danger', 'Groupe introuvable.');
            $this->redirect('groupes');
        }

        // Membres actifs du groupe
        $membres = $this->run("SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom, u.identifiant, m.date_adhesion,
                                     IF(u.id = :owner, 1, 0) AS est_createur
                              FROM membre_groupe m
                              JOIN user u ON u.id = m.id_user
                              WHERE m.id_groupe = :gid AND m.statut = 'accepte'
                              ORDER BY est_createur DESC, m.date_adhesion ASC",
                              ['gid' => $id, 'owner' => $groupe->getIdCreateur()])->fetchAll();

        // Si l'utilisateur est le créateur du groupe : récupérer les demandes d'adhésion en attente
        $demandesAdhesion = [];
        if ($groupe->getIdCreateur() === $this->uid) {
            $rowsDemandes = $this->run("SELECT u.id AS id_user, CONCAT(u.prenom, ' ', u.nom) AS nom_user, u.email AS email_user,
                                               m.id_groupe, g.nom AS nom_groupe, m.statut, m.date_demande
                                        FROM membre_groupe m
                                        JOIN user u ON u.id = m.id_user
                                        JOIN groupe g ON g.id = m.id_groupe
                                        WHERE m.id_groupe = :gid AND m.statut = 'en_attente'
                                        ORDER BY m.date_demande ASC", ['gid' => $id])->fetchAll();
            $demandesAdhesion = array_map(function ($r) {
                return new DemandeAdhesion(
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

        // Si membre actif : charger les publications de CE GROUPE UNIQUEMENT
        $publications = [];
        $categoriesDispos = [];
        $q = trim($_GET['q'] ?? '');
        $cat = trim($_GET['cat'] ?? '');
        $type = trim($_GET['type'] ?? '');
        $tri = $_GET['tri'] ?? 'recent';

        if ($groupe->getEstMembre()) {
            $wPub = "p.id_groupe = :gid AND p.statut = 'publiee'";
            $pPub = ['gid' => $id, 'uid' => $this->uid];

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

            $orderSql = "p.date_publication DESC";
            if ($tri === 'ancien') {
                $orderSql = "p.date_publication ASC";
            } elseif ($tri === 'likes') {
                $orderSql = "nb_likes DESC, p.date_publication DESC";
            }

            $sqlPub = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS nom_auteur, g.nom AS nom_groupe,
                          (SELECT COUNT(*) FROM publication_like pl WHERE pl.id_publication = p.id) AS nb_likes,
                          (SELECT COUNT(*) FROM commentaire c WHERE c.id_publication = p.id AND c.statut != 'supprime') AS nb_commentaires,
                          IF(EXISTS(SELECT 1 FROM publication_like pl2 WHERE pl2.id_publication = p.id AND pl2.id_user = :uid), 1, 0) AS est_like
                       FROM publication p
                       JOIN user u ON u.id = p.id_utilisateur
                       JOIN groupe g ON g.id = p.id_groupe
                       WHERE $wPub
                       ORDER BY $orderSql";

            $rowsPub = $this->run($sqlPub, $pPub)->fetchAll();
            $publications = array_map([$this, 'hydratePublication'], $rowsPub);

            // Liste des catégories présentes pour les filtres
            $categoriesDispos = $this->run("SELECT DISTINCT categorie FROM publication WHERE id_groupe = :gid AND statut = 'publiee' ORDER BY categorie", ['gid' => $id])->fetchAll(PDO::FETCH_COLUMN);
        }

        // Liste des patients pour l'invitation par nom dans la plateforme
        $patientsAInviter = $this->run("SELECT u.id, CONCAT(u.prenom, ' ', u.nom) AS nom_complet, u.identifiant 
                                        FROM user u 
                                        WHERE u.role = 'patient' 
                                          AND u.id != :uid 
                                          AND u.id NOT IN (SELECT id_user FROM membre_groupe WHERE id_groupe = :gid)
                                        ORDER BY u.prenom, u.nom",
                                        ['uid' => $this->uid, 'gid' => $id])->fetchAll();

        $this->render('front/groupe-detail', compact(
            'groupe', 'membres', 'demandesAdhesion', 'publications', 'categoriesDispos',
            'q', 'cat', 'type', 'tri', 'patientsAInviter'
        ), 'front', $groupe->getNom(), 'groupes');
    }

    public function join(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();
        $id = (int)($_POST['id'] ?? 0);

        $g = $this->trouverGroupe($id);
        if (!$g) {
            $this->flash('danger', 'Groupe introuvable.');
            $this->redirect('groupes');
        }

        if ($g->getEstMembre()) {
            $this->flash('info', 'Vous êtes déjà membre de ce groupe.');
            $this->redirect('groupe-detail', ['id' => $id]);
        }

        // Demande d'adhésion nécessitant l'acceptation de l'administrateur / créateur du groupe
        $this->run("INSERT INTO membre_groupe (id_user, id_groupe, statut, date_demande, date_adhesion)
                    VALUES (:uid, :gid, 'en_attente', NOW(), NULL)
                    ON DUPLICATE KEY UPDATE statut = 'en_attente', date_demande = NOW()",
                    ['uid' => $this->uid, 'gid' => $id]);

        $this->flash('success', 'Votre demande d’adhésion a été envoyée au créateur du groupe. Vous recevrez l’accès dès son approbation.');
        $this->redirect('groupe-detail', ['id' => $id]);
    }

    public function leave(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();
        $id = (int)($_POST['id'] ?? 0);

        $g = $this->trouverGroupe($id);
        if (!$g) {
            $this->redirect('groupes');
        }

        if ($g->getIdCreateur() === $this->uid) {
            $this->flash('danger', 'Le créateur ne peut pas quitter son propre groupe. Vous pouvez le modifier ou le supprimer.');
            $this->redirect('groupe-detail', ['id' => $id]);
        }

        $this->run("DELETE FROM membre_groupe WHERE id_user = :uid AND id_groupe = :gid", ['uid' => $this->uid, 'gid' => $id]);
        $this->flash('info', 'Vous avez quitté le groupe.');
        $this->redirect('groupe-detail', ['id' => $id]);
    }

    public function approveAdhesion(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $gid = (int)($_POST['id_groupe'] ?? 0);
        $uid = (int)($_POST['id_user'] ?? 0);

        $g = $this->trouverGroupe($gid);
        if (!$g || $g->getIdCreateur() !== $this->uid) {
            $this->flash('danger', 'Accès refusé : seul le créateur peut approuver une adhésion.');
            $this->redirect('groupes');
        }

        $this->run("UPDATE membre_groupe SET statut = 'accepte', date_adhesion = NOW() WHERE id_user = :uid AND id_groupe = :gid", ['uid' => $uid, 'gid' => $gid]);
        $this->flash('success', 'La demande d’adhésion a été acceptée avec succès.');
        $this->redirect('groupe-detail', ['id' => $gid]);
    }

    public function rejectAdhesion(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $gid = (int)($_POST['id_groupe'] ?? 0);
        $uid = (int)($_POST['id_user'] ?? 0);

        $g = $this->trouverGroupe($gid);
        if (!$g || $g->getIdCreateur() !== $this->uid) {
            $this->flash('danger', 'Accès refusé : seul le créateur peut rejeter une adhésion.');
            $this->redirect('groupes');
        }

        $this->run("UPDATE membre_groupe SET statut = 'refuse' WHERE id_user = :uid AND id_groupe = :gid", ['uid' => $uid, 'gid' => $gid]);
        $this->flash('info', 'La demande d’adhésion a été refusée.');
        $this->redirect('groupe-detail', ['id' => $gid]);
    }

    public function invite(): void
    {
        if (!$this->isPost()) {
            $this->redirect('groupes');
        }
        $this->csrfCheck();

        $gid = (int)($_POST['id'] ?? 0);
        $g = $this->trouverGroupe($gid);

        if (!$g || !$g->getEstMembre()) {
            $this->flash('danger', 'Vous devez être membre de ce groupe pour inviter quelqu’un.');
            $this->redirect('groupes');
        }

        $inviteeId = (int)($_POST['id_invite'] ?? 0);
        $inviteeNameOrEmail = trim($_POST['invite_text'] ?? '');

        if ($inviteeId === 0 && $inviteeNameOrEmail !== '') {
            $found = $this->run("SELECT id FROM user WHERE role = 'patient' AND (identifiant = :v OR email = :v OR CONCAT(prenom, ' ', nom) LIKE :v)", ['v' => $inviteeNameOrEmail])->fetchColumn();
            if ($found) {
                $inviteeId = (int)$found;
            }
        }

        if ($inviteeId <= 0) {
            $this->flash('danger', 'Veuillez sélectionner un membre valide de la plateforme.');
            $this->redirect('groupe-detail', ['id' => $gid]);
        }

        if ($inviteeId === $this->uid) {
            $this->flash('info', 'Vous ne pouvez pas vous auto-inviter.');
            $this->redirect('groupe-detail', ['id' => $gid]);
        }

        $dejaMembre = (int)$this->run("SELECT COUNT(*) FROM membre_groupe WHERE id_user = :u AND id_groupe = :g AND statut = 'accepte'", ['u' => $inviteeId, 'g' => $gid])->fetchColumn();
        if ($dejaMembre > 0) {
            $this->flash('info', 'Cette personne est déjà membre de ce groupe.');
            $this->redirect('groupe-detail', ['id' => $gid]);
        }

        $this->run("INSERT INTO invitation (id_groupe, id_invite, id_inviteur, statut, date_invitation)
                    VALUES (:g, :i, :u, 'en_attente', NOW())
                    ON DUPLICATE KEY UPDATE date_invitation = NOW(), statut = 'en_attente'",
                    ['g' => $gid, 'i' => $inviteeId, 'u' => $this->uid]);

        $this->flash('success', 'Invitation envoyée avec succès au patient.');
        $this->redirect('groupe-detail', ['id' => $gid]);
    }

    private function trouverGroupe(int $id): ?Groupe
    {
        $uid = (int)$this->uid;
        $sql = "SELECT g.*, CONCAT(u.prenom, ' ', u.nom) AS nom_createur,
                  (SELECT COUNT(*) FROM membre_groupe m WHERE m.id_groupe = g.id AND m.statut = 'accepte') AS nb_membres,
                  (SELECT m2.statut FROM membre_groupe m2 WHERE m2.id_groupe = g.id AND m2.id_user = $uid) AS statut_adhesion,
                  IF(g.id_createur = $uid, 1, 0) AS est_createur,
                  IF(EXISTS(SELECT 1 FROM membre_groupe m3 WHERE m3.id_groupe = g.id AND m3.id_user = $uid AND m3.statut = 'accepte'), 1, 0) AS est_membre
                FROM groupe g
                JOIN user u ON u.id = g.id_createur
                WHERE g.id = :gid";
        $row = $this->run($sql, ['gid' => $id])->fetch();
        return $row ? $this->hydrateGroupe($row) : null;
    }
}
