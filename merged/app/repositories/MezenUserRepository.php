<?php





class MezenUserRepository extends MezenRepository
{
    public function findById(int $id): ?array
    {
        $sql = 'SELECT u.*,
                       p.date_naissance, p.groupe_sanguin, p.allergies,
                       m.specialite, m.numero_ordre, m.cabinet
                FROM users u
                LEFT JOIN patients p ON p.user_id = u.id
                LEFT JOIN medecins m ON m.user_id = u.id
                WHERE u.id = :id
                LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT * FROM users WHERE email = :email LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->thamer_vaccination_db()->prepare('SELECT 1 FROM users WHERE email = :email AND id != :id LIMIT 1');
            $stmt->execute([':email' => $email, ':id' => $excludeId]);
        } else {
            $stmt = $this->thamer_vaccination_db()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
        }
        return (bool) $stmt->fetchColumn();
    }

    public function createUser(array $userData, array $roleData = []): int
    {
        $pdo = $this->thamer_vaccination_db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (nom, prenom, email, mot_de_passe, role, telephone, statut)
                 VALUES (:nom, :prenom, :email, :mot_de_passe, :role, :telephone, :statut)'
            );
            $stmt->execute([
                ':nom' => $userData['nom'],
                ':prenom' => $userData['prenom'],
                ':email' => $userData['email'],
                ':mot_de_passe' => $userData['mot_de_passe'],
                ':role' => $userData['role'],
                ':telephone' => $userData['telephone'] ?? null,
                ':statut' => $userData['statut'] ?? 'actif',
            ]);
            $userId = (int) $pdo->lastInsertId();

            if ($userData['role'] === 'patient') {
                $stmtPat = $pdo->prepare(
                    'INSERT INTO patients (user_id, date_naissance, groupe_sanguin, allergies)
                     VALUES (:user_id, :date_naissance, :groupe_sanguin, :allergies)'
                );
                $stmtPat->execute([
                    ':user_id' => $userId,
                    ':date_naissance' => !empty($roleData['date_naissance']) ? $roleData['date_naissance'] : null,
                    ':groupe_sanguin' => !empty($roleData['groupe_sanguin']) ? $roleData['groupe_sanguin'] : null,
                    ':allergies' => !empty($roleData['allergies']) ? $roleData['allergies'] : null,
                ]);
            } elseif ($userData['role'] === 'medecin') {
                $stmtMed = $pdo->prepare(
                    'INSERT INTO medecins (user_id, specialite, numero_ordre, cabinet)
                     VALUES (:user_id, :specialite, :numero_ordre, :cabinet)'
                );
                $stmtMed->execute([
                    ':user_id' => $userId,
                    ':specialite' => $roleData['specialite'] ?? '',
                    ':numero_ordre' => $roleData['numero_ordre'] ?? '',
                    ':cabinet' => $roleData['cabinet'] ?? '',
                ]);
            }

            $pdo->commit();
            return $userId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function updateUser(int $id, array $userData, array $roleData = []): bool
    {
        $pdo = $this->thamer_vaccination_db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE users SET nom = :nom, prenom = :prenom, email = :email, telephone = :telephone
                 WHERE id = :id'
            );
            $stmt->execute([
                ':nom' => $userData['nom'],
                ':prenom' => $userData['prenom'],
                ':email' => $userData['email'],
                ':telephone' => $userData['telephone'] ?? null,
                ':id' => $id,
            ]);

            $existing = $this->findById($id);
            if ($existing) {
                if ($existing['role'] === 'patient') {
                    $stmtCheck = $pdo->prepare('SELECT 1 FROM patients WHERE user_id = :id');
                    $stmtCheck->execute([':id' => $id]);
                    if ($stmtCheck->fetchColumn()) {
                        $stmtPat = $pdo->prepare(
                            'UPDATE patients SET date_naissance = :date_naissance, groupe_sanguin = :groupe_sanguin, allergies = :allergies
                             WHERE user_id = :user_id'
                        );
                    } else {
                        $stmtPat = $pdo->prepare(
                            'INSERT INTO patients (user_id, date_naissance, groupe_sanguin, allergies)
                             VALUES (:user_id, :date_naissance, :groupe_sanguin, :allergies)'
                        );
                    }
                    $stmtPat->execute([
                        ':user_id' => $id,
                        ':date_naissance' => !empty($roleData['date_naissance']) ? $roleData['date_naissance'] : null,
                        ':groupe_sanguin' => !empty($roleData['groupe_sanguin']) ? $roleData['groupe_sanguin'] : null,
                        ':allergies' => !empty($roleData['allergies']) ? $roleData['allergies'] : null,
                    ]);
                } elseif ($existing['role'] === 'medecin') {
                    $stmtCheck = $pdo->prepare('SELECT 1 FROM medecins WHERE user_id = :id');
                    $stmtCheck->execute([':id' => $id]);
                    if ($stmtCheck->fetchColumn()) {
                        $stmtMed = $pdo->prepare(
                            'UPDATE medecins SET specialite = :specialite, numero_ordre = :numero_ordre, cabinet = :cabinet
                             WHERE user_id = :user_id'
                        );
                    } else {
                        $stmtMed = $pdo->prepare(
                            'INSERT INTO medecins (user_id, specialite, numero_ordre, cabinet)
                             VALUES (:user_id, :specialite, :numero_ordre, :cabinet)'
                        );
                    }
                    $stmtMed->execute([
                        ':user_id' => $id,
                        ':specialite' => $roleData['specialite'] ?? ($existing['specialite'] ?? ''),
                        ':numero_ordre' => $roleData['numero_ordre'] ?? ($existing['numero_ordre'] ?? ''),
                        ':cabinet' => $roleData['cabinet'] ?? ($existing['cabinet'] ?? ''),
                    ]);
                }
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function updatePassword(int $id, string $hash): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare('UPDATE users SET mot_de_passe = :hash WHERE id = :id');
        return $stmt->execute([':hash' => $hash, ':id' => $id]);
    }

    public function toggleStatus(int $id): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            "UPDATE users SET statut = IF(statut = 'actif', 'suspendu', 'actif') WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    public function deleteUser(int $id): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function getAllDoctors(string $specialite = '', string $search = ''): array
    {
        $sql = "SELECT u.id, u.nom, u.prenom, u.email, u.telephone, u.statut,
                       m.specialite, m.numero_ordre, m.cabinet
                FROM users u
                INNER JOIN medecins m ON m.user_id = u.id
                WHERE u.role = 'medecin' AND u.statut = 'actif'";
        $params = [];

        if ($specialite !== '') {
            $sql .= ' AND m.specialite = :specialite';
            $params[':specialite'] = $specialite;
        }
        if ($search !== '') {
            $sql .= ' AND (u.nom LIKE :q1 OR u.prenom LIKE :q2 OR m.specialite LIKE :q3 OR m.cabinet LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
        }

        $sql .= ' ORDER BY u.nom ASC, u.prenom ASC';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getSpecialties(): array
    {
        $stmt = $this->thamer_vaccination_db()->query(
            "SELECT DISTINCT m.specialite
             FROM medecins m
             INNER JOIN users u ON u.id = m.user_id
             WHERE u.statut = 'actif' AND m.specialite != ''
             ORDER BY m.specialite ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function paginateUsers(string $role = '', string $search = '', string $statut = '', int $limit = 10, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];

        if ($role !== '') {
            $where[] = 'u.role = :role';
            $params[':role'] = $role;
        }
        if ($statut !== '') {
            $where[] = 'u.statut = :statut';
            $params[':statut'] = $statut;
        }
        if ($search !== '') {
            $where[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql = 'SELECT u.*, m.specialite, m.numero_ordre, m.cabinet,
                       p.date_naissance, p.groupe_sanguin, p.allergies
                FROM users u
                LEFT JOIN medecins m ON m.user_id = u.id
                LEFT JOIN patients p ON p.user_id = u.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY u.created_at DESC, u.id DESC
                LIMIT :lim OFFSET :off';

        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countUsers(string $role = '', string $search = '', string $statut = ''): int
    {
        $where = ['1=1'];
        $params = [];

        if ($role !== '') {
            $where[] = 'u.role = :role';
            $params[':role'] = $role;
        }
        if ($statut !== '') {
            $where[] = 'u.statut = :statut';
            $params[':statut'] = $statut;
        }
        if ($search !== '') {
            $where[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql = 'SELECT COUNT(*) FROM users u WHERE ' . implode(' AND ', $where);
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getDoctorPatients(int $medecinId, string $search = '', int $limit = 12, int $offset = 0): array
    {
        $where = ["u.role = 'patient'"];
        $params = [':med1' => $medecinId, ':med2' => $medecinId, ':med3' => $medecinId];

        if ($search !== '') {
            $where[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql = "SELECT DISTINCT u.id, u.nom, u.prenom, u.email, u.telephone, u.statut,
                       p.date_naissance, p.groupe_sanguin, p.allergies,
                       (SELECT COUNT(*) FROM rendez_vous r2 WHERE r2.patient_id = u.id AND r2.medecin_id = :med1) AS total_rdv,
                       (SELECT MAX(r3.date_heure) FROM rendez_vous r3 WHERE r3.patient_id = u.id AND r3.medecin_id = :med2) AS dernier_rdv
                FROM users u
                LEFT JOIN patients p ON p.user_id = u.id
                WHERE " . implode(' AND ', $where) . "
                  AND (
                    EXISTS (SELECT 1 FROM rendez_vous r WHERE r.patient_id = u.id AND r.medecin_id = :med3)
                    OR EXISTS (SELECT 1 FROM ordonnances o WHERE o.patient_id = u.id AND o.medecin_id = :med4)
                  )
                ORDER BY dernier_rdv DESC, u.nom ASC
                LIMIT :lim OFFSET :off";

        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->bindValue(':med1', $medecinId, PDO::PARAM_INT);
        $stmt->bindValue(':med2', $medecinId, PDO::PARAM_INT);
        $stmt->bindValue(':med3', $medecinId, PDO::PARAM_INT);
        $stmt->bindValue(':med4', $medecinId, PDO::PARAM_INT);
        foreach ($params as $key => $val) {
            if (!str_starts_with($key, ':med')) {
                $stmt->bindValue($key, $val, PDO::PARAM_STR);
            }
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countDoctorPatients(int $medecinId, string $search = ''): int
    {
        $where = ["u.role = 'patient'"];
        $params = [':med1' => $medecinId, ':med2' => $medecinId];

        if ($search !== '') {
            $where[] = '(u.nom LIKE :q1 OR u.prenom LIKE :q2 OR u.email LIKE :q3)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $sql = 'SELECT COUNT(DISTINCT u.id)
                FROM users u
                WHERE ' . implode(' AND ', $where) . '
                  AND (
                    EXISTS (SELECT 1 FROM rendez_vous r WHERE r.patient_id = u.id AND r.medecin_id = :med1)
                    OR EXISTS (SELECT 1 FROM ordonnances o WHERE o.patient_id = u.id AND o.medecin_id = :med2)
                  )';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getActivePatients(): array
    {
        $stmt = $this->thamer_vaccination_db()->query(
            "SELECT u.id, u.nom, u.prenom, u.email
             FROM users u
             WHERE u.role = 'patient' AND u.statut = 'actif'
             ORDER BY u.nom ASC, u.prenom ASC"
        );
        return $stmt->fetchAll();
    }

    public function isDoctorPatient(int $medecinId, int $patientId): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'SELECT 1
             FROM users u
             WHERE u.id = :pid AND u.role = \'patient\'
               AND (
                 EXISTS (SELECT 1 FROM rendez_vous r WHERE r.patient_id = :pid2 AND r.medecin_id = :mid1)
                 OR EXISTS (SELECT 1 FROM ordonnances o WHERE o.patient_id = :pid3 AND o.medecin_id = :mid2)
               )
             LIMIT 1'
        );
        $stmt->execute([
            ':pid' => $patientId,
            ':pid2' => $patientId,
            ':mid1' => $medecinId,
            ':pid3' => $patientId,
            ':mid2' => $medecinId,
        ]);
        return (bool) $stmt->fetchColumn();
    }

    public function countByRole(): array
    {
        $stmt = $this->thamer_vaccination_db()->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role');
        $counts = ['patient' => 0, 'medecin' => 0, 'admin' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['role']] = (int) $row['total'];
        }
        return $counts;
    }

    public function latestUsers(int $limit = 5): array
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.role, u.statut, u.created_at, m.specialite
             FROM users u
             LEFT JOIN medecins m ON m.user_id = u.id
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
