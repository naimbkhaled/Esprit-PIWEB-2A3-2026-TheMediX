<?php





class MezenRendezVousRepository extends MezenRepository
{
    private static bool $meetingColsChecked = false;

    public function ensureMeetingColumns(): void
    {
        if (self::$meetingColsChecked) {
            return;
        }
        $pdo = $this->thamer_vaccination_db();
        $col = $pdo->query("SHOW COLUMNS FROM rendez_vous LIKE 'mode_consultation'")->fetch();
        if (!$col) {
            $pdo->exec(
                "ALTER TABLE rendez_vous
                 ADD COLUMN mode_consultation ENUM('presentiel', 'teams_outlook', 'google_meet_gmail') NOT NULL DEFAULT 'presentiel' AFTER motif,
                 ADD COLUMN email_meet VARCHAR(190) DEFAULT NULL AFTER mode_consultation,
                 ADD COLUMN lien_meet VARCHAR(500) DEFAULT NULL AFTER email_meet"
            );
        }
        self::$meetingColsChecked = true;
    }

    public function findById(int $id): ?array
    {
        $this->ensureMeetingColumns();
        $sql = 'SELECT r.*,
                       p.nom AS patient_nom, p.prenom AS patient_prenom, p.email AS patient_email, p.telephone AS patient_telephone,
                       pat.date_naissance AS patient_naissance, pat.groupe_sanguin AS patient_groupe, pat.allergies AS patient_allergies,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom, d.email AS medecin_email, d.telephone AS medecin_telephone,
                       med.specialite AS medecin_specialite, med.numero_ordre AS medecin_ordre, med.cabinet AS medecin_cabinet,
                       f.id AS fiche_id
                FROM rendez_vous r
                INNER JOIN users p ON p.id = r.patient_id
                LEFT JOIN patients pat ON pat.user_id = p.id
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                LEFT JOIN fiche_rendez_vous f ON f.rendez_vous_id = r.id
                WHERE r.id = :id
                LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function isSlotTaken(int $medecinId, string $dateHeure, ?int $excludeId = null): bool
    {
        $sql = 'SELECT 1 FROM rendez_vous WHERE medecin_id = :medecin_id AND date_heure = :date_heure';
        $params = [
            ':medecin_id' => $medecinId,
            ':date_heure' => $dateHeure,
        ];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $this->ensureMeetingColumns();
        $stmt = $this->thamer_vaccination_db()->prepare(
            'INSERT INTO rendez_vous (patient_id, medecin_id, date_heure, motif, mode_consultation, email_meet, lien_meet, statut)
             VALUES (:patient_id, :medecin_id, :date_heure, :motif, :mode_consultation, :email_meet, :lien_meet, :statut)'
        );
        $stmt->execute([
            ':patient_id' => $data['patient_id'],
            ':medecin_id' => $data['medecin_id'],
            ':date_heure' => $data['date_heure'],
            ':motif' => $data['motif'],
            ':mode_consultation' => $data['mode_consultation'] ?? 'presentiel',
            ':email_meet' => $data['email_meet'] ?? null,
            ':lien_meet' => $data['lien_meet'] ?? null,
            ':statut' => $data['statut'] ?? 'en_attente',
        ]);
        return (int) $this->thamer_vaccination_db()->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $this->ensureMeetingColumns();
        $stmt = $this->thamer_vaccination_db()->prepare(
            'UPDATE rendez_vous
             SET medecin_id = :medecin_id,
                 date_heure = :date_heure,
                 motif = :motif,
                 mode_consultation = :mode_consultation,
                 email_meet = :email_meet
             WHERE id = :id'
        );
        return $stmt->execute([
            ':medecin_id' => $data['medecin_id'],
            ':date_heure' => $data['date_heure'],
            ':motif' => $data['motif'],
            ':mode_consultation' => $data['mode_consultation'] ?? 'presentiel',
            ':email_meet' => $data['email_meet'] ?? null,
            ':id' => $id,
        ]);
    }

    public function updateMeetingLink(int $id, ?string $lienMeet): bool
    {
        $this->ensureMeetingColumns();
        $stmt = $this->thamer_vaccination_db()->prepare(
            'UPDATE rendez_vous SET lien_meet = :lien_meet WHERE id = :id'
        );
        return $stmt->execute([
            ':lien_meet' => $lienMeet,
            ':id' => $id,
        ]);
    }

    public function reschedule(int $id, string $dateHeure): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare('UPDATE rendez_vous SET date_heure = :date_heure WHERE id = :id');
        return $stmt->execute([':date_heure' => $dateHeure, ':id' => $id]);
    }

