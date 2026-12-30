<?php
/** Numbers for the dashboards (admin charts, doctor overview). */
class ThamerStatsController {
    public function kpis($patientId = null) {
        if ($patientId !== null) {
            $s = thamer_vaccination_db()->prepare('SELECT COUNT(DISTINCT p.id) patients, COUNT(DISTINCT c.id) carnets, COUNT(v.id) total,
                    COALESCE(SUM(v.fait = 1), 0) fait, COALESCE(SUM(v.fait = 0 AND v.date_vaccin < CURDATE()), 0) retard,
                    COALESCE(SUM(v.fait = 0 AND v.date_vaccin >= CURDATE() AND v.date_vaccin < CURDATE() + INTERVAL 7 DAY), 0) next7,
                    COALESCE(SUM(v.relance = 1 AND v.fait = 0), 0) relances
                FROM patient p
                LEFT JOIN carnet c ON c.patient_id = p.id
                LEFT JOIN vaccination v ON v.carnet_id = c.id
                WHERE p.id = ?');
            $s->execute([$patientId]);
            $r = $s->fetch();
            $r = array_map('intval', $r);
            $r['prog'] = $r['total'] - $r['fait'] - $r['retard'];
            $r['pct'] = $r['total'] ? (int) round(100 * $r['fait'] / $r['total']) : 0;
            return $r;
        }
        $r = thamer_vaccination_db()->query('SELECT (SELECT COUNT(*) FROM patient) patients, (SELECT COUNT(*) FROM carnet) carnets, COUNT(*) total,
                COALESCE(SUM(fait = 1), 0) fait, COALESCE(SUM(fait = 0 AND date_vaccin < CURDATE()), 0) retard,
                COALESCE(SUM(fait = 0 AND date_vaccin >= CURDATE() AND date_vaccin < CURDATE() + INTERVAL 7 DAY), 0) next7,
                COALESCE(SUM(relance = 1 AND fait = 0), 0) relances FROM vaccination')->fetch();
        $r = array_map('intval', $r);
        $r['prog'] = $r['total'] - $r['fait'] - $r['retard'];
        $r['pct'] = $r['total'] ? (int) round(100 * $r['fait'] / $r['total']) : 0;
        return $r;
    }
    /** planned vs done, per week (8 weeks: 6 past, this one, next one) */
    public function weekly($n = 8) {
        $from = date('Y-m-d', strtotime(sprintf('monday this week %+d weeks', -($n - 2))));
        $s = thamer_vaccination_db()->prepare('SELECT YEARWEEK(date_vaccin, 1) w, COUNT(*) t, COALESCE(SUM(fait = 1), 0) f FROM vaccination WHERE date_vaccin >= ? GROUP BY w');
        $s->execute([$from]);
        $r = []; foreach ($s as $x) $r[$x['w']] = $x;
        $out = [];
        for ($i = $n - 2; $i >= -1; $i--) {
            $mon = strtotime(sprintf('monday this week %+d weeks', -$i)); $k = date('oW', $mon);
            $out[] = ['label' => date('d/m', $mon), 'total' => (int) ($r[$k]['t'] ?? 0), 'done' => (int) ($r[$k]['f'] ?? 0)];
        }
        return $out;
    }
    public function top() {
        return thamer_vaccination_db()->query('SELECT vaccin label, COUNT(*) total, SUM(fait = 1) done FROM vaccination GROUP BY vaccin ORDER BY total DESC LIMIT 6')->fetchAll();
    }
    /** the next N days, grouped by day: [date => [label, items[]]] */
    public function agenda($days = 7) {
        $s = thamer_vaccination_db()->prepare("SELECT v.id, v.vaccin, v.dose, v.date_vaccin, v.fait, CONCAT(p.prenom,' ',p.nom) pname FROM vaccination v
            JOIN carnet c ON c.id = v.carnet_id JOIN patient p ON p.id = c.patient_id
            WHERE v.date_vaccin >= CURDATE() AND v.date_vaccin < CURDATE() + INTERVAL ? DAY ORDER BY v.date_vaccin, p.nom");
        $s->execute([$days]);
        $out = [];
        for ($i = 0; $i < $days; $i++) { $t = strtotime("+$i day"); $out[date('Y-m-d', $t)] = ['ts' => $t, 'items' => []]; }
        foreach ($s as $x) $out[$x['date_vaccin']]['items'][] = $x;
        return $out;
    }
    public function late($limit = 5) {
        return thamer_vaccination_db()->query("SELECT v.id, v.vaccin, v.dose, v.relance, CONCAT(p.prenom,' ',p.nom) pname, c.id carnet_id, DATEDIFF(CURDATE(), v.date_vaccin) days
            FROM vaccination v JOIN carnet c ON c.id = v.carnet_id JOIN patient p ON p.id = c.patient_id
            WHERE v.fait = 0 AND v.date_vaccin < CURDATE() ORDER BY days DESC LIMIT " . (int) $limit)->fetchAll();
    }
}
