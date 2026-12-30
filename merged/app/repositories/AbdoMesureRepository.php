<?php
class AbdoMesureRepository extends AbdoRepository {
  const UNITES  = ['mg/dL', 'mmol/L'];
  const SOURCES = ['relais mobile', 'API fabricant', 'saisie manuelle'];
  private const MG = "CASE WHEN unite = 'mmol/L' THEN valeur * 18 ELSE valeur END";   // conversion pour les statistiques

  public function all(): array {
    return $this->db->query('SELECT id, valeur, unite, horodatage, source, ' . self::MG . ' AS mg FROM mesures WHERE patient_id IS NULL ORDER BY horodatage DESC')->fetchAll();
  }
  public function latest(): ?array {
    return $this->db->query('SELECT id, valeur, unite, horodatage, source, ' . self::MG . ' AS mg FROM mesures WHERE patient_id IS NULL ORDER BY horodatage DESC LIMIT 1')->fetch() ?: null;
  }
  public function between(string $from, string $to): array {
    $s = $this->db->prepare('SELECT id, valeur, unite, horodatage, source, ' . self::MG . ' AS mg FROM mesures WHERE patient_id IS NULL AND horodatage BETWEEN ? AND ? ORDER BY horodatage');
    $s->execute([$from, $to]);
    return $s->fetchAll();
  }
  public function forPatient(int $patientId, ?string $from = null, ?string $to = null): array {
    $sql = 'SELECT id, valeur, unite, horodatage, source, ' . self::MG . ' AS mg FROM mesures WHERE patient_id = ?';
    $params = [$patientId];
    if ($from !== null && $to !== null) {
      $sql .= ' AND horodatage BETWEEN ? AND ?';
      array_push($params, $from, $to);
    }
    $s = $this->db->prepare($sql . ' ORDER BY horodatage');
    $s->execute($params);
    return $s->fetchAll();
  }
  public function latestForPatient(int $patientId): ?array {
    $s = $this->db->prepare('SELECT id, valeur, unite, horodatage, source, ' . self::MG . ' AS mg FROM mesures WHERE patient_id = ? ORDER BY horodatage DESC LIMIT 1');
    $s->execute([$patientId]);
    return $s->fetch() ?: null;
  }
  public function recentForPatient(int $patientId, int $limit = 100): array {
    $limit = max(1, min(500, $limit));
    $s = $this->db->prepare('SELECT id, valeur, unite, horodatage, source, ' . self::MG . ' AS mg FROM mesures WHERE patient_id = ? ORDER BY horodatage DESC LIMIT ' . $limit);
    $s->execute([$patientId]);
    return $s->fetchAll();
  }
  public function create(array $d): void {
    $this->db->prepare('INSERT INTO mesures (valeur, unite, horodatage, source) VALUES (?,?,?,?)')
      ->execute([(float)$d['valeur'], $d['unite'], str_replace('T', ' ', $d['horodatage']) . ':00', $d['source']]);
  }
  public function delete(int $id): void {
    $this->db->prepare('DELETE FROM mesures WHERE id = ?')->execute([$id]);
  }
}
