<?php
require_once ROOT . '/app/config/NaimDatabase.php';
require_once ROOT . '/app/models/NaimDossierMedicalModel.php';

class NaimDoctorController
{
    private PDO $db;
    private NaimAuthController $auth;

    public function __construct(NaimAuthController $auth)
    {
        $this->db   = NaimDatabase::getConnexion();
        $this->auth = $auth;
    }

    /** All active patients that have a record, with optional search */
    public function listPatients(string $search = ''): array
    {
        $q = '%' . $search . '%';
        $stmt = $this->db->prepare(
            'SELECT u.username, u.email, d.id AS dossier_id, d.groupe_sanguin, d.date_naissance,
                    (SELECT COUNT(*) FROM antecedent_medical a WHERE a.dossier_id = d.id) AS nb_antecedents
             FROM dossier_medical d JOIN users u ON u.id = d.user_id
             WHERE u.is_active = 1 AND u.role = \'user\'
               AND (u.username LIKE :q1 OR u.email LIKE :q2)
             ORDER BY u.username ASC'
        );
        $stmt->execute(['q1' => $q, 'q2' => $q]);
        return $stmt->fetchAll();
    }

    public function countPatients(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM dossier_medical')->fetchColumn();
    }

    public function countMyNotes(int $doctorId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM consultation_note WHERE doctor_id = :d');
        $stmt->execute(['d' => $doctorId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array{dossier: NaimDossierMedicalModel, username: string, email: string}|null */
    public function findPatient(int $dossierId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, u.username, u.email
             FROM dossier_medical d JOIN users u ON u.id = d.user_id
             WHERE d.id = :id AND u.role = \'user\' LIMIT 1'
        );
        $stmt->execute(['id' => $dossierId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return [
            'dossier'  => NaimDossierMedicalModel::fromArray($row),
            'username' => (string) $row['username'],
            'email'    => (string) $row['email'],
        ];
    }

    public function addNote(int $doctorId, int $dossierId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        if (!$this->findPatient($dossierId)) {
            return ["Patient introuvable."];
        }

        $motif = trim($post['motif'] ?? '');
        $diag  = trim($post['diagnostic'] ?? '');
        $presc = trim($post['prescription'] ?? '');
        $errors = [];

        if ($motif === '' || mb_strlen($motif) > 200) {
            $errors[] = "Le motif de consultation est obligatoire (200 caractères maximum).";
        }
        if (mb_strlen($diag) > 2000 || mb_strlen($presc) > 2000) {
            $errors[] = "Le diagnostic et l'ordonnance sont limités à 2000 caractères.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO consultation_note (dossier_id, doctor_id, motif, diagnostic, prescription)
             VALUES (:d, :doc, :m, :dg, :p)'
        );
        $stmt->execute([
            'd'   => $dossierId,
            'doc' => $doctorId,
            'm'   => $motif,
            'dg'  => $diag === '' ? null : $diag,
            'p'   => $presc === '' ? null : $presc,
        ]);
        return [];
    }

    /** A doctor can only delete his own notes */
    public function deleteNote(int $doctorId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $stmt = $this->db->prepare('DELETE FROM consultation_note WHERE id = :id AND doctor_id = :doc');
        $stmt->execute(['id' => (int) ($post['id'] ?? 0), 'doc' => $doctorId]);
        return $stmt->rowCount() === 1 ? [] : ["Note introuvable, ou elle appartient à un autre médecin."];
    }
}