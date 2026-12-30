<?php





class MezenOrdonnanceRepository extends MezenRepository
{
    public function findById(int $id): ?array
    {
        $sql = 'SELECT o.*,
                       p.nom AS patient_nom, p.prenom AS patient_prenom, p.email AS patient_email, p.telephone AS patient_telephone,
                       pat.date_naissance AS patient_naissance, pat.groupe_sanguin AS patient_groupe, pat.allergies AS patient_allergies,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom, d.email AS medecin_email, d.telephone AS medecin_telephone,
                       med.specialite AS medecin_specialite, med.numero_ordre AS medecin_ordre, med.cabinet AS medecin_cabinet,
                       r.date_heure AS rdv_date_heure, r.motif AS rdv_motif
                FROM ordonnances o
                INNER JOIN users p ON p.id = o.patient_id
                LEFT JOIN patients pat ON pat.user_id = p.id
                INNER JOIN users d ON d.id = o.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                LEFT JOIN rendez_vous r ON r.id = o.rendez_vous_id
                WHERE o.id = :id
                LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data, array $lines): int
    {
        $pdo = $this->thamer_vaccination_db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO ordonnances (medecin_id, patient_id, rendez_vous_id, date_emission, diagnostic, remarques)
                 VALUES (:medecin_id, :patient_id, :rendez_vous_id, :date_emission, :diagnostic, :remarques)'
            );
            $stmt->execute([
                ':medecin_id' => $data['medecin_id'],
                ':patient_id' => $data['patient_id'],
                ':rendez_vous_id' => $data['rendez_vous_id'] ?: null,
                ':date_emission' => $data['date_emission'],
                ':diagnostic' => $data['diagnostic'],
                ':remarques' => $data['remarques'] ?: null,
            ]);
            $ordonnanceId = (int) $pdo->lastInsertId();

            $stmtLine = $pdo->prepare(
                'INSERT INTO lignes_ordonnance (ordonnance_id, medicament, dosage, forme, frequence, duree, quantite, instructions)
                 VALUES (:ordonnance_id, :medicament, :dosage, :forme, :frequence, :duree, :quantite, :instructions)'
            );
            foreach ($lines as $line) {
                $stmtLine->execute([
                    ':ordonnance_id' => $ordonnanceId,
                    ':medicament' => $line['medicament'],
                    ':dosage' => $line['dosage'],
                    ':forme' => $line['forme'],
                    ':frequence' => $line['frequence'],
                    ':duree' => $line['duree'],
                    ':quantite' => $line['quantite'],
                    ':instructions' => $line['instructions'] ?: null,
                ]);
            }

            $pdo->commit();
            return $ordonnanceId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data, array $lines): bool
    {
        $pdo = $this->thamer_vaccination_db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE ordonnances
                 SET patient_id = :patient_id,
                     rendez_vous_id = :rendez_vous_id,
                     date_emission = :date_emission,
                     diagnostic = :diagnostic,
                     remarques = :remarques
                 WHERE id = :id'
            );
            $stmt->execute([
                ':patient_id' => $data['patient_id'],
                ':rendez_vous_id' => $data['rendez_vous_id'] ?: null,
                ':date_emission' => $data['date_emission'],
                ':diagnostic' => $data['diagnostic'],
                ':remarques' => $data['remarques'] ?: null,
                ':id' => $id,
            ]);

            $stmtDel = $pdo->prepare('DELETE FROM lignes_ordonnance WHERE ordonnance_id = :id');
            $stmtDel->execute([':id' => $id]);

            $stmtLine = $pdo->prepare(
                'INSERT INTO lignes_ordonnance (ordonnance_id, medicament, dosage, forme, frequence, duree, quantite, instructions)
                 VALUES (:ordonnance_id, :medicament, :dosage, :forme, :frequence, :duree, :quantite, :instructions)'
            );
            foreach ($lines as $line) {
                $stmtLine->execute([
                    ':ordonnance_id' => $id,
                    ':medicament' => $line['medicament'],
                    ':dosage' => $line['dosage'],
                    ':forme' => $line['forme'],
                    ':frequence' => $line['frequence'],
                    ':duree' => $line['duree'],
                    ':quantite' => $line['quantite'],
                    ':instructions' => $line['instructions'] ?: null,
                ]);
            }

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare('DELETE FROM ordonnances WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    private function buildFilters(array $filters, array &$where, array &$params): void
    {
        if (!empty($filters['patient_id'])) {
            $where[] = 'o.patient_id = :patient_id';
            $params[':patient_id'] = (int) $filters['patient_id'];
        }
        if (!empty($filters['medecin_id'])) {
            $where[] = 'o.medecin_id = :medecin_id';
            $params[':medecin_id'] = (int) $filters['medecin_id'];
        }
        if (!empty($filters['date'])) {
            $where[] = 'o.date_emission = :date_emission';
            $params[':date_emission'] = $filters['date'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(o.diagnostic LIKE :q1 OR p.nom LIKE :q2 OR p.prenom LIKE :q3 OR d.nom LIKE :q4 OR d.prenom LIKE :q5)';
            $like = '%' . $filters['search'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }
    }

    public function getFiltered(array $filters = [], int $limit = 10, int $offset = 0): array
    {
        $where = ['1=1'];
        $params = [];
        $this->buildFilters($filters, $where, $params);

        $sql = 'SELECT o.*,
                       p.nom AS patient_nom, p.prenom AS patient_prenom,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                       med.specialite AS medecin_specialite,
                       (SELECT COUNT(*) FROM lignes_ordonnance l WHERE l.ordonnance_id = o.id) AS nb_lignes
                FROM ordonnances o
                INNER JOIN users p ON p.id = o.patient_id
                INNER JOIN users d ON d.id = o.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY o.date_emission DESC, o.id DESC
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
                FROM ordonnances o
                INNER JOIN users p ON p.id = o.patient_id
                INNER JOIN users d ON d.id = o.medecin_id
                WHERE ' . implode(' AND ', $where);

        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
}
