<?php
abstract class Model {
    public static $table;
    public static $labelSql = 'id';
    public static $fields = [];

    static function db() { return Database::get(); }
    static function listAll() { return static::db()->query('SELECT * FROM ' . static::$table . ' ORDER BY id DESC')->fetchAll(); }
    static function find($id) {
        $s = static::db()->prepare('SELECT * FROM ' . static::$table . ' WHERE id=?');
        $s->execute([$id]);
        return $s->fetch();
    }
    static function options() {
        return static::db()->query('SELECT id,' . static::$labelSql . ' FROM ' . static::$table . ' ORDER BY id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    static function insert(array $d) {
        $k = array_keys($d);
        $s = static::db()->prepare('INSERT INTO ' . static::$table . ' (' . implode(',', $k) . ') VALUES (:' . implode(',:', $k) . ')');
        $s->execute($d);
        return static::db()->lastInsertId();
    }
    static function update($id, array $d) {
        $set = implode(',', array_map(fn($k) => "$k=:$k", array_keys($d)));
        $d['id'] = $id;
        static::db()->prepare('UPDATE ' . static::$table . " SET $set WHERE id=:id")->execute($d);
    }
    static function delete($id) {
        static::db()->prepare('DELETE FROM ' . static::$table . ' WHERE id=?')->execute([$id]);
    }

    /**
     * Valide strictement les données côté serveur (PHP uniquement) selon static::$fields.
     * Retourne [données_nettoyées, erreurs_par_champ].
     */
    static function clean(array $p) {
        $d = [];
        $err = [];
        foreach (static::$fields as $k => $f) {
            $val = trim((string)($p[$k] ?? ''));
            $t = $f['type'];
            $l = $f['label'];

            if ($val === '') {
                if (!empty($f['required'])) {
                    $err[$k] = "Le champ « $l » est obligatoire.";
                }
                $d[$k] = null;
                continue;
            }

            if ($t === 'number') {
                $norm = str_replace(',', '.', $val);
                if (!preg_match('/^-?\d+(?:\.\d+)?$/', $norm)) {
                    $err[$k] = "Le champ « $l » doit être un nombre valide.";
                    continue;
                }
                $num = (float)$norm;
                if ((isset($f['min']) && $num < $f['min']) || (isset($f['max']) && $num > $f['max'])) {
                    $err[$k] = "Le champ « $l » doit être compris entre {$f['min']} et {$f['max']}.";
                    continue;
                }
                $val = number_format($num, 2, '.', '');
            } elseif ($t === 'select') {
                if (!in_array($val, $f['options'], true)) {
                    $err[$k] = "La sélection pour « $l » est invalide.";
                    continue;
                }
            } elseif ($t === 'fk') {
                if (!ctype_digit($val) || (int)$val <= 0) {
                    $err[$k] = "Le champ « $l » est invalide.";
                    continue;
                }
                $cls = $f['fk'];
                if (!$cls::find((int)$val)) {
                    $err[$k] = "L'élément sélectionné pour « $l » est introuvable.";
                    continue;
                }
                $val = (int)$val;
            } elseif ($t === 'datetime') {
                $norm = str_replace('T', ' ', $val);
                if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $norm)) {
                    $norm .= ':00';
                }
                $dt = DateTime::createFromFormat('Y-m-d H:i:s', $norm);
                $dtErr = DateTime::getLastErrors();
                if (!$dt || ($dtErr && ($dtErr['warning_count'] > 0 || $dtErr['error_count'] > 0)) || $dt->format('Y-m-d H:i:s') !== $norm) {
                    $err[$k] = "La date et l'heure pour « $l » doivent être valides (AAAA-MM-JJ HH:MM).";
                    continue;
                }
                $val = $norm;
            } elseif ($t === 'date') {
                $dt = DateTime::createFromFormat('Y-m-d', $val);
                $dtErr = DateTime::getLastErrors();
                if (!$dt || ($dtErr && ($dtErr['warning_count'] > 0 || $dtErr['error_count'] > 0)) || $dt->format('Y-m-d') !== $val) {
                    $err[$k] = "La date pour « $l » doit être valide (AAAA-MM-JJ).";
                    continue;
                }
            } else {
                $len = mb_strlen($val);
                if (isset($f['minlen']) && $len < $f['minlen']) {
                    $err[$k] = "Le champ « $l » doit contenir au moins {$f['minlen']} caractères.";
                    continue;
                }
                if (isset($f['maxlen']) && $len > $f['maxlen']) {
                    $err[$k] = "Le champ « $l » ne doit pas dépasser {$f['maxlen']} caractères.";
                    continue;
                }
                if (!empty($f['pattern']) && !preg_match($f['pattern'], $val)) {
                    $err[$k] = $f['pattern_msg'] ?? "Le format du champ « $l » est invalide.";
                    continue;
                }
            }

            $d[$k] = $val;
        }
        return [$d, $err];
    }
}
