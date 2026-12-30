<?php
class AbdoDoctorPortalRepository extends AbdoRepository {
  private const MG = "CASE WHEN m.unite = 'mmol/L' THEN m.valeur * 18 ELSE m.valeur END";

  public function doctor(int $id): ?array {
    $s = $this->db->prepare('SELECT id, nom_complet, email FROM doctors WHERE id = ?');
    $s->execute([$id]);
    return $s->fetch() ?: null;
  }

  public function doctors(): array {
    return $this->db->query('SELECT id, nom_complet, email FROM doctors ORDER BY nom_complet')->fetchAll();
  }

  public function doctorEmailExists(string $email): bool {
    $s = $this->db->prepare('SELECT COUNT(*) FROM doctors WHERE email = ?');
    $s->execute([$email]);
    return (int)$s->fetchColumn() > 0;
  }

  public function createDoctor(string $name, string $email): int {
    $s = $this->db->prepare('INSERT INTO doctors (nom_complet, email) VALUES (?, ?)');
    $s->execute([$name, $email]);
    return (int)$this->db->lastInsertId();
  }

  public function patientsForDoctor(int $doctorId): array {
    $sql = 'SELECT p.id, p.nom_complet, p.date_naissance,
        COALESCE(t.min_mg, 70) AS min_mg, COALESCE(t.max_mg, 180) AS max_mg,
        (SELECT ' . self::MG . ' FROM mesures m WHERE m.patient_id = p.id ORDER BY m.horodatage DESC, m.id DESC LIMIT 1) AS latest_mg,
        (SELECT m.horodatage FROM mesures m WHERE m.patient_id = p.id ORDER BY m.horodatage DESC, m.id DESC LIMIT 1) AS latest_time
      FROM abdo_article_patients p
      LEFT JOIN patient_targets t ON t.patient_id = p.id
      WHERE p.doctor_id = ?
      ORDER BY p.nom_complet';
    $s = $this->db->prepare($sql);
    $s->execute([$doctorId]);
    return $s->fetchAll();
  }

