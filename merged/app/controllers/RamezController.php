<?php
abstract class RamezController {
    protected $space;
    function __construct($space) { $this->space = $space; }
    protected function render($view, $data = []) {
        extract($data);
        $f = ROOT . "/app/views/ramez_glycimie/{$this->space}/$view.php";
        $content = is_file($f) ? $f : ROOT . "/app/views/ramez_glycimie/shared/$view.php";
        require ROOT . "/app/views/ramez_glycimie/{$this->space}/layout.php";
    }
    protected function redirect($u) { header('Location: ' . $u); exit; }
    protected function id() { return (int)($_GET['id'] ?? 0); }
    protected function notFound() { http_response_code(404); exit('Introuvable'); }
    protected function post() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Méthode POST requise'); }
    }
    public static function clean(array $p, array $fields, bool $checkTargets = false) {
        $d = [];
        $err = [];
        foreach ($fields as $k => $f) {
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
        if ($checkTargets && !isset($err['objectif_min']) && !isset($err['objectif_max']) && $d['objectif_min'] !== null && $d['objectif_max'] !== null && (float) $d['objectif_min'] >= (float) $d['objectif_max']) {
            $err['objectif_max'] = "L'objectif maximum doit être supérieur à l'objectif minimum.";
        }
        return [$d, $err];
    }

}
