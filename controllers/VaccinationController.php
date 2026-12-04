<?php
class VaccinationController {
    const MIME = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    // example schedule (name, dose, age in months) - NOT an official medical calendar
    const CALENDRIER = [['Hépatite B', 1, 0], ['BCG', 1, 0], ['DTC-Polio', 1, 2], ['DTC-Polio', 2, 4], ['ROR', 1, 12], ['Rappel DTC-Polio', 1, 18]];

    private function make($x) {
        return new Vaccination($x['id'], $x['carnet_id'], $x['vaccin'], $x['dose'], $x['date_vaccin'], $x['prochaine'] ?? '',
                               (bool) $x['fait'], (bool) $x['relance'], $x['preuve'] ?? '');
    }
    public function validate(Vaccination $v, $file = null) {
        $e = []; $dv = $v->getDateVaccin(); $p = $v->getProchaine(); $today = date('Y-m-d');
        $s = db()->prepare('SELECT p.naissance FROM carnet c JOIN patient p ON p.id = c.patient_id WHERE c.id = ?');
        $s->execute([$v->getCarnetId()]); $naissance = $s->fetchColumn();
        if (!$naissance) $e['carnet_id'] = 'Choisissez un carnet.';
        if (!preg_match('/^.{2,60}$/us', $v->getVaccin())) $e['vaccin'] = 'Nom du vaccin invalide (2 à 60 caractères).';
        if ($v->getDose() < 1 || $v->getDose() > 5) $e['dose'] = 'La dose doit être entre 1 et 5.';
        if (!PatientController::validDate($dv)) $e['date_vaccin'] = 'Date de vaccination invalide.';
        elseif ($naissance && $dv < $naissance) $e['date_vaccin'] = 'La date ne peut pas être antérieure à la naissance du patient.';
        elseif ($v->getFait() && $dv > $today) $e['date_vaccin'] = 'Une vaccination future ne peut pas être « effectuée ».';
        if ($naissance && empty($e['vaccin']) && empty($e['dose'])) {
            $dup = db()->prepare('SELECT COUNT(*) FROM vaccination WHERE carnet_id = ? AND LOWER(vaccin) = LOWER(?) AND dose = ? AND id != ?');
            $dup->execute([$v->getCarnetId(), $v->getVaccin(), $v->getDose(), (int) $v->getId()]);
            if ($dup->fetchColumn()) $e['dose'] = 'Cette dose existe déjà pour ce vaccin dans ce carnet.';
        }
        if ($p !== '' && (!PatientController::validDate($p) || (PatientController::validDate($dv) && $p <= $dv))) {
            $e['prochaine'] = 'La prochaine dose doit être après la date de vaccination.';
        }
        if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2097152) $e['preuve'] = 'Fichier invalide ou supérieur à 2 Mo.';
            elseif (!isset(self::MIME[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])])) $e['preuve'] = 'PDF, JPG ou PNG uniquement.';
        }
        return $e;
    }
    private function unlinkProof($fn) {
        if ($fn && is_file($path = __DIR__ . '/../uploads/' . basename($fn))) @unlink($path);
    }
    public function saveProof($file) {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) return '';
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::MIME[$mime])) return '';
        $n = bin2hex(random_bytes(8)) . '.' . self::MIME[$mime];
        return move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $n) ? $n : '';
    }
    private function scheduleNext(Vaccination $v) {
        if (!$v->getFait() || !$v->getProchaine() || $v->getDose() >= 5) return;
        $nextDose = $v->getDose() + 1;
        $chk = db()->prepare('SELECT COUNT(*) FROM vaccination WHERE carnet_id = ? AND LOWER(vaccin) = LOWER(?) AND dose = ?');
        $chk->execute([$v->getCarnetId(), $v->getVaccin(), $nextDose]);
        if (!$chk->fetchColumn()) {
            $this->add(new Vaccination(null, $v->getCarnetId(), $v->getVaccin(), $nextDose, $v->getProchaine(), '', false));
        }
    }
    public function add(Vaccination $v) {
        db()->prepare('INSERT INTO vaccination (carnet_id, vaccin, dose, date_vaccin, prochaine, fait, preuve) VALUES (?,?,?,?,?,?,?)')
            ->execute([$v->getCarnetId(), $v->getVaccin(), $v->getDose(), $v->getDateVaccin(), $v->getProchaine() ?: null, (int) $v->getFait(), $v->getPreuve() ?: null]);
        $this->scheduleNext($v);
    }
    public function update(Vaccination $v, $removeProof = false) {
        $old = $this->find($v->getId());
        if (!$old) return false;
        $newProof = $v->getPreuve();
        if ($newProof || $removeProof) $this->unlinkProof($old->getPreuve());
        $preuve = $removeProof && !$newProof ? null : ($newProof ?: ($old->getPreuve() ?: null));
        $relance = ($v->getFait() || $v->getDateVaccin() >= date('Y-m-d')) ? 0 : (int) $old->getRelance();
        db()->prepare('UPDATE vaccination SET vaccin=?, dose=?, date_vaccin=?, prochaine=?, fait=?, relance=?, preuve=? WHERE id=?')
            ->execute([$v->getVaccin(), $v->getDose(), $v->getDateVaccin(), $v->getProchaine() ?: null, (int) $v->getFait(), $relance, $preuve, $v->getId()]);
        $this->scheduleNext($v);
        return true;
    }
    public function find($id) {
        $s = db()->prepare('SELECT * FROM vaccination WHERE id = ?'); $s->execute([$id]); $x = $s->fetch();
        return $x ? $this->make($x) : null;
    }
    public function markDone($id) {
        $v = $this->find($id);
        if (!$v) return 'Vaccination introuvable.';
        if ($v->getFait()) return 'Cette vaccination est déjà effectuée.';
        if ($v->getDateVaccin() > date('Y-m-d')) return 'Une vaccination future ne peut pas être marquée comme effectuée.';
        db()->prepare('UPDATE vaccination SET fait = 1, relance = 0 WHERE id = ?')->execute([$id]);
        $v->setFait(true); $this->scheduleNext($v);
        return true;
    }
    public function relancer($id) {
        $v = $this->find($id);
        if (!$v) return 'Vaccination introuvable.';
        if ($v->getFait() || $v->getDateVaccin() >= date('Y-m-d')) return 'Seule une vaccination en retard peut être relancée.';
        db()->prepare('UPDATE vaccination SET relance = 1 WHERE id = ? AND fait = 0')->execute([$id]);
        return true;
    }
    public function delete($id) {
        $v = $this->find($id);
        if (!$v) return false;
        db()->prepare('DELETE FROM vaccination WHERE id = ?')->execute([$id]);
        $this->unlinkProof($v->getPreuve());
        return true;
    }
    public function byCarnet($carnetId) {
        $s = db()->prepare('SELECT * FROM vaccination WHERE carnet_id = ? ORDER BY date_vaccin'); $s->execute([$carnetId]);
        return array_map([$this, 'make'], $s->fetchAll());
    }
    /** JOIN vaccination + carnet + patient, with search / status filter / sort. Rows: [Vaccination, patient name, carnet id] */
    public function search($q, $statut, $tri) {
        $like = '%' . escLike($q) . '%';
        $w = ["(CONCAT(p.prenom,' ',p.nom) LIKE ? OR v.vaccin LIKE ?)"]; $p = [$like, $like];
        if ($statut === 'fait') $w[] = 'v.fait = 1';
        elseif ($statut === 'prog') $w[] = 'v.fait = 0 AND v.date_vaccin >= CURDATE()';
        elseif ($statut === 'retard') $w[] = 'v.fait = 0 AND v.date_vaccin < CURDATE()';
        $s = db()->prepare("SELECT v.*, CONCAT(p.prenom,' ',p.nom) pname FROM vaccination v JOIN carnet c ON c.id = v.carnet_id JOIN patient p ON p.id = c.patient_id
                            WHERE " . implode(' AND ', $w) . ' ORDER BY v.date_vaccin ' . ($tri === 'asc' ? 'ASC' : 'DESC'));
        $s->execute($p);
        return array_map(fn($x) => [$this->make($x), $x['pname'], (int) $x['carnet_id']], $s->fetchAll());
    }
    public function calendar($carnetId, $naissance) {      // anchor to birth date for infants, or today for older patients
        $chk = db()->prepare('SELECT COUNT(*) FROM vaccination WHERE carnet_id=? AND LOWER(vaccin)=LOWER(?) AND dose=?');
        $base = strtotime("$naissance +18 months") < strtotime('today') ? 'today' : $naissance;
        $added = 0;
        foreach (self::CALENDRIER as [$nom, $dose, $mois]) {
            $chk->execute([$carnetId, $nom, $dose]);
            if (!$chk->fetchColumn()) {
                $this->add(new Vaccination(null, $carnetId, $nom, $dose, date('Y-m-d', strtotime("$base +$mois months"))));
                $added++;
            }
        }
        return $added;
    }
    // ---- creative parts: status, countdown, Health Shield ----
    public function statut(Vaccination $v) {
        if ($v->getFait()) return 'fait';
        return $v->getDateVaccin() < date('Y-m-d') ? 'retard' : 'prog';
    }
    public function days(Vaccination $v) {
        return (int) (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($v->getDateVaccin()))->format('%r%a');
    }
    public function countdown(Vaccination $v) {
        $d = $this->days($v);
        if ($v->getFait()) return 'Effectuée le ' . date('d/m/Y', strtotime($v->getDateVaccin()));
        if ($d > 0) return "Dans $d jour" . ($d > 1 ? 's' : '');
        if ($d == 0) return "Aujourd'hui";
        return 'En retard de ' . -$d . ' jour' . (-$d > 1 ? 's' : '');
    }
    public function shield($done, $total, $late) {         // score = progress % - 20 per overdue vaccination
        if ($total <= 0) return ['score' => 0, 'level' => 'Nouveau', 'cls' => 'silver', 'msg' => 'Aucune vaccination enregistrée'];
        $s = max(0, (int) round(100 * $done / $total) - 20 * $late);
        if ($s >= 80) return ['score' => $s, 'level' => 'Or', 'cls' => 'gold', 'msg' => 'Niveau maximum, bravo !'];
        if ($s >= 50) return ['score' => $s, 'level' => 'Argent', 'cls' => 'silver', 'msg' => 'Encore ' . (80 - $s) . " points pour l'Or"];
        return ['score' => $s, 'level' => 'Bronze', 'cls' => 'bronze', 'msg' => 'Encore ' . (50 - $s) . " points pour l'Argent"];
    }
}
