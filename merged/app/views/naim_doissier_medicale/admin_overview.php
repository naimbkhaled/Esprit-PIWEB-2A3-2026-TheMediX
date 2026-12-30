<?php
/** Expects: $stats, $byType, $byBlood, $activity, $byMonth */
ob_start();
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$cards = [
    ['bi-people',          '',     'Patients',               $stats['patients'],    'inscrits'],
    ['bi-hospital',        'ok',   'Médecins',               $stats['doctors'],     'actifs'],
    ['bi-folder2-open',    '',     'Dossiers médicaux',      $stats['dossiers'],    'enregistrés'],
    ['bi-clock-history',   'warn', 'Antécédents',            $stats['antecedents'], 'déclarés'],
    ['bi-journal-medical', 'ok',   'Notes de consultation',  $stats['notes'],       'rédigées'],
    ['bi-person-slash',    'bad',  'Comptes inactifs',       $stats['inactive'],    'désactivés'],
];
$actionLabel = [
    'role_change'       => ['Changement de rôle',   'bi-person-gear'],
    'toggle_active'     => ['Statut du compte',     'bi-toggle-on'],
    'delete_dossier'    => ['Dossier supprimé',     'bi-trash'],
    'delete_antecedent' => ['Antécédent supprimé',  'bi-trash'],
    'delete_note'       => ['Note supprimée',       'bi-trash'],
    'view_dossier'      => ['Dossier consulté',     'bi-eye'],
    'export_csv'        => ['Export CSV',           'bi-download'],
];
$typeClassMap = [
    'maladie_chronique' => 'sg-bad',
    'chirurgie'         => 'sg-p',
    'hospitalisation'   => 'sg-warn',
    'familial'          => 'sg-p2',
    'autre'             => 'sg-mu',
];
$typeLabels  = array_map(fn($r) => NaimAntecedentMedicalModel::TYPES[$r['type']] ?? $r['type'], $byType);
$typeValues  = array_map(fn($r) => (int) $r['n'], $byType);
$typeClasses = array_map(fn($r) => $typeClassMap[$r['type']] ?? 'sg-mu', $byType);

$bloodLabels = array_column($byBlood, 'g');
$bloodValues = array_map(fn($r) => (int) $r['n'], $byBlood);

$totalPatients = (int) $stats['patients'];
$withDossier   = min((int) $stats['dossiers'], $totalPatients);
$completionPct = $totalPatients > 0 ? (int) round(100 * $withDossier / $totalPatients) : 0;

// ---- SVG 1 : Courbe lissée (6 derniers mois) ----
$lW = 640; $lH = 240; $lL = 34; $lT = 16; $lB = 28;
$lPw = $lW - $lL - 16; $lPh = $lH - $lT - $lB;
$lN = count($byMonth);
$lMax = max(1, ...array_map(fn($r) => (int) $r['n'], $byMonth ?: [['n' => 0]]));
$lTop = max(4, (int) (ceil($lMax / 4) * 4));
$lx = fn(int $i) => $lL + ($lN > 1 ? $i * $lPw / ($lN - 1) : $lPw / 2);
$ly = fn(float $v) => $lT + $lPh - ($v / $lTop) * $lPh;

$lPath = '';
if ($lN > 0) {
    $lPath = 'M' . round($lx(0), 1) . ' ' . round($ly((float) $byMonth[0]['n']), 1);
    for ($i = 1; $i < $lN; $i++) {
        $mx = round(($lx($i - 1) + $lx($i)) / 2, 1);
        $yPrev = round($ly((float) $byMonth[$i - 1]['n']), 1);
        $yCurr = round($ly((float) $byMonth[$i]['n']), 1);
        $xCurr = round($lx($i), 1);
        $lPath .= " C{$mx} {$yPrev} {$mx} {$yCurr} {$xCurr} {$yCurr}";
    }
}

// ---- SVG 2 : Barres pilules (Groupes sanguins) ----
$bW = 460; $bH = 230; $bT = 24; $bB = 30; $bPh = $bH - $bT - $bB;
$bCount = max(1, count($byBlood));
$bSlot = $bW / $bCount;
$bBarW = min(30, max(18, $bSlot * 0.52));
$bMax = max(1, ...($bloodValues ?: [1]));

// ---- SVG 3 : Donut (Antécédents par type) ----
$donutTotal = array_sum($typeValues);
$donutDenom = max(1, $donutTotal);
?>

<?php if ($stats['no_record'] > 0): ?>
  <div class="alert alert-warning d-flex align-items-center gap-2 mb-0">
    <i class="bi bi-exclamation-triangle fs-4"></i>
    <div><strong><?= (int) $stats['no_record'] ?></strong> patient(s) actif(s) n'ont pas encore créé de dossier médical.</div>
  </div>
