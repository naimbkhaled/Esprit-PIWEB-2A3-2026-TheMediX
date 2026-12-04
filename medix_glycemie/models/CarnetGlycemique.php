<?php
class CarnetGlycemique extends Model {
    public static $table = 'carnet_glycemique';
    public static $labelSql = 'patient_nom';
    public static $fields = [
        'patient_nom'  => [
            'label'       => 'Nom du patient',
            'type'        => 'text',
            'required'    => true,
            'minlen'      => 2,
            'maxlen'      => 100,
            'pattern'     => '/^[\p{L}\s\'\-\.]+$/u',
            'pattern_msg' => 'Le nom du patient ne doit contenir que des lettres, espaces, tirets ou apostrophes.',
            'placeholder' => 'Ex : Sara Trabelsi',
        ],
        'type_diabete' => [
            'label'    => 'Type de diabète',
            'type'     => 'select',
            'options'  => ['Type 1', 'Type 2', 'Gestationnel'],
            'required' => true,
        ],
        'objectif_min' => [
            'label'       => 'Objectif minimum (g/L)',
            'type'        => 'number',
            'min'         => 0.30,
            'max'         => 2.00,
            'required'    => true,
            'default'     => '0.70',
            'placeholder' => '0.70',
        ],
        'objectif_max' => [
            'label'       => 'Objectif maximum (g/L)',
            'type'        => 'number',
            'min'         => 0.30,
            'max'         => 3.00,
            'required'    => true,
            'default'     => '1.20',
            'placeholder' => '1.20',
        ],
        'remarques' => [
            'label'       => 'Remarques',
            'type'        => 'textarea',
            'maxlen'      => 1000,
            'placeholder' => 'Traitement, précautions, notes médicales…',
        ],
    ];

    static function clean(array $p) {
        [$d, $e] = parent::clean($p);
        if (!isset($e['objectif_min']) && !isset($e['objectif_max'])
            && $d['objectif_min'] !== null && $d['objectif_max'] !== null
            && (float)$d['objectif_min'] >= (float)$d['objectif_max']) {
            $e['objectif_max'] = "L'objectif maximum doit être supérieur à l'objectif minimum.";
        }
        return [$d, $e];
    }

    static function listAll() {
        return static::db()->query(
            'SELECT c.*,
                    COUNT(m.id) AS nb,
                    ROUND(AVG(m.valeur), 2) AS moyenne,
                    SUM(CASE WHEN m.id IS NOT NULL AND m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS nb_cible,
                    SUM(CASE WHEN m.id IS NOT NULL AND m.valeur < c.objectif_min THEN 1 ELSE 0 END) AS nb_basse,
                    SUM(CASE WHEN m.id IS NOT NULL AND m.valeur > c.objectif_max THEN 1 ELSE 0 END) AS nb_elevee
             FROM carnet_glycemique c
             LEFT JOIN mesure_glycemique m ON m.carnet_id = c.id
             GROUP BY c.id
             ORDER BY c.id DESC'
        )->fetchAll();
    }

    static function dashboardStats() {
        $db = static::db();
        $summary = $db->query(
            'SELECT
                (SELECT COUNT(*) FROM carnet_glycemique) AS carnets,
                COUNT(m.id) AS mesures,
                ROUND(AVG(m.valeur), 2) AS moyenne,
                SUM(CASE WHEN m.id IS NOT NULL AND m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS cible,
                SUM(CASE WHEN m.id IS NOT NULL AND m.valeur < c.objectif_min THEN 1 ELSE 0 END) AS basse,
                SUM(CASE WHEN m.id IS NOT NULL AND m.valeur > c.objectif_max THEN 1 ELSE 0 END) AS elevee
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id'
        )->fetch();

        $daily = $db->query(
            'SELECT DATE(m.date_mesure) AS jour,
                    DATE_FORMAT(m.date_mesure, "%d/%m") AS label,
                    COUNT(*) AS total,
                    SUM(CASE WHEN m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS done
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id
             GROUP BY DATE(m.date_mesure), DATE_FORMAT(m.date_mesure, "%d/%m")
             ORDER BY jour ASC
             LIMIT 10'
        )->fetchAll();

        $moments = $db->query(
            'SELECT m.moment AS label,
                    COUNT(*) AS total,
                    SUM(CASE WHEN m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS done
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id
             GROUP BY m.moment
             ORDER BY total DESC'
        )->fetchAll();

        return [
            'summary' => $summary,
            'daily'   => array_map(fn($r) => ['label' => $r['label'], 'total' => (int)$r['total'], 'done' => (int)$r['done']], $daily),
            'moments' => array_map(fn($r) => ['label' => $r['label'], 'total' => (int)$r['total'], 'done' => (int)$r['done']], $moments),
        ];
    }
}
