<?php
class AbdoCategoryRepository extends AbdoRepository {
  public function all(): array {
    return $this->db->query('SELECT id, nom FROM categories ORDER BY nom')->fetchAll();
  }
  public function allWithCount(): array {
    return $this->db->query('SELECT c.id, c.nom, COUNT(a.id) AS nb FROM categories c LEFT JOIN articles a ON a.category_id = c.id GROUP BY c.id, c.nom ORDER BY c.nom')->fetchAll();
  }
  public function find(int $id): ?array {
    $s = $this->db->prepare('SELECT id, nom FROM categories WHERE id = ?'); $s->execute([$id]);
    return $s->fetch() ?: null;
  }
  public function existsByName(string $nom, int $exceptId = 0): bool {
    $s = $this->db->prepare('SELECT COUNT(*) FROM categories WHERE nom = ? AND id <> ?'); $s->execute([$nom, $exceptId]);
    return (int)$s->fetchColumn() > 0;
  }
  public function create(string $nom): int {
    $this->db->prepare('INSERT INTO categories (nom) VALUES (?)')->execute([$nom]);
    return (int)$this->db->lastInsertId();
  }
  public function rename(int $id, string $nom): void {
    $this->db->prepare('UPDATE categories SET nom = ? WHERE id = ?')->execute([$nom, $id]);
  }
  public function countArticles(int $id): int {
    $s = $this->db->prepare('SELECT COUNT(*) FROM articles WHERE category_id = ?'); $s->execute([$id]);
    return (int)$s->fetchColumn();
  }
  public function delete(int $id): void {
    $this->db->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
  }
}
