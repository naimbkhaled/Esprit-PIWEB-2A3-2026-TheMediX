<?php





class MezenFicheRendezVousRepository extends MezenRepository
{
    public function findById(int $id): ?array
    {
        $sql = 'SELECT f.*,
                       r.patient_id, r.medecin_id, r.date_heure, r.motif, r.statut,
                       p.nom AS patient_nom, p.prenom AS patient_prenom, p.email AS patient_email, p.telephone AS patient_telephone,
                       pat.date_naissance AS patient_naissance, pat.groupe_sanguin AS patient_groupe,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                       med.specialite AS medecin_specialite, med.cabinet AS medecin_cabinet
                FROM fiche_rendez_vous f
                INNER JOIN rendez_vous r ON r.id = f.rendez_vous_id
                INNER JOIN users p ON p.id = r.patient_id
                LEFT JOIN patients pat ON pat.user_id = p.id
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                WHERE f.id = :id
                LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByRendezVous(int $rendezVousId): ?array
    {
        $sql = 'SELECT f.*,
                       r.patient_id, r.medecin_id, r.date_heure, r.motif, r.statut,
                       p.nom AS patient_nom, p.prenom AS patient_prenom, p.email AS patient_email, p.telephone AS patient_telephone,
                       pat.date_naissance AS patient_naissance, pat.groupe_sanguin AS patient_groupe,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                       med.specialite AS medecin_specialite, med.cabinet AS medecin_cabinet
                FROM fiche_rendez_vous f
                INNER JOIN rendez_vous r ON r.id = f.rendez_vous_id
                INNER JOIN users p ON p.id = r.patient_id
                LEFT JOIN patients pat ON pat.user_id = p.id
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                WHERE f.rendez_vous_id = :rdv_id
                LIMIT 1';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':rdv_id' => $rendezVousId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getForPatient(int $patientId): array
    {
        $sql = 'SELECT r.id AS rendez_vous_id, r.date_heure, r.motif, r.statut,
                       d.nom AS medecin_nom, d.prenom AS medecin_prenom, med.specialite AS medecin_specialite,
                       f.id AS fiche_id, f.symptomes, f.updated_at
                FROM rendez_vous r
                INNER JOIN users d ON d.id = r.medecin_id
                LEFT JOIN medecins med ON med.user_id = d.id
                LEFT JOIN fiche_rendez_vous f ON f.rendez_vous_id = r.id
                WHERE r.patient_id = :pid
                ORDER BY r.date_heure DESC';
        $stmt = $this->thamer_vaccination_db()->prepare($sql);
        $stmt->execute([':pid' => $patientId]);
        return $stmt->fetchAll();
    }

    public function saveForRendezVous(int $rendezVousId, array $data): int
    {
        $existing = $this->findByRendezVous($rendezVousId);
        if ($existing) {
            $stmt = $this->thamer_vaccination_db()->prepare(
                'UPDATE fiche_rendez_vous
                 SET symptomes = :symptomes,
                     antecedents = :antecedents,
                     medicaments_en_cours = :medicaments_en_cours,
                     allergies = :allergies,
                     questions_au_medecin = :questions_au_medecin,
                     remarques = :remarques
                 WHERE rendez_vous_id = :rdv_id'
            );
            $stmt->execute([
                ':symptomes' => $data['symptomes'],
                ':antecedents' => $data['antecedents'] ?: null,
                ':medicaments_en_cours' => $data['medicaments_en_cours'] ?: null,
                ':allergies' => $data['allergies'] ?: null,
                ':questions_au_medecin' => $data['questions_au_medecin'] ?: null,
                ':remarques' => $data['remarques'] ?: null,
                ':rdv_id' => $rendezVousId,
            ]);
            return (int) $existing['id'];
        }

        $stmt = $this->thamer_vaccination_db()->prepare(
            'INSERT INTO fiche_rendez_vous
             (rendez_vous_id, symptomes, antecedents, medicaments_en_cours, allergies, questions_au_medecin, remarques)
             VALUES (:rdv_id, :symptomes, :antecedents, :medicaments_en_cours, :allergies, :questions_au_medecin, :remarques)'
        );
        $stmt->execute([
            ':rdv_id' => $rendezVousId,
            ':symptomes' => $data['symptomes'],
            ':antecedents' => $data['antecedents'] ?: null,
            ':medicaments_en_cours' => $data['medicaments_en_cours'] ?: null,
            ':allergies' => $data['allergies'] ?: null,
            ':questions_au_medecin' => $data['questions_au_medecin'] ?: null,
            ':remarques' => $data['remarques'] ?: null,
        ]);
        return (int) $this->thamer_vaccination_db()->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->thamer_vaccination_db()->prepare('DELETE FROM fiche_rendez_vous WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
