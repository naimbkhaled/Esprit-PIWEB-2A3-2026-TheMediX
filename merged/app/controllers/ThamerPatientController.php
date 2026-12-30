<?php
class ThamerPatientController {
    public static function validDate($s) {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $s, $m)) return false;
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }
    public function validate(ThamerPatientModel $p) {
        $e = []; $rx = "/^[\p{L}][\p{L}' -]{0,48}[\p{L}]$/u"; $today = date('Y-m-d');
        if (!preg_match($rx, $p->getNom())) $e['nom'] = 'Nom invalide (lettres, 2 à 50 caractères).';
        if (!preg_match($rx, $p->getPrenom())) $e['prenom'] = 'Prénom invalide (lettres, 2 à 50 caractères).';
        $d = $p->getNaissance();
        if (!self::validDate($d) || $d < '1900-01-01' || $d > $today) $e['naissance'] = 'Date de naissance invalide.';
        if (!preg_match('/^(\+216)?[0-9]{8}$/', $p->getTelephone())) $e['telephone'] = 'Téléphone invalide (8 chiffres).';
        return $e;
    }
    public function add(ThamerPatientModel $p) {
        thamer_vaccination_db()->prepare('INSERT INTO patient (nom, prenom, naissance, telephone) VALUES (?,?,?,?)')
            ->execute([$p->getNom(), $p->getPrenom(), $p->getNaissance(), $p->getTelephone()]);
        return (int) thamer_vaccination_db()->lastInsertId();
    }
    public function update(ThamerPatientModel $p) {
        thamer_vaccination_db()->prepare('UPDATE patient SET nom = ?, prenom = ?, naissance = ?, telephone = ? WHERE id = ?')
            ->execute([$p->getNom(), $p->getPrenom(), $p->getNaissance(), $p->getTelephone(), $p->getId()]);
    }
    public function find($id) {
        $s = thamer_vaccination_db()->prepare('SELECT * FROM patient WHERE id = ?'); $s->execute([$id]); $x = $s->fetch();
        return $x ? new ThamerPatientModel($x['id'], $x['nom'], $x['prenom'], $x['naissance'], $x['telephone']) : null;
    }
    /** autocomplete: patients from the database (flag = already has a carnet) */
    public function search($q) {
        $like = '%' . thamer_vaccination_escLike($q) . '%';
        $s = thamer_vaccination_db()->prepare("SELECT p.id, p.nom, p.prenom, p.naissance, (c.id IS NOT NULL) has FROM patient p LEFT JOIN carnet c ON c.patient_id = p.id
                            WHERE CONCAT(p.prenom,' ',p.nom) LIKE ? OR CONCAT(p.nom,' ',p.prenom) LIKE ? ORDER BY p.nom LIMIT 6");
        $s->execute([$like, $like]);
        return array_map(fn($x) => ['id' => (int) $x['id'], 'name' => $x['prenom'] . ' ' . $x['nom'], 'naissance' => $x['naissance'], 'has' => (bool) $x['has']], $s->fetchAll());
    }
}
