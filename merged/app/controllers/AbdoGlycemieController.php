<?php
/* Site public : tableau de bord de glycémie (données lues dans MySQL) */
class AbdoGlycemieController extends AbdoController {

  public function index(): void {
    $m    = new AbdoMesureRepository;
    $last = $m->latest();
    $empty = ['labels' => [], 'values' => [], 'min' => '–', 'max' => '–', 'avg' => '–'];
    $series = ['jour' => $empty, 'semaine' => $empty, 'mois' => $empty, 'lastValue' => '–', 'lastTime' => '–', 'lastUnit' => 'mg/dL', 'lastSource' => '–'];

    if ($last) {
      // Les vues sont calculées à partir de la dernière mesure enregistrée
      $anchor = new DateTimeImmutable($last['horodatage']);
      $day    = $anchor->format('Y-m-d');

      // Jour : toutes les mesures du dernier jour
      $rows = $m->between("$day 00:00:00", "$day 23:59:59");
      $series['jour'] = $this->summary($rows, array_map(fn($r) => substr($r['horodatage'], 11, 5), $rows), array_map(fn($r) => round($r['mg']), $rows));

      // Semaine : moyenne par jour sur 7 jours
      $start = $anchor->modify('-6 days');
      $rows  = $m->between($start->format('Y-m-d') . ' 00:00:00', "$day 23:59:59");
      $labels = $values = [];
      for ($i = 0; $i < 7; $i++) {
        $d = $start->modify("+$i days");
        $labels[] = $d->format('d/m');
        $values[] = $this->avg(array_filter($rows, fn($r) => substr($r['horodatage'], 0, 10) === $d->format('Y-m-d')));
      }
      $series['semaine'] = $this->summary($rows, $labels, $values);

      // Mois : moyenne par semaine sur 4 semaines
      $start = $anchor->modify('-27 days');
      $rows  = $m->between($start->format('Y-m-d') . ' 00:00:00', "$day 23:59:59");
      $labels = $values = [];
      for ($w = 0; $w < 4; $w++) {
        $from = $start->modify('+' . ($w * 7) . ' days')->format('Y-m-d');
        $to   = $start->modify('+' . ($w * 7 + 6) . ' days')->format('Y-m-d');
        $labels[] = 'S' . ($w + 1);
        $values[] = $this->avg(array_filter($rows, fn($r) => ($d = substr($r['horodatage'], 0, 10)) >= $from && $d <= $to));
      }
      $series['mois'] = $this->summary($rows, $labels, $values);

      $series['lastValue']  = rtrim(rtrim(number_format((float)$last['valeur'], 1, '.', ''), '0'), '.');
      $series['lastUnit']   = $last['unite'];
      $series['lastSource'] = $last['source'];
      $series['lastTime']   = ($day === date('Y-m-d') ? "aujourd'hui " : date('d/m/Y ', strtotime($last['horodatage']))) . substr($last['horodatage'], 11, 5);
    }

    $this->render('public/glycemie/dashboard', [
      'title'     => 'Tableau de bord de glycémie – MediX',
      'css'       => ['glycemie-dashboard.css'],
      'active'    => 'glycemie',
      'headExtra' => '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>',
      'series'    => $series,
    ]);
  }

  private function avg(array $rows): ?int {
    return $rows ? (int)round(array_sum(array_column($rows, 'mg')) / count($rows)) : null;
  }

  private function summary(array $rows, array $labels, array $values): array {
    $mg = array_map('floatval', array_column($rows, 'mg'));
    return [
      'labels' => $labels,
      'values' => $values,
      'min'    => $mg ? (int)round(min($mg)) : '–',
      'max'    => $mg ? (int)round(max($mg)) : '–',
      'avg'    => $mg ? (int)round(array_sum($mg) / count($mg)) : '–',
    ];
  }
}