    public function updateStatus(int $id, string $statut, ?string $motifRefus = null): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'UPDATE rendez_vous SET statut = :statut, motif_refus = :motif_refus WHERE id = :id'
        );
        return $stmt->execute([
            ':statut' => $statut,
            ':motif_refus' => $motifRefus,
            ':id' => $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare('DELETE FROM rendez_vous WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    private function buildFilters(array $filters, array &$where, array &$params): void
    {
        if (!empty($filters['statut'])) {
            $where[] = 'r.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }
        if (!empty($filters['medecin_id'])) {
            $where[] = 'r.medecin_id = :medecin_id';
            $params[':medecin_id'] = (int) $filters['medecin_id'];
        }
        if (!empty($filters['patient_id'])) {
            $where[] = 'r.patient_id = :patient_id';
            $params[':patient_id'] = (int) $filters['patient_id'];
        }
        if (!empty($filters['date'])) {
            $where[] = 'DATE(r.date_heure) = :filter_date';
            $params[':filter_date'] = $filters['date'];
        }
        if (!empty($filters['periode'])) {
            if ($filters['periode'] === 'avenir') {
                $where[] = 'r.date_heure >= NOW()';
            } elseif ($filters['periode'] === 'passe') {
                $where[] = 'r.date_heure < NOW()';
            } elseif ($filters['periode'] === 'aujourdhui') {
                $where[] = 'DATE(r.date_heure) = CURDATE()';
            } elseif ($filters['periode'] === 'semaine') {
                $where[] = 'r.date_heure >= CURDATE() AND r.date_heure < DATE_ADD(CURDATE(), INTERVAL 7 DAY)';
            }
        }
        if (!empty($filters['search'])) {
            $where[] = '(r.motif LIKE :q1 OR p.nom LIKE :q2 OR p.prenom LIKE :q3 OR d.nom LIKE :q4 OR d.prenom LIKE :q5 OR med.specialite LIKE :q6)';
            $like = '%' . $filters['search'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
            $params[':q6'] = $like;
        }
    }

    public function getFiltered(array $filters = [], int $limit = 10, int $offset = 0, string $order = 'DESC'): array
    {
        $this->ensureMeetingColumns();
        $where = ['1=1'];
        $params = [];
        $this->buildFilters($filters, $where, $params);
        $dir = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

        $sql = 'SELECT r.*,
                       p.nom AS patient_nom, p.prenom AS patient_prenom,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                       med.specialite AS medecin_specialite, med.cabinet AS medecin_cabinet,
                       f.id AS fiche_id
                FROM rendez_vous r
                INNER JOIN users p ON p.id = r.patient_id
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                LEFT JOIN fiche_rendez_vous f ON f.rendez_vous_id = r.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY r.date_heure ' . $dir . '
                LIMIT :lim OFFSET :off';

        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countFiltered(array $filters = []): int
    {
        $where = ['1=1'];
        $params = [];
        $this->buildFilters($filters, $where, $params);

        $sql = 'SELECT COUNT(*)
                FROM rendez_vous r
                INNER JOIN users p ON p.id = r.patient_id
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                WHERE ' . implode(' AND ', $where);

        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    public function getNextForPatient(int $patientId): ?array
    {
        $this->ensureMeetingColumns();
        $sql = "SELECT r.*,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                       med.specialite AS medecin_specialite, med.cabinet AS medecin_cabinet,
                       f.id AS fiche_id
                FROM rendez_vous r
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                LEFT JOIN fiche_rendez_vous f ON f.rendez_vous_id = r.id
                WHERE r.patient_id = :pid
                  AND r.date_heure >= NOW()
                  AND r.statut IN ('confirme', 'en_attente')
                ORDER BY r.date_heure ASC
                LIMIT 1";
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':pid' => $patientId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countByStatus(?int $medecinId = null, ?int $patientId = null): array
    {
        $where = ['1=1'];
        $params = [];
        if ($medecinId !== null) {
            $where[] = 'medecin_id = :medecin_id';
            $params[':medecin_id'] = $medecinId;
        }
        if ($patientId !== null) {
            $where[] = 'patient_id = :patient_id';
            $params[':patient_id'] = $patientId;
        }

        $sql = 'SELECT statut, COUNT(*) AS total FROM rendez_vous WHERE ' . implode(' AND ', $where) . ' GROUP BY statut';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute($params);

        $counts = [
            'en_attente' => 0,
            'confirme' => 0,
            'termine' => 0,
            'annule' => 0,
            'refuse' => 0,
        ];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['statut']] = (int) $row['total'];
        }
        return $counts;
    }

    public function countUpcomingForPatient(int $patientId): int
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE patient_id = :pid AND date_heure >= NOW() AND statut IN ('en_attente', 'confirme')"
        );
        $stmt->execute([':pid' => $patientId]);
        return (int) $stmt->fetchColumn();
    }

    public function countTodayForDoctor(int $medecinId): int
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE medecin_id = :mid AND DATE(date_heure) = CURDATE() AND statut NOT IN ('annule', 'refuse')"
        );
        $stmt->execute([':mid' => $medecinId]);
        return (int) $stmt->fetchColumn();
    }

    public function getDoctorCompletedOrConfirmedForForm(int $medecinId): array
    {
        $sql = "SELECT r.id, r.patient_id, r.date_heure, r.motif, r.statut,
                       p.nom AS patient_nom, p.prenom AS patient_prenom
                FROM rendez_vous r
                INNER JOIN users p ON p.id = r.patient_id
                WHERE r.medecin_id = :mid AND r.statut IN ('confirme', 'termine')
                ORDER BY r.date_heure DESC
                LIMIT 50";
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':mid' => $medecinId]);
        return $stmt->fetchAll();
    }

    public function statsByMonth(): array
    {
        $sql = "SELECT DATE_FORMAT(date_heure, '%Y-%m') AS mois,
                       COUNT(*) AS total,
                       SUM(statut = 'termine') AS termines,
                       SUM(statut = 'confirme') AS confirmes,
                       SUM(statut = 'en_attente') AS en_attente,
                       SUM(statut IN ('annule', 'refuse')) AS annules_refuses
                FROM rendez_vous
                GROUP BY DATE_FORMAT(date_heure, '%Y-%m')
                ORDER BY mois DESC
                LIMIT 12";
        return $this->thamer_vaccination_db()->query($sql)->fetchAll();
    }

    public function statsByDoctor(): array
    {
        $sql = "SELECT u.id, u.nom, u.prenom, m.specialite,
                       COUNT(r.id) AS total_rdv,
                       SUM(r.statut = 'termine') AS termines,
                       SUM(r.statut = 'confirme') AS confirmes,
                       SUM(r.statut = 'en_attente') AS en_attente,
                       SUM(r.statut IN ('annule', 'refuse')) AS annules_refuses,
                       (SELECT COUNT(*) FROM ordonnances o WHERE o.medecin_id = u.id) AS total_ordonnances
                FROM users u
                INNER JOIN medecins m ON m.user_id = u.id
                LEFT JOIN rendez_vous r ON r.medecin_id = u.id
                WHERE u.role = 'medecin'
                GROUP BY u.id, u.nom, u.prenom, m.specialite
                ORDER BY total_rdv DESC, u.nom ASC";
        return $this->thamer_vaccination_db()->query($sql)->fetchAll();
    }
}
