<?php
class ThamerCarnetController {
    const GROUPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public function validate(ThamerCarnetModel $c) {
        $e = [];
        if (!in_array($c->getGroupe(), self::GROUPES)) $e['groupe'] = 'Choisissez un groupe sanguin.';
        if (!preg_match('/^.{0,150}$/us', $c->getAllergies())) $e['allergies'] = 'Allergies : 150 caractères maximum.';
        return $e;
    }
    public function hasCarnet($patientId) {
        $s = thamer_vaccination_db()->prepare('SELECT COUNT(*) FROM carnet WHERE patient_id = ?'); $s->execute([$patientId]);
        return (bool) $s->fetchColumn();
    }
    public function add(ThamerCarnetModel $c) {
        thamer_vaccination_db()->prepare('INSERT INTO carnet (patient_id, groupe, allergies) VALUES (?,?,?)')
            ->execute([$c->getPatientId(), $c->getGroupe(), $c->getAllergies() ?: null]);
    }
    public function find($id) {
        $s = thamer_vaccination_db()->prepare('SELECT * FROM carnet WHERE id = ?'); $s->execute([$id]); $x = $s->fetch();
        return $x ? new ThamerCarnetModel($x['id'], $x['patient_id'], $x['groupe'], $x['allergies'] ?? '') : null;
    }
    public function update(ThamerCarnetModel $c) {
        if (!$this->find($c->getId())) return false;
        thamer_vaccination_db()->prepare('UPDATE carnet SET groupe = ?, allergies = ? WHERE id = ?')->execute([$c->getGroupe(), $c->getAllergies() ?: null, $c->getId()]);
        return true;
    }
    public function delete($id) {
        $f = thamer_vaccination_db()->prepare('SELECT preuve FROM vaccination WHERE carnet_id = ? AND preuve IS NOT NULL');
        $f->execute([$id]); $files = $f->fetchAll(PDO::FETCH_COLUMN);
        $s = thamer_vaccination_db()->prepare('DELETE FROM carnet WHERE id = ?'); $s->execute([$id]);
        if (!$s->rowCount()) return false;
        foreach ($files as $fn) {
            $path = PUBLIC_PATH . '/uploads/thamer_vaccination/' . basename($fn);
            if ($fn && is_file($path)) @unlink($path);
        }
        return true;
    }

    /** JOIN carnet + patient + vaccination, with counters (done / late) for each carnet */
    public function listing($q = '', $id = 0, $limit = 0, $patientId = 0) {
        $like = '%' . thamer_vaccination_escLike($q) . '%';
        $w = ["(CONCAT(p.prenom,' ',p.nom) LIKE ? OR CONCAT(p.nom,' ',p.prenom) LIKE ? OR EXISTS (SELECT 1 FROM vaccination vx WHERE vx.carnet_id = c.id AND vx.vaccin LIKE ?))"];
        $p = [$like, $like, $like];
        if ($id) { $w[] = 'c.id = ?'; $p[] = $id; }
        if ($patientId) { $w[] = 'c.patient_id = ?'; $p[] = $patientId; }
        $s = thamer_vaccination_db()->prepare('SELECT c.id, c.patient_id, c.groupe, c.allergies, p.nom, p.prenom, p.naissance, p.telephone,
                COUNT(v.id) total, COALESCE(SUM(v.fait = 1), 0) done, COALESCE(SUM(v.fait = 0 AND v.date_vaccin < CURDATE()), 0) late
            FROM carnet c JOIN patient p ON p.id = c.patient_id LEFT JOIN vaccination v ON v.carnet_id = c.id
            WHERE ' . implode(' AND ', $w) . ' GROUP BY c.id, p.id ORDER BY c.id DESC' . ($limit ? ' LIMIT ' . (int) $limit : ''));
        $s->execute($p);
        return $s->fetchAll();
    }
    public function options($patientId = 0) {
        if ($patientId) {
            $s = thamer_vaccination_db()->prepare('SELECT c.id, p.prenom, p.nom FROM carnet c JOIN patient p ON p.id = c.patient_id WHERE p.id = ? ORDER BY p.nom');
            $s->execute([$patientId]);
            return $s->fetchAll();
        }
        return thamer_vaccination_db()->query('SELECT c.id, p.prenom, p.nom FROM carnet c JOIN patient p ON p.id = c.patient_id ORDER BY p.nom')->fetchAll();
    }
}
