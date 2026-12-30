<?php
require_once ROOT . '/app/config/NaimDatabase.php';
require_once ROOT . '/app/models/NaimDossierMedicalModel.php';
require_once ROOT . '/app/models/NaimAntecedentMedicalModel.php';

class NaimAdminController
{
    public const PER_PAGE = 10;

    /** Alert texts: the URL only carries a key (?saved=role) */
    public const FLASH = [
        'role'               => ['Rôle mis à jour',        "Le rôle de l'utilisateur a été modifié."],
        'active'             => ['Compte mis à jour',      'Le statut du compte a été modifié.'],
        'dossier_deleted'    => ['Dossier supprimé',       'Le dossier médical et son historique ont été définitivement supprimés.'],
        'antecedent_deleted' => ['Antécédent supprimé',    "L'antécédent a été supprimé."],
        'note_deleted'       => ['Note supprimée',         'La note de consultation a été supprimée.'],
    ];

    private PDO $db;
    private NaimAuthController $auth;

    public function __construct(NaimAuthController $auth)
    {
        $this->db   = NaimDatabase::getConnexion();
        $this->auth = $auth;
    }

    private function csrfOk(array $post): bool
    {
        return $this->auth->verifyCsrfToken($post['csrf_token'] ?? null);
    }

    private function like(string $s): string
    {
        return '%' . addcslashes($s, '%_\\') . '%';
    }

    // ============================ AUDIT ============================
    public function log(int $adminId, string $action, string $target): void
    {
        $stmt = $this->db->prepare('INSERT INTO audit_log (admin_id, action, target) VALUES (:a, :ac, :t)');
        $stmt->execute(['a' => $adminId, 'ac' => $action, 't' => mb_substr($target, 0, 255)]);
    }

