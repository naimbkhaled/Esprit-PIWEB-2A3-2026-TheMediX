<?php





class MezenLigneOrdonnanceRepository extends MezenRepository
{
    public function getByOrdonnance(int $ordonnanceId): array
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'SELECT * FROM lignes_ordonnance WHERE ordonnance_id = :ordonnance_id ORDER BY id ASC'
        );
        $stmt->execute([':ordonnance_id' => $ordonnanceId]);
        return $stmt->fetchAll();
    }

    public function addLine(int $ordonnanceId, array $line): int
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'INSERT INTO lignes_ordonnance (ordonnance_id, medicament, dosage, forme, frequence, duree, quantite, instructions)
             VALUES (:ordonnance_id, :medicament, :dosage, :forme, :frequence, :duree, :quantite, :instructions)'
        );
        $stmt->execute([
            ':ordonnance_id' => $ordonnanceId,
            ':medicament' => $line['medicament'],
            ':dosage' => $line['dosage'],
            ':forme' => $line['forme'],
            ':frequence' => $line['frequence'],
            ':duree' => $line['duree'],
            ':quantite' => $line['quantite'],
            ':instructions' => $line['instructions'] ?: null,
        ]);
        return (int) $this->thamer_vaccination_db()->lastInsertId();
    }

    public function updateLine(int $id, int $ordonnanceId, array $line): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'UPDATE lignes_ordonnance
             SET medicament = :medicament,
                 dosage = :dosage,
                 forme = :forme,
                 frequence = :frequence,
                 duree = :duree,
                 quantite = :quantite,
                 instructions = :instructions
             WHERE id = :id AND ordonnance_id = :ordonnance_id'
        );
        return $stmt->execute([
            ':medicament' => $line['medicament'],
            ':dosage' => $line['dosage'],
            ':forme' => $line['forme'],
            ':frequence' => $line['frequence'],
            ':duree' => $line['duree'],
            ':quantite' => $line['quantite'],
            ':instructions' => $line['instructions'] ?: null,
            ':id' => $id,
            ':ordonnance_id' => $ordonnanceId,
        ]);
    }

    public function deleteLine(int $id, int $ordonnanceId): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'DELETE FROM lignes_ordonnance WHERE id = :id AND ordonnance_id = :ordonnance_id'
        );
        return $stmt->execute([':id' => $id, ':ordonnance_id' => $ordonnanceId]);
    }

    public function topPrescribedMedications(int $limit = 10): array
    {
        $stmt = $this->thamer_vaccination_db()->prepare(
            'SELECT medicament,
                    COUNT(*) AS nb_prescriptions,
                    GROUP_CONCAT(DISTINCT forme SEPARATOR ", ") AS formes
             FROM lignes_ordonnance
             GROUP BY medicament
             ORDER BY nb_prescriptions DESC, medicament ASC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
