<?php
$s = $stats['summary'];
$carnets = (int)($s['carnets'] ?? 0);
$mesures = (int)($s['mesures'] ?? 0);
$moyenne = $s['moyenne'] ?? '—';
$cible = (int)($s['cible'] ?? 0);
$basse = (int)($s['basse'] ?? 0);
$elevee = (int)($s['elevee'] ?? 0);
$hors = $basse + $elevee;
$pctCible = $mesures ? (int)round(100 * $cible / $mesures) : 0;
$pctHors = $mesures ? (int)round(100 * $hors / $mesures) : 0;
?>
<div class="g">
  <div class="c12 kpis4">
    <div class="card kpi">
      <span class="kic"><svg class="ic"><use href="#i-book"/></svg></span>
      <div><small>Carnets</small><b><?= $carnets ?></b><em>patients suivis</em></div>
    </div>
    <div class="card kpi ok">
      <span class="kic"><svg class="ic"><use href="#i-pulse"/></svg></span>
      <div><small>Mesures</small><b><?= $mesures ?></b><em>enregistrées</em></div>
    </div>
    <div class="card kpi">
      <span class="kic"><svg class="ic"><use href="#i-drop"/></svg></span>
      <div><small>Moyenne globale</small><b><?= ramez_glycimie_e($moyenne) ?></b><em>g/L</em></div>
    </div>
    <div class="card kpi bad">
      <span class="kic"><svg class="ic"><use href="#i-alert"/></svg></span>
      <div><small>Hors cible</small><b><?= $pctHors ?>%</b><em><?= $hors ?> mesure(s)</em></div>
    </div>
  </div>

  <section class="card c8">
    <div class="card-h">
      <h2>Tendance · mesures par jour</h2>
      <div class="legend">
        <span><i class="dot l1"></i>Total mesures</span>
        <span><i class="dot l2"></i>Dans la cible</span>
      </div>
    </div>
    <?php if (empty($stats['daily'])): ?>
      <p style="color:var(--mu)">Aucune donnée disponible pour tracer la tendance.</p>
    <?php else: ?>
      <div id="chart-line"></div>
    <?php endif; ?>
  </section>

  <section class="card c4 center">
    <div class="card-h"><h2>Taux dans la cible</h2></div>
    <div class="rg xl" id="chart-ring"></div>
    <div class="split">
      <div><b class="oktx"><?= $cible ?></b><small>dans la cible</small></div>
      <div><b class="warntx"><?= $basse ?></b><small>basses</small></div>
      <div><b class="redtx"><?= $elevee ?></b><small>élevées</small></div>
    </div>
  </section>

  <section class="card c8">
    <div class="card-h">
      <h2>Mesures par moment de la journée</h2>
      <div class="legend">
        <span><i class="dot b1"></i>Total</span>
        <span><i class="dot b2"></i>Dans la cible</span>
      </div>
    </div>
    <?php if (empty($stats['moments'])): ?>
      <p style="color:var(--mu)">Aucune mesure enregistrée.</p>
    <?php else: ?>
      <div id="chart-bars"></div>
    <?php endif; ?>
  </section>

  <section class="card c4 center">
    <div class="card-h"><h2>Répartition</h2></div>
    <div class="rg xl" id="chart-donut"></div>
    <ul class="leg">
      <li><i class="dotc sg-ok"></i>Dans la cible <b><?= $cible ?></b></li>
      <li><i class="dotc sg-warn"></i>Basses <b><?= $basse ?></b></li>
      <li><i class="dotc sg-bad"></i>Élevées <b><?= $elevee ?></b></li>
    </ul>
  </section>
</div>

<script>
window.addEventListener('DOMContentLoaded', () => {
  const daily = <?= json_encode($stats['daily'], JSON_UNESCAPED_UNICODE) ?>;
  const moments = <?= json_encode($stats['moments'], JSON_UNESCAPED_UNICODE) ?>;
  renderRing(document.getElementById('chart-ring'), <?= $pctCible ?>, 'dans la cible');
  renderDonut(document.getElementById('chart-donut'), [
    ['Dans la cible', <?= $cible ?>, 'sg-ok'],
    ['Basses', <?= $basse ?>, 'sg-warn'],
    ['Élevées', <?= $elevee ?>, 'sg-bad']
  ], <?= $mesures ?>);
  if (daily.length) {
    renderLineChart(document.getElementById('chart-line'), daily, {
      l1Label: 'Total',
      l2Label: 'Dans la cible',
      ariaLabel: 'Mesures glycémiques par jour'
    });
  }
  if (moments.length) {
    renderPillBars(document.getElementById('chart-bars'), moments, {
      ariaLabel: 'Mesures par moment'
    });
  }
});
</script>