    public function recentActivity(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.action, l.target, l.created_at, u.username
             FROM audit_log l LEFT JOIN users u ON u.id = l.admin_id
             ORDER BY l.id DESC LIMIT :n'
        );
        $stmt->bindValue(':n', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // ============================ OVERVIEW ============================
    public function getStats(): array
    {
        $one = fn(string $sql) => (int) $this->db->query($sql)->fetchColumn();
        return [
            'patients'    => $one("SELECT COUNT(*) FROM users WHERE role = 'user'"),
            'doctors'     => $one("SELECT COUNT(*) FROM users WHERE role = 'doctor'"),
            'dossiers'    => $one('SELECT COUNT(*) FROM dossier_medical'),
            'antecedents' => $one('SELECT COUNT(*) FROM antecedent_medical'),
            'notes'       => $one('SELECT COUNT(*) FROM consultation_note'),
            'inactive'    => $one('SELECT COUNT(*) FROM users WHERE is_active = 0'),
            'no_record'   => $one("SELECT COUNT(*) FROM users u
                                   WHERE u.role = 'user' AND u.is_active = 1
                                     AND NOT EXISTS (SELECT 1 FROM dossier_medical d WHERE d.user_id = u.id)"),
        ];
    }

    public function antecedentsByType(): array
    {
        return $this->db->query(
            'SELECT type, COUNT(*) AS n FROM antecedent_medical GROUP BY type ORDER BY n DESC'
        )->fetchAll();
    }

    public function bloodGroupStats(): array
    {
        return $this->db->query(
            'SELECT groupe_sanguin AS g, COUNT(*) AS n FROM dossier_medical
             WHERE groupe_sanguin IS NOT NULL GROUP BY groupe_sanguin ORDER BY n DESC'
        )->fetchAll();
    }
    /** New medical records per month, last N months (missing months are filled with 0) */
public function recordsPerMonth(int $months = 6): array
{
    $stmt = $this->db->prepare(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS n
         FROM dossier_medical
         WHERE created_at >= DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL :k MONTH)
         GROUP BY m"
    );
    $stmt->bindValue(':k', $months - 1, PDO::PARAM_INT);
    $stmt->execute();
    $found = array_column($stmt->fetchAll(), 'n', 'm');

    $moisFr = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
    $out = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        $ts  = strtotime("first day of -$i month");
        $key = date('Y-m', $ts);
        $lbl = $moisFr[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
        $out[] = ['label' => $lbl, 'n' => (int) ($found[$key] ?? 0)];
    }
    return $out;
}

    // ============================ USERS ============================
    public function listUsers(string $search, string $role): array
    {
        $q = $this->like($search);
        $sql = 'SELECT id, username, email, role, is_active, created_at FROM users
                WHERE (username LIKE :q1 OR email LIKE :q2)';
        $params = ['q1' => $q, 'q2' => $q];
        if (in_array($role, ['user', 'doctor', 'admin'], true)) {
            $sql .= ' AND role = :r';
            $params['r'] = $role;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY id ASC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function findUserBasic(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, username, role, is_active FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function setRole(int $adminId, array $post): array
    {
        if (!$this->csrfOk($post)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $id   = (int) ($post['id'] ?? 0);
        $role = (string) ($post['role'] ?? '');

        if (!in_array($role, ['user', 'doctor'], true)) {
            return ["Rôle invalide."];
        }
        if ($id === $adminId) {
            return ["Vous ne pouvez pas modifier votre propre rôle."];
        }
        $target = $this->findUserBasic($id);
        if (!$target) {
            return ["Utilisateur introuvable."];
        }
        if ($target['role'] === 'admin') {
            return ["Les comptes administrateurs ne peuvent pas être modifiés ici."];
        }

        $this->db->prepare('UPDATE users SET role = :r WHERE id = :id')->execute(['r' => $role, 'id' => $id]);
        $this->log($adminId, 'role_change', $target['username'] . ': ' . $target['role'] . ' -> ' . $role);
        return [];
    }

    public function setActive(int $adminId, array $post): array
    {
        if (!$this->csrfOk($post)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $id     = (int) ($post['id'] ?? 0);
        $rawActive = (string) ($post['active'] ?? '');
        if (!in_array($rawActive, ['0', '1'], true)) {
            return ["Statut invalide."];
        }
        $active = $rawActive === '1' ? 1 : 0;

        if ($id === $adminId) {
            return ["Vous ne pouvez pas désactiver votre propre compte."];
        }
        $target = $this->findUserBasic($id);
        if (!$target) {
            return ["Utilisateur introuvable."];
        }
        if ($target['role'] === 'admin') {
            return ["Les comptes administrateurs ne peuvent pas être modifiés ici."];
        }

        $this->db->prepare('UPDATE users SET is_active = :a WHERE id = :id')->execute(['a' => $active, 'id' => $id]);
        $this->log($adminId, 'toggle_active', $target['username'] . ($active ? ' activé' : ' désactivé'));
        return [];
    }

    // ============================ PAGINATION HELPER ============================
    /** $select, $from, $where and $order are constants written in this class, never user input */
    private function paginate(string $select, string $from, string $where, array $params, string $order, int $page): array
    {
        $c = $this->db->prepare("SELECT COUNT(*) FROM $from $where");
        $c->execute($params);
        $total = (int) $c->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, $page), $pages);

        $s = $this->db->prepare("SELECT $select FROM $from $where ORDER BY $order LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) {
            $s->bindValue(':' . $k, $v);
        }
        $s->bindValue(':lim', self::PER_PAGE, PDO::PARAM_INT);
        $s->bindValue(':off', ($page - 1) * self::PER_PAGE, PDO::PARAM_INT);
        $s->execute();

        return ['rows' => $s->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    // ============================ DOSSIERS ============================
    public function listDossiers(string $search, string $groupe, int $page): array
    {
        $q = $this->like($search);
        $where = 'WHERE (u.username LIKE :q1 OR u.email LIKE :q2)';
        $params = ['q1' => $q, 'q2' => $q];
        if ($groupe !== '' && in_array($groupe, NaimDossierMedicalModel::BLOOD_GROUPS, true)) {
            $where .= ' AND d.groupe_sanguin = :g';
            $params['g'] = $groupe;
        }
        return $this->paginate(
            'd.id, d.groupe_sanguin, d.date_naissance, d.created_at, u.username, u.email, u.is_active,
             (SELECT COUNT(*) FROM antecedent_medical a WHERE a.dossier_id = d.id) AS nb_ant,
             (SELECT COUNT(*) FROM consultation_note c WHERE c.dossier_id = d.id) AS nb_notes',
            'dossier_medical d JOIN users u ON u.id = d.user_id',
            $where, $params, 'd.id DESC', $page
        );
    }

    public function deleteDossier(int $adminId, array $post): array
    {
        return $this->deleteById(
            $adminId, $post,
            'SELECT u.username FROM dossier_medical d JOIN users u ON u.id = d.user_id WHERE d.id = :id',
            'DELETE FROM dossier_medical WHERE id = :id',
            'delete_dossier', 'Dossier introuvable.'
        );
    }

    // ============================ ANTECEDENTS ============================
    public function listAntecedents(string $search, string $type, int $page): array
    {
        $q = $this->like($search);
        $where = 'WHERE (a.titre LIKE :q1 OR u.username LIKE :q2)';
        $params = ['q1' => $q, 'q2' => $q];
        if (array_key_exists($type, NaimAntecedentMedicalModel::TYPES)) {
            $where .= ' AND a.type = :t';
            $params['t'] = $type;
        }
        return $this->paginate(
            'a.id, a.type, a.titre, a.date_evenement, a.dossier_id, u.username',
            'antecedent_medical a JOIN dossier_medical d ON d.id = a.dossier_id JOIN users u ON u.id = d.user_id',
            $where, $params, 'a.id DESC', $page
        );
    }

    public function deleteAntecedent(int $adminId, array $post): array
    {
        return $this->deleteById(
            $adminId, $post,
            'SELECT a.titre, u.username FROM antecedent_medical a
             JOIN dossier_medical d ON d.id = a.dossier_id JOIN users u ON u.id = d.user_id WHERE a.id = :id',
            'DELETE FROM antecedent_medical WHERE id = :id',
            'delete_antecedent', 'Antécédent introuvable.'
        );
    }

    // ============================ NOTES ============================
    public function listNotes(string $search, int $page): array
    {
        $q = $this->like($search);
        $where = 'WHERE (c.motif LIKE :q1 OR p.username LIKE :q2 OR doc.username LIKE :q3)';
        return $this->paginate(
            'c.id, c.motif, c.created_at, c.dossier_id, p.username AS patient, doc.username AS doctor',
            'consultation_note c
             JOIN dossier_medical d ON d.id = c.dossier_id
             JOIN users p ON p.id = d.user_id
             JOIN users doc ON doc.id = c.doctor_id',
            $where, ['q1' => $q, 'q2' => $q, 'q3' => $q], 'c.id DESC', $page
        );
    }

    public function deleteNote(int $adminId, array $post): array
    {
        return $this->deleteById(
            $adminId, $post,
            'SELECT c.motif, u.username FROM consultation_note c
             JOIN dossier_medical d ON d.id = c.dossier_id JOIN users u ON u.id = d.user_id WHERE c.id = :id',
            'DELETE FROM consultation_note WHERE id = :id',
            'delete_note', 'Note introuvable.'
        );
    }

    // ============================ SHARED DELETE ============================
    private function deleteById(int $adminId, array $post, string $labelSql, string $deleteSql, string $action, string $notFound): array
    {
        if (!$this->csrfOk($post)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $id = (int) ($post['id'] ?? 0);

        $s = $this->db->prepare($labelSql);
        $s->execute(['id' => $id]);
        $row = $s->fetch();
        if (!$row) {
            return [$notFound];
        }

        $this->db->prepare($deleteSql)->execute(['id' => $id]);
        $this->log($adminId, $action, '#' . $id . ' - ' . implode(' / ', $row));
        return [];
    }

    // ============================ CSV EXPORT ============================
    private function csvSafe($v): string
    {
        $s = (string) ($v ?? '');
        return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; // blocks formula injection in Excel
    }

    public function exportCsv(int $adminId, string $type): void
    {
        if ($type === 'dossiers') {
            $head = ["Nom d'utilisateur", 'E-mail', 'Groupe sanguin', 'Date de naissance', 'Sexe', 'Taille (cm)', 'Poids (kg)', 'Créé le'];
            $sql  = 'SELECT u.username, u.email, d.groupe_sanguin, d.date_naissance, d.sexe,
                            d.taille_cm, d.poids_kg, d.created_at
                     FROM dossier_medical d JOIN users u ON u.id = d.user_id ORDER BY d.id';
        } elseif ($type === 'antecedents') {
            $head = ['Patient', 'Type', 'Titre', 'Date', 'Description'];
            $sql  = 'SELECT u.username, a.type, a.titre, a.date_evenement, a.description
                     FROM antecedent_medical a
                     JOIN dossier_medical d ON d.id = a.dossier_id JOIN users u ON u.id = d.user_id
                     ORDER BY a.id';
        } else {
            http_response_code(404);
            exit('Export inconnu.');
        }

        $this->log($adminId, 'export_csv', $type);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $type . '_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows accents correctly
        fputcsv($out, $head, ';', '"', '\\');
        foreach ($this->db->query($sql) as $row) {
            fputcsv($out, array_map([$this, 'csvSafe'], array_values($row)), ';', '"', '\\');
        }
        fclose($out);
        exit;
    }
}