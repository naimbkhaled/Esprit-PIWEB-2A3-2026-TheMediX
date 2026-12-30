<?php
class RamezMesureGlycemiqueRepository extends RamezRepository {
    public static $table = 'mesure_glycemique';
    public static $fields = [
        'carnet_id' => [
            'label'    => 'Carnet',
            'type'     => 'fk',
            'fk'       => 'RamezCarnetGlycemiqueRepository',
            'required' => true,
        ],
        'valeur' => [
            'label'       => 'Glycémie (g/L)',
            'type'        => 'number',
            'min'         => 0.10,
            'max'         => 10.00,
            'required'    => true,
            'placeholder' => 'Ex : 1.05',
        ],
        'date_mesure' => [
            'label'       => 'Date et heure',
            'type'        => 'datetime',
            'required'    => true,
            'default'     => 'now',
            'placeholder' => 'AAAA-MM-JJ HH:MM',
        ],
        'moment' => [
            'label'    => 'Moment',
            'type'     => 'select',
            'options'  => ['À jeun', 'Avant repas', 'Après repas', 'Coucher', 'Autre'],
            'required' => true,
        ],
        'commentaire' => [
            'label'       => 'Commentaire',
            'type'        => 'text',
            'maxlen'      => 255,
            'placeholder' => 'Symptômes, repas, activité…',
        ],
    ];

    static function listAll() {
        $ids = class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            ? MergedAuth::linkedResources(5)
            : null;
        if ($ids === []) {
            return [];
        }
        $scope = $ids === null
            ? ''
            : ' WHERE m.carnet_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
        $stmt = static::thamer_vaccination_db()->prepare(
            'SELECT m.*, c.patient_nom, c.objectif_min, c.objectif_max
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id'
             . $scope .
             ' ORDER BY m.date_mesure DESC'
        );
        $stmt->execute($ids ?? []);
        return $stmt->fetchAll();
    }

    static function find($id) {
        $row = parent::find($id);
        if ($row && class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            && !MergedAuth::ownsResource(5, (int) $row['carnet_id'])) {
            return null;
        }
        return $row;
    }

    static function byCarnet($id) {
        if (class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            && !MergedAuth::ownsResource(5, (int) $id)) {
            return [];
        }
        $s = static::thamer_vaccination_db()->prepare('SELECT * FROM mesure_glycemique WHERE carnet_id=? ORDER BY date_mesure DESC');
        $s->execute([$id]);
        return $s->fetchAll();
    }

    static function stats($id) {
        if (class_exists('MergedAuth') && MergedAuth::role() === 'patient'
            && !MergedAuth::ownsResource(5, (int) $id)) {
            return ['nb' => 0, 'moy' => null, 'mini' => null, 'maxi' => null, 'cible' => 0, 'basse' => 0, 'elevee' => 0];
        }
        $s = static::thamer_vaccination_db()->prepare(
            'SELECT COUNT(m.id) AS nb,
                    ROUND(AVG(m.valeur), 2) AS moy,
                    MIN(m.valeur) AS mini,
                    MAX(m.valeur) AS maxi,
                    SUM(CASE WHEN m.valeur >= c.objectif_min AND m.valeur <= c.objectif_max THEN 1 ELSE 0 END) AS cible,
                    SUM(CASE WHEN m.valeur < c.objectif_min THEN 1 ELSE 0 END) AS basse,
                    SUM(CASE WHEN m.valeur > c.objectif_max THEN 1 ELSE 0 END) AS elevee
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id
             WHERE m.carnet_id=?'
        );
        $s->execute([$id]);
        return $s->fetch();
    }

}
