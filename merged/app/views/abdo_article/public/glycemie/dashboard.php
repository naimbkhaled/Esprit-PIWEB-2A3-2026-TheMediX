<?php /* Variable : $series (voir GlycemieController) */ ?>
<main>

  <div class="page-head">
    <h1>Tableau de bord de glycémie</h1>
    <p>Suivi clair, données fiables, intégration transparente</p>
  </div>

  <section class="card stats" aria-label="Statistiques de glycémie">
    <div class="stat stat--main">
      <div class="label">Dernière mesure</div>
      <div class="sub" id="last-time"><?= abdo_article_h($series['lastTime']) ?></div>
      <div class="stat__value" id="last-value"><?= abdo_article_h($series['lastValue']) ?></div>
      <div class="unit"><?= abdo_article_h($series['lastUnit']) ?></div>
    </div>
    <div class="stat"><div class="label">Minimum</div><div class="stat__value" id="stat-min">–</div><div class="unit">mg/dL</div></div>
    <div class="stat"><div class="label">Maximum</div><div class="stat__value" id="stat-max">–</div><div class="unit">mg/dL</div></div>
    <div class="stat"><div class="label">Moyenne</div><div class="stat__value" id="stat-avg">–</div><div class="unit">mg/dL</div></div>
  </section>

  <section class="card chart-card" aria-labelledby="views-title">
    <h2 class="section-title" id="views-title">Vues temporelles</h2>
    <div class="tabs" role="tablist">
      <button class="tab" role="tab" aria-selected="true"  data-view="jour">Jour</button>
      <button class="tab" role="tab" aria-selected="false" data-view="semaine">Semaine</button>
      <button class="tab" role="tab" aria-selected="false" data-view="mois">Mois</button>
    </div>
    <div class="chart-box"><canvas id="glyChart" aria-label="Courbe de glycémie" role="img"></canvas></div>
  </section>

  <section class="card reading" aria-label="Détail de la dernière mesure">
    <table>
      <thead><tr><th>Valeur</th><th>Unité</th><th>Horodatage</th><th>Source</th></tr></thead>
      <tbody>
        <tr><td><?= abdo_article_h($series['lastValue']) ?></td><td><?= abdo_article_h($series['lastUnit']) ?></td><td><?= abdo_article_h($series['lastTime']) ?></td><td><?= abdo_article_h($series['lastSource']) ?></td></tr>
      </tbody>
    </table>
  </section>

  <section class="card info" aria-label="Données et architecture">
    <div class="info__col"><h3>Données</h3><ul><li>valeur</li><li>unité</li><li>horodatage</li><li>source</li></ul></div>
    <div class="info__col"><h3>Intégration</h3><ul><li>API fabricant</li><li>relais mobile</li><li>saisie manuelle</li></ul></div>
    <div class="info__col"><h3>Architecture technique</h3><ul class="flow"><li>PHP (MVC)</li><li>stockage MySQL</li><li>visualisation Chart.js</li></ul></div>
  </section>

  <p class="disclaimer">Données fictives d'illustration ; ne remplace pas un diagnostic ou un avis médical.</p>
</main>

<script>
/* Données fournies par le contrôleur (lues dans MySQL) */
const DATA = <?= json_encode($series, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

const css = getComputedStyle(document.documentElement);
const ACCENT = css.getPropertyValue('--accent').trim();
const TEAL   = css.getPropertyValue('--teal-900').trim();

let chart;
function render(view) {
  const d = DATA[view];
  document.getElementById('stat-min').textContent = d.min;
  document.getElementById('stat-max').textContent = d.max;
  document.getElementById('stat-avg').textContent = d.avg;

  const lastIdx = d.values.map((v, i) => v === null ? -1 : i).filter(i => i >= 0).pop();
  const data = {
    labels: d.labels,
    datasets: [{
      data: d.values, borderColor: ACCENT, backgroundColor: 'rgba(41,155,156,.14)',
      fill: true, tension: .4, borderWidth: 2.5, spanGaps: true,
      pointRadius: d.values.map((_, i) => i === lastIdx ? 5 : (d.values.length < 8 ? 3 : 0)),
      pointBackgroundColor: ACCENT
    }]
  };
  if (chart) { chart.data = data; chart.update(); return; }

  chart = new Chart(document.getElementById('glyChart'), {
    type: 'line', data,
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => c.parsed.y + ' mg/dL' } } },
      scales: {
        y: { suggestedMin: 40, title: { display: true, text: 'mg/dL', color: TEAL }, grid: { color: 'rgba(12,68,77,.08)' }, ticks: { color: TEAL } },
        x: { grid: { display: false }, ticks: { color: TEAL, maxTicksLimit: 8, autoSkip: true } }
      }
    }
  });
}
document.querySelectorAll('.tab').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach(b => b.setAttribute('aria-selected', b === btn));
    render(btn.dataset.view);
  });
});
render('jour');
</script>
