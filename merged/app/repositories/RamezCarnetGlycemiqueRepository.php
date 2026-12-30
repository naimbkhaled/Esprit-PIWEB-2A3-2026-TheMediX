<?php
class RamezCarnetGlycemiqueRepository extends RamezRepository {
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

    static function listAll() {
        $ids = class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            ? MergedAuth::linkedResources(5)
            : null;
        if ($ids === []) {
            return [];
        }

        $sql = 'SELECT c.*,
                    COUNT(m.id) AS nb,
                    ROUND(AVG(m.valeur), 2) AS moyenne,
                    SUM(CASE WHEN m.id IS NOT NULL AND m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS nb_cible,
                    SUM(CASE WHEN m.id IS NOT NULL AND m.valeur < c.objectif_min THEN 1 ELSE 0 END) AS nb_basse,
                    SUM(CASE WHEN m.id IS NOT NULL AND m.valeur > c.objectif_max THEN 1 ELSE 0 END) AS nb_elevee
             FROM carnet_glycemique c
             LEFT JOIN mesure_glycemique m ON m.carnet_id = c.id
             ' . ($ids === null ? '' : 'WHERE c.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')') . '
             GROUP BY c.id
             ORDER BY c.id DESC';
        $stmt = static::thamer_vaccination_db()->prepare($sql);
        $stmt->execute($ids ?? []);
        return $stmt->fetchAll();
    }

    static function find($id) {
        if (class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            && !MergedAuth::ownsResource(5, (int) $id)) {
            return null;
        }
        return parent::find($id);
    }

    static function options() {
        $rows = static::listAll();
        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row['id']] = $row[static::$labelSql];
        }
        return $options;
    }

    static function dashboardStats() {
        $db = static::thamer_vaccination_db();
        $ids = class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            ? MergedAuth::linkedResources(5)
            : null;
        if ($ids === []) {
            return [
                'summary' => ['carnets' => 0, 'mesures' => 0, 'moyenne' => null, 'cible' => 0, 'basse' => 0, 'elevee' => 0],
                'daily' => [],
                'moments' => [],
            ];
        }

        $scope = $ids === null ? '' : ' WHERE c.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $summarySql = 'SELECT
                COUNT(DISTINCT c.id) AS carnets,
                COUNT(m.id) AS mesures,
                ROUND(AVG(m.valeur), 2) AS moyenne,
                SUM(CASE WHEN m.id IS NOT NULL AND m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS cible,
                SUM(CASE WHEN m.id IS NOT NULL AND m.valeur < c.objectif_min THEN 1 ELSE 0 END) AS basse,
                SUM(CASE WHEN m.id IS NOT NULL AND m.valeur > c.objectif_max THEN 1 ELSE 0 END) AS elevee
             FROM carnet_glycemique c
             LEFT JOIN mesure_glycemique m ON c.id = m.carnet_id' . $scope;
        $summaryStmt = $db->prepare($summarySql);
        $summaryStmt->execute($ids ?? []);
        $summary = $summaryStmt->fetch();

        $dailySql =
            'SELECT DATE(m.date_mesure) AS jour,
                    DATE_FORMAT(m.date_mesure, "%d/%m") AS label,
                    COUNT(*) AS total,
                    SUM(CASE WHEN m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS done
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id
             ' . ($ids === null ? '' : 'WHERE c.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')') . '
             GROUP BY DATE(m.date_mesure), DATE_FORMAT(m.date_mesure, "%d/%m")
             ORDER BY jour ASC
             LIMIT 10';
        $dailyStmt = $db->prepare($dailySql);
        $dailyStmt->execute($ids ?? []);
        $daily = $dailyStmt->fetchAll();

        $momentsSql =
            'SELECT m.moment AS label,
                    COUNT(*) AS total,
                    SUM(CASE WHEN m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS done
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id
             ' . ($ids === null ? '' : 'WHERE c.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')') . '
             GROUP BY m.moment
             ORDER BY total DESC';
        $momentsStmt = $db->prepare($momentsSql);
        $momentsStmt->execute($ids ?? []);
        $moments = $momentsStmt->fetchAll();

        return [
            'summary' => $summary,
            'daily'   => array_map(fn($r) => ['label' => $r['label'], 'total' => (int)$r['total'], 'done' => (int)$r['done']], $daily),
            'moments' => array_map(fn($r) => ['label' => $r['label'], 'total' => (int)$r['total'], 'done' => (int)$r['done']], $moments),
        ];
    }
}