<?php endif; ?>

<div class="g">
  <div class="c12 kpis4">
    <?php foreach ($cards as [$icon, $tone, $label, $value, $sub]): ?>
      <div class="card kpi <?= $e($tone) ?>">
        <span class="kic"><i class="bi <?= $e($icon) ?>"></i></span>
        <div>
          <small><?= $e($label) ?></small>
          <b><?= (int) $value ?></b>
          <em><?= $e($sub) ?></em>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <section class="card chart-card c8">
    <div class="card-h">
      <h2>Tendance · nouveaux dossiers (6 derniers mois)</h2>
      <div class="legend"><span><i class="dot l2"></i>Dossiers créés</span></div>
    </div>
    <?php if ($lN > 0): ?>
      <svg viewBox="0 0 <?= $lW ?> <?= $lH ?>" class="chart" role="img" aria-label="Nouveaux dossiers médicaux">
        <defs>
          <linearGradient id="ga-line" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="var(--p)" stop-opacity=".35"/>
            <stop offset="1" stop-color="var(--p)" stop-opacity="0"/>
          </linearGradient>
        </defs>
        <?php foreach ([0, $lTop / 2, $lTop] as $g): $gy = round($ly($g), 1); ?>
          <line class="grid" x1="<?= $lL ?>" x2="<?= $lW - 16 ?>" y1="<?= $gy ?>" y2="<?= $gy ?>"/>
          <text class="axis" x="<?= $lL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end"><?= (int) round($g) ?></text>
        <?php endforeach; ?>
        <?php if ($lN > 1): ?>
          <path d="<?= $lPath ?> L<?= round($lx($lN - 1), 1) ?> <?= $lT + $lPh ?> L<?= round($lx(0), 1) ?> <?= $lT + $lPh ?> Z" fill="url(#ga-line)"/>
        <?php endif; ?>
        <path class="ln l2" d="<?= $lPath ?>"/>
        <?php foreach ($byMonth as $i => $m): $px = round($lx($i), 1); $py = round($ly((float) $m['n']), 1); ?>
          <text class="axis" x="<?= $px ?>" y="<?= $lH - 6 ?>" text-anchor="middle"><?= $e($m['label']) ?></text>
          <circle class="pt p2" cx="<?= $px ?>" cy="<?= $py ?>" r="4.2">
            <title><?= $e($m['label']) ?> : <?= (int) $m['n'] ?></title>
          </circle>
        <?php endforeach; ?>
      </svg>
    <?php endif; ?>
  </section>

  <section class="card chart-card c4 center">
    <div class="card-h"><h2>Complétude des dossiers</h2></div>
    <div class="rg xl">
      <svg viewBox="0 0 36 36" class="ringsvg" role="img" aria-label="Complétude des dossiers">
        <defs>
          <linearGradient id="gp-ring" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="var(--p)"/>
            <stop offset="1" stop-color="var(--p2)"/>
          </linearGradient>
        </defs>
        <circle class="rt" cx="18" cy="18" r="15.9155"/>
        <circle class="rf" cx="18" cy="18" r="15.9155" stroke="url(#gp-ring)"
                style="stroke:url(#gp-ring)"
                stroke-dasharray="<?= $completionPct ?> 100" transform="rotate(-90 18 18)"/>
        <text x="18" y="18" text-anchor="middle" class="rn"><?= $completionPct ?>%</text>
        <text x="18" y="23" text-anchor="middle" class="rl">complétés</text>
      </svg>
    </div>
    <div class="split">
      <div><b><?= (int) $stats['dossiers'] ?></b><small>dossiers</small></div>
      <div><b><?= $totalPatients ?></b><small>patients</small></div>
      <div><b class="redtx"><?= (int) $stats['no_record'] ?></b><small>sans dossier</small></div>
    </div>
  </section>

  <section class="card chart-card c7">
    <div class="card-h">
      <h2>Répartition des groupes sanguins</h2>
      <div class="legend"><span><i class="dot b2"></i>Patients</span></div>
    </div>
    <?php if (empty($byBlood)): ?>
      <p class="text-muted mb-0">Aucune donnée disponible pour le moment.</p>
    <?php else: ?>
      <svg viewBox="0 0 <?= $bW ?> <?= $bH ?>" class="chart" role="img" aria-label="Groupes sanguins">
        <?php foreach ($byBlood as $i => $row):
          $val = (int) $row['n'];
          $cx  = $bSlot * $i + $bSlot / 2;
          $bx  = round($cx - $bBarW / 2, 1);
          $ht  = $val > 0 ? max(8, ($val / $bMax) * $bPh) : 0;
          $rx  = round($bBarW / 2, 1);
          $by  = round($bT + $bPh - $ht, 1);
        ?>
          <rect class="trk" x="<?= $bx ?>" y="<?= $bT ?>" width="<?= round($bBarW, 1) ?>" height="<?= $bPh ?>" rx="<?= $rx ?>"/>
          <?php if ($ht > 0): ?>
            <rect class="b2 grow" style="--i:<?= $i ?>" x="<?= $bx ?>" y="<?= $by ?>" width="<?= round($bBarW, 1) ?>" height="<?= round($ht, 1) ?>" rx="<?= $rx ?>">
              <title><?= $e($row['g']) ?> : <?= $val ?></title>
            </rect>
          <?php endif; ?>
          <text class="val" x="<?= round($cx, 1) ?>" y="<?= $bT - 7 ?>" text-anchor="middle"><?= $val ?></text>
          <text class="axis" x="<?= round($cx, 1) ?>" y="<?= $bH - 8 ?>" text-anchor="middle"><?= $e($row['g']) ?></text>
        <?php endforeach; ?>
      </svg>
    <?php endif; ?>
  </section>

  <section class="card chart-card c5 center">
    <div class="card-h"><h2>Antécédents par type</h2></div>
    <?php if (empty($byType)): ?>
      <p class="text-muted mb-0">Aucune donnée disponible pour le moment.</p>
    <?php else: ?>
      <div class="rg xl">
        <svg viewBox="0 0 42 42" class="donut" role="img" aria-label="Antécédents par type">
          <circle cx="21" cy="21" r="15.9155" class="seg0"/>
          <?php
          $acc = 0.0;
          foreach ($byType as $i => $row):
              $val = (int) $row['n'];
              $p   = round($val / $donutDenom * 100, 2);
              $rem = number_format(100 - $p, 2, '.', '');
              $off = number_format(-$acc, 2, '.', '');
              $acc += $p;
          ?>
            <circle cx="21" cy="21" r="15.9155" class="seg <?= $e($typeClasses[$i]) ?>"
                    stroke-dasharray="<?= number_format($p, 2, '.', '') ?> <?= $rem ?>"
                    stroke-dashoffset="<?= $off ?>" transform="rotate(-90 21 21)">
              <title><?= $e($typeLabels[$i]) ?> : <?= $val ?></title>
            </circle>
          <?php endforeach; ?>
          <text x="21" y="22.6" text-anchor="middle" class="dn"><?= $donutTotal ?></text>
        </svg>
      </div>
      <ul class="leg">
        <?php foreach ($byType as $i => $row): ?>
          <li>
            <span><i class="dotc <?= $e($typeClasses[$i]) ?>"></i><?= $e($typeLabels[$i]) ?></span>
            <b><?= (int) $row['n'] ?></b>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="card c8 p-0 overflow-hidden">
    <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-shield-check me-1"></i> Activité récente des administrateurs</h2></div>
    <div class="list-group list-group-flush">
      <?php foreach ($activity as $a): [$label, $icon] = $actionLabel[$a['action']] ?? [$a['action'], 'bi-dot']; ?>
        <div class="list-group-item d-flex gap-3 align-items-start">
          <i class="bi <?= $e($icon) ?> text-primary mt-1"></i>
          <div class="flex-grow-1">
            <div class="fw-semibold"><?= $e($label) ?></div>
            <div class="text-muted small"><?= $e($a['target']) ?></div>
          </div>
          <div class="text-end small text-muted">
            <?= $e($a['username'] ?? 'admin supprimé') ?><br><?= $e($a['created_at']) ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($activity)): ?>
        <div class="list-group-item text-muted text-center py-4">Aucune activité récente.</div>
      <?php endif; ?>
    </div>
  </section>

  <section class="card c4 p-0 overflow-hidden">
    <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-download me-1"></i> Exports (CSV)</h2></div>
    <div class="card-body d-grid gap-2">
      <a class="btn btn-outline-primary" href="index.php?page=naim_doissier_medicale&action=admin_export&type=dossiers">
        <i class="bi bi-file-earmark-spreadsheet"></i> Dossiers médicaux
      </a>
      <a class="btn btn-outline-primary" href="index.php?page=naim_doissier_medicale&action=admin_export&type=antecedents">
        <i class="bi bi-file-earmark-spreadsheet"></i> Antécédents médicaux
      </a>
      <small class="text-muted">Les exports sont enregistrés dans le journal d'audit et excluent les numéros de téléphone et d'assurance.</small>
    </div>
  </section>
</div>

<?php
$content = ob_get_clean();
$title = 'Statistiques';
require __DIR__ . '/layout_admin_pro.php';