  public function patient(int $patientId, int $doctorId): ?array {
    $s = $this->db->prepare('SELECT p.id, p.nom_complet, p.date_naissance,
        COALESCE(t.min_mg, 70) AS min_mg, COALESCE(t.max_mg, 180) AS max_mg
      FROM abdo_article_patients p LEFT JOIN patient_targets t ON t.patient_id = p.id
      WHERE p.id = ? AND p.doctor_id = ?');
    $s->execute([$patientId, $doctorId]);
    return $s->fetch() ?: null;
  }

  public function createPatient(int $doctorId, string $name, ?string $birthDate): int {
    $s = $this->db->prepare('INSERT INTO abdo_article_patients (doctor_id, nom_complet, date_naissance) VALUES (?, ?, ?)');
    $s->execute([$doctorId, $name, $birthDate]);
    return (int)$this->db->lastInsertId();
  }

  public function reassignPatient(int $patientId, int $doctorId): bool {
    $s = $this->db->prepare('UPDATE abdo_article_patients SET doctor_id = ? WHERE id = ?');
    $s->execute([$doctorId, $patientId]);
    $check = $this->db->prepare('SELECT COUNT(*) FROM abdo_article_patients WHERE id = ? AND doctor_id = ?');
    $check->execute([$patientId, $doctorId]);
    return (int)$check->fetchColumn() === 1;
  }

  public function patientsForAdmin(): array {
    return $this->db->query('SELECT p.id, p.doctor_id, p.nom_complet, p.date_naissance, d.nom_complet AS medecin
      FROM abdo_article_patients p JOIN doctors d ON d.id = p.doctor_id ORDER BY p.nom_complet')->fetchAll();
  }

  public function alerts(int $doctorId): array {
    $sql = 'SELECT p.id AS patient_id, p.nom_complet, m.id AS measure_id, m.valeur, m.unite, m.horodatage,
        ' . self::MG . ' AS mg, COALESCE(t.min_mg, 70) AS min_mg, COALESCE(t.max_mg, 180) AS max_mg
      FROM abdo_article_patients p
      JOIN mesures m ON m.patient_id = p.id
      LEFT JOIN patient_targets t ON t.patient_id = p.id
      WHERE p.doctor_id = ?
        AND m.horodatage >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        AND (' . self::MG . ' < COALESCE(t.min_mg, 70) OR ' . self::MG . ' > COALESCE(t.max_mg, 180))
        AND NOT EXISTS (
          SELECT 1 FROM mesures newer
          WHERE newer.patient_id = m.patient_id
            AND newer.horodatage >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            AND newer.horodatage > m.horodatage
            AND (
              (CASE WHEN newer.unite = \'mmol/L\' THEN newer.valeur * 18 ELSE newer.valeur END) < COALESCE(t.min_mg, 70)
              OR (CASE WHEN newer.unite = \'mmol/L\' THEN newer.valeur * 18 ELSE newer.valeur END) > COALESCE(t.max_mg, 180)
            )
        )
      ORDER BY m.horodatage DESC';
    $s = $this->db->prepare($sql);
    $s->execute([$doctorId]);
    return $s->fetchAll();
  }

  public function notes(int $patientId, int $doctorId): array {
    $s = $this->db->prepare('SELECT n.id, n.measure_id, n.period_start, n.period_end, n.note, n.visibility, n.created_at
      FROM clinical_notes n JOIN abdo_article_patients p ON p.id = n.patient_id
      WHERE n.patient_id = ? AND p.doctor_id = ? AND n.doctor_id = ?
      ORDER BY n.created_at DESC');
    $s->execute([$patientId, $doctorId, $doctorId]);
    return $s->fetchAll();
  }

  public function createNote(int $patientId, int $doctorId, ?int $measureId, ?string $from, ?string $to, string $note, string $visibility): bool {
    if ($measureId !== null) {
      $sql = 'INSERT INTO clinical_notes (patient_id, doctor_id, measure_id, note, visibility)
        SELECT p.id, p.doctor_id, m.id, ?, ? FROM abdo_article_patients p
        JOIN mesures m ON m.patient_id = p.id
        WHERE p.id = ? AND p.doctor_id = ? AND m.id = ?';
      $s = $this->db->prepare($sql);
      $s->execute([$note, $visibility, $patientId, $doctorId, $measureId]);
      return $s->rowCount() === 1;
    }
    $sql = 'INSERT INTO clinical_notes (patient_id, doctor_id, period_start, period_end, note, visibility)
      SELECT id, doctor_id, ?, ?, ?, ? FROM abdo_article_patients WHERE id = ? AND doctor_id = ?';
    $s = $this->db->prepare($sql);
    $s->execute([$from, $to, $note, $visibility, $patientId, $doctorId]);
    return $s->rowCount() === 1;
  }

  public function setTarget(int $patientId, int $doctorId, float $min, float $max): bool {
    $sql = 'INSERT INTO patient_targets (patient_id, min_mg, max_mg)
      SELECT id, ?, ? FROM abdo_article_patients WHERE id = ? AND doctor_id = ?
      ON DUPLICATE KEY UPDATE min_mg = VALUES(min_mg), max_mg = VALUES(max_mg)';
    $s = $this->db->prepare($sql);
    $s->execute([$min, $max, $patientId, $doctorId]);
    $check = $this->db->prepare('SELECT COUNT(*) FROM abdo_article_patients WHERE id = ? AND doctor_id = ?');
    $check->execute([$patientId, $doctorId]);
    return (int)$check->fetchColumn() === 1;
  }

  public function publishedArticles(): array {
    return $this->db->query("SELECT id, titre FROM articles WHERE statut = 'pub' ORDER BY titre")->fetchAll();
  }

  public function recommend(int $doctorId, int $patientId, int $articleId, string $note): bool {
    $sql = "INSERT INTO article_recommendations (doctor_id, patient_id, article_id, note)
      SELECT p.doctor_id, p.id, a.id, ? FROM abdo_article_patients p
      JOIN articles a ON a.id = ? AND a.statut = 'pub'
      WHERE p.id = ? AND p.doctor_id = ?";
    $s = $this->db->prepare($sql);
    $s->execute([$note, $articleId, $patientId, $doctorId]);
    return $s->rowCount() === 1;
  }

  public function recommendations(int $patientId, int $doctorId): array {
    $s = $this->db->prepare('SELECT r.note, r.created_at, a.id AS article_id, a.titre
      FROM article_recommendations r
      JOIN articles a ON a.id = r.article_id
      JOIN abdo_article_patients p ON p.id = r.patient_id
      WHERE r.patient_id = ? AND r.doctor_id = ? AND p.doctor_id = ?
      ORDER BY r.created_at DESC');
    $s->execute([$patientId, $doctorId, $doctorId]);
    return $s->fetchAll();
  }
}
