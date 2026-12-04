<?php
class Article extends Model {
  private const SELECT = 'SELECT a.*, c.nom AS categorie, d.nom_complet AS auteur_docteur FROM articles a JOIN categories c ON c.id = a.category_id LEFT JOIN doctors d ON d.id = a.doctor_id';

  /* $f : category_id, q ; $sort : recents | populaires | id */
  public function search(array $f = [], bool $onlyPublished = false, string $sort = 'recents'): array {
    $w = []; $p = [];
    if ($onlyPublished)            $w[] = "a.statut = 'pub'";
    if (!empty($f['category_id'])) { $w[] = 'a.category_id = ?'; $p[] = (int)$f['category_id']; }
    if (!empty($f['q'])) {
      $w[] = '(a.titre LIKE ? OR a.source LIKE ? OR a.chapeau LIKE ?)';
      $like = '%' . addcslashes($f['q'], '%_\\') . '%';
      array_push($p, $like, $like, $like);
    }
    $order = match ($sort) {
      'populaires' => 'a.votes DESC, a.date_publication DESC',
      'id'         => 'a.id DESC',
      default      => 'a.date_publication DESC, a.id DESC',
    };
    $s = $this->db->prepare(self::SELECT . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY $order");
    $s->execute($p);
    return $s->fetchAll();
  }

  public function find(int $id): ?array {
    $s = $this->db->prepare(self::SELECT . ' WHERE a.id = ?'); $s->execute([$id]);
    return $s->fetch() ?: null;
  }

  public function findOwn(int $id, int $doctorId): ?array {
    $s = $this->db->prepare(self::SELECT . ' WHERE a.id = ? AND a.doctor_id = ?');
    $s->execute([$id, $doctorId]);
    return $s->fetch() ?: null;
  }

  public function searchOwn(int $doctorId): array {
    $s = $this->db->prepare(self::SELECT . ' WHERE a.doctor_id = ? ORDER BY a.created_at DESC, a.id DESC');
    $s->execute([$doctorId]);
    return $s->fetchAll();
  }

  public function pending(): array {
    return $this->db->query(self::SELECT . " WHERE a.statut = 'pending' ORDER BY a.created_at ASC")->fetchAll();
  }

  public function setReviewStatus(int $id, string $status): void {
    if (!in_array($status, ['pub', 'draft'], true)) {
      throw new InvalidArgumentException('Invalid review status.');
    }
    $reviewedAt = $status === 'pub' ? date('Y-m-d H:i:s') : null;
    $this->db->prepare('UPDATE articles SET statut = ?, reviewed_at = ? WHERE id = ? AND statut = ?')
      ->execute([$status, $reviewedAt, $id, 'pending']);
  }

  public function related(array $a, int $n = 3): array {
    $s = $this->db->prepare(self::SELECT . " WHERE a.statut = 'pub' AND a.id <> ? ORDER BY (a.category_id = ?) DESC, a.date_publication DESC LIMIT " . (int)$n);
    $s->execute([$a['id'], $a['category_id']]);
    return $s->fetchAll();
  }

  public function create(array $d): int {
    $this->db->prepare('INSERT INTO articles (titre, category_id, doctor_id, date_publication, source, image, chapeau, contenu, statut) VALUES (?,?,?,?,?,?,?,?,?)')
      ->execute([$d['titre'], $d['category_id'], $d['doctor_id'] ?? null, $d['date_publication'], $d['source'], $d['image'], $d['chapeau'], $d['contenu'], $d['statut']]);
    return (int)$this->db->lastInsertId();
  }

  public function update(int $id, array $d): void {
    $this->db->prepare('UPDATE articles SET titre=?, category_id=?, date_publication=?, source=?, image=?, chapeau=?, contenu=?, statut=? WHERE id=?')
      ->execute([$d['titre'], $d['category_id'], $d['date_publication'], $d['source'], $d['image'], $d['chapeau'], $d['contenu'], $d['statut'], $id]);
  }

  public function updateOwn(int $id, int $doctorId, array $d): void {
    $this->db->prepare('UPDATE articles SET titre=?, category_id=?, date_publication=?, source=?, image=?, chapeau=?, contenu=?, statut=?, reviewed_at=NULL WHERE id=? AND doctor_id=?')
      ->execute([$d['titre'], $d['category_id'], $d['date_publication'], $d['source'], $d['image'], $d['chapeau'], $d['contenu'], $d['statut'], $id, $doctorId]);
  }

  public function delete(int $id): void {
    $this->db->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);
  }

  /* Transforme le champ "contenu" en sections.
     Syntaxe : « Titre | texte » ; « - élément » ajoute une puce ; « > texte » ajoute un encadré « À retenir » */
  public static function sections(string $contenu): array {
    $out = [];
    foreach (preg_split('/\R/u', $contenu) as $line) {
      $line = trim($line);
      if ($line === '') continue;
      if (str_starts_with($line, '- ') && $out) { $out[array_key_last($out)]['liste'][] = trim(substr($line, 2)); continue; }
      if (str_starts_with($line, '> ') && $out) { $out[array_key_last($out)]['astuce'] = trim(substr($line, 2)); continue; }
      $p = explode('|', $line, 2);
      if (count($p) === 2) $out[] = ['titre' => trim($p[0]), 'texte' => trim($p[1]), 'liste' => [], 'astuce' => ''];
    }
    return $out;
  }
}
