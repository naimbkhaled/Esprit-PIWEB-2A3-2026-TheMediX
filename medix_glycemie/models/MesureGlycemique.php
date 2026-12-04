<?php
class MesureGlycemique extends Model {
    public static $table = 'mesure_glycemique';
    public static $fields = [
        'carnet_id' => [
            'label'    => 'Carnet',
            'type'     => 'fk',
            'fk'       => 'CarnetGlycemique',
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
        return static::db()->query(
            'SELECT m.*, c.patient_nom, c.objectif_min, c.objectif_max
             FROM mesure_glycemique m
             JOIN carnet_glycemique c ON c.id = m.carnet_id
             ORDER BY m.date_mesure DESC'
        )->fetchAll();
    }

    static function byCarnet($id) {
        $s = static::db()->prepare('SELECT * FROM mesure_glycemique WHERE carnet_id=? ORDER BY date_mesure DESC');
        $s->execute([$id]);
        return $s->fetchAll();
    }

    static function stats($id) {
        $s = static::db()->prepare(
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
