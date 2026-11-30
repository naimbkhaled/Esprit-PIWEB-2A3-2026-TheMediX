<?php
// =============================================================================
// CONTROLLER de base : rendu des vues, requêtes PDO préparées, outils communs
// =============================================================================
abstract class Controller
{
    protected PDO $db;
    protected const STATUTS = ['en_attente', 'approuve', 'rejete'];

    public function __construct()
    {
        $this->db = getConnexion();
    }

    protected function currentUserId(): int
    {
        if (empty($_SESSION['patient_id'])) {
            try {
                $id = $this->run("SELECT id FROM user WHERE role = 'patient' ORDER BY id LIMIT 1")->fetchColumn();
                $_SESSION['patient_id'] = $id ? (int)$id : 2;
            } catch (Exception $e) {
                $_SESSION['patient_id'] = 2; // Démo Patient par défaut
            }
        }
        return (int)$_SESSION['patient_id'];
    }

    protected function currentUser(): ?User
    {
        $id = $this->currentUserId();
        $row = $this->run("SELECT * FROM user WHERE id = :id", ['id' => $id])->fetch();
        if (!$row) return null;
        return new User(
            (int)$row['id'],
            $row['nom'],
            $row['prenom'],
            $row['email'],
            $row['identifiant'],
            $row['mot_de_passe'],
            $row['role']
        );
    }

    protected function render(
        string $view,
        array $data = [],
        string $layout = 'front',
        string $title = 'THE MEDIX',
        string $currentPage = ''
    ): void {
        extract($data);
        $user = $this->currentUser();
        ob_start();
        require __DIR__ . '/../Views/' . $view . '.php';
        $content = ob_get_clean();
        require __DIR__ . '/../Views/layouts/' . $layout . '.php';
    }

    protected function redirect(string $page, array $params = []): void
    {
        header('Location: ' . url($page, $params));
        exit;
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function flash(string $type, string $msg): void
    {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    }

    protected function csrfCheck(): void
    {
        if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
            http_response_code(403);
            die('Jeton CSRF invalide.');
        }
    }

    protected function run(string $sql, array $p = []): PDOStatement
    {
        $st = $this->db->prepare($sql);
        foreach ($p as $k => $v) {
            $st->bindValue(':' . $k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $st->execute();
        return $st;
    }

    protected function hydrateGroupe(array $r): Groupe
    {
        return new Groupe(
            (int)$r['id'],
            $r['nom'],
            $r['description'],
            $r['regles'],
            $r['statut'],
            $r['motif_rejet'],
            $r['date_creation'],
            (int)$r['id_createur'],
            $r['nom_createur'] ?? '',
            (int)($r['nb_membres'] ?? 0),
            (bool)($r['est_membre'] ?? false),
            $r['statut_adhesion'] ?? null,
            (bool)($r['est_createur'] ?? false)
        );
    }

    protected function hydratePublication(array $r): Publication
    {
        return new Publication(
            (int)$r['id'],
            $r['titre'],
            $r['contenu'],
            $r['categorie'],
            $r['type_publication'],
            $r['statut'],
            $r['date_publication'],
            (int)$r['id_utilisateur'],
            $r['nom_auteur'] ?? '',
            (int)$r['id_groupe'],
            $r['nom_groupe'] ?? '',
            (int)($r['nb_likes'] ?? 0),
            (int)($r['nb_commentaires'] ?? 0),
            (bool)($r['est_like'] ?? false)
        );
    }

    protected function hydrateCommentaire(array $r): Commentaire
    {
        return new Commentaire(
            (int)$r['id'],
            $r['contenu'],
            $r['date_commentaire'],
            (int)$r['id_publication'],
            (int)$r['id_utilisateur'],
            $r['nom_auteur'] ?? '',
            isset($r['id_parent']) && $r['id_parent'] !== null ? (int)$r['id_parent'] : null,
            $r['statut'],
            (int)($r['nb_likes'] ?? 0),
            (bool)($r['est_like'] ?? false),
            $r['reponses'] ?? []
        );
    }

    protected function exporterCsv(array $groupes): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="groupes_themedix.csv"');
        $f = fopen('php://output', 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['ID', 'Nom', 'Description', 'Règles', 'Statut', 'Créateur', 'Membres', 'Date de création'], ';', '"', '');
        foreach ($groupes as $g) {
            fputcsv($f, [
                $g->getId(),
                $g->getNom(),
                $g->getDescription(),
                $g->getRegles(),
                $g->getStatut(),
                $g->getNomCreateur(),
                $g->getNbMembres(),
                $g->getDateCreation()
            ], ';', '"', '');
        }
        fclose($f);
        exit;
    }
}
