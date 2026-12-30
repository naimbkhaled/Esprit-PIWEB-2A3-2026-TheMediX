<?php
$display = fn($value) => $value === null ? '—' : rtrim(rtrim(number_format((float)$value, 1, '.', ''), '0'), '.');
$chartData = json_encode($series, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<p class="hint"><a href="<?= abdo_article_url('doctor/patients') ?>">← Retour aux patients</a></p>
<div class="card-head">
  <div>
    <h1><?= abdo_article_h($patient['nom_complet']) ?></h1>
    <p class="sub"><?= $patient['date_naissance'] ? 'Né(e) le ' . abdo_article_h(date('d/m/Y', strtotime($patient['date_naissance']))) : 'Dossier patient' ?></p>
  </div>
  <a class="btn ghost" href="<?= abdo_article_url('doctor/patient/export', ['id' => (int)$patient['id']]) ?>">Exporter CSV</a>
</div>

<div class="kpis">
  <div class="kpi"><small>Dernière mesure</small><b><?= $last ? abdo_article_h($display($last['mg'])) : '—' ?></b><small><?= $last ? abdo_article_h(date('d/m/Y H:i', strtotime($last['horodatage']))) . ' · mg/dL' : 'Aucune mesure' ?></small></div>
  <div class="kpi"><small>Minimum · période</small><b id="stat-min">—</b><small>mg/dL</small></div>
  <div class="kpi"><small>Maximum · période</small><b id="stat-max">—</b><small>mg/dL</small></div>
  <div class="kpi"><small>Moyenne · période</small><b id="stat-avg">—</b><small>mg/dL</small></div>
</div>

<section class="card">
  <div class="card-head"><h2>Historique glycémique</h2><span class="badge ok">Plage <?= abdo_article_h($patient['min_mg']) ?>–<?= abdo_article_h($patient['max_mg']) ?> mg/dL</span></div>
  <div class="tabs" role="tablist">
    <button class="tab" type="button" role="tab" aria-selected="true" data-view="jour">Jour</button>
    <button class="tab" type="button" role="tab" aria-selected="false" data-view="semaine">Semaine</button>
    <button class="tab" type="button" role="tab" aria-selected="false" data-view="mois">Mois</button>
  </div>
  <div class="chart-box"><canvas id="patientChart" role="img" aria-label="Courbe des mesures de glycémie"></canvas></div>
</section>

<div class="two">
  <section class="card">
    <h2>Plage cible personnalisée</h2>
    <p class="hint">Les alertes et badges sont calculés dans la plage définie ici, en mg/dL.</p>
    <form method="post" action="<?= abdo_article_url('doctor/patient/target') ?>" class="grid" novalidate data-abdo-validate="target">
      <?= abdo_article_csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
      <div><label for="min-mg">Minimum (mg/dL)</label><input id="min-mg" name="min_mg" type="text" value="<?= abdo_article_h($patient['min_mg']) ?>"></div>
      <div><label for="max-mg">Maximum (mg/dL)</label><input id="max-mg" name="max_mg" type="text" value="<?= abdo_article_h($patient['max_mg']) ?>"></div>
      <div class="full"><button class="btn" type="submit">Enregistrer la plage</button></div>
    </form>
  </section>

  <section class="card">
    <h2>Recommander un article</h2>
<?php if (!$articles): ?>
    <div class="empty-state">Aucun article publié à recommander.</div>
<?php else: ?>
    <form method="post" action="<?= abdo_article_url('doctor/patient/recommend') ?>" class="grid" novalidate data-abdo-validate="recommend">
      <?= abdo_article_csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
      <div class="full"><label for="article-id">Article publié</label>
        <select id="article-id" name="article_id"><option value="">— Choisir —</option>
<?php foreach ($articles as $article): ?>
          <option value="<?= (int)$article['id'] ?>"><?= abdo_article_h($article['titre']) ?></option>
<?php endforeach; ?>
        </select></div>
      <div class="full"><label for="recommendation-note">Message (facultatif)</label><input id="recommendation-note" name="note" placeholder="Lis ceci pour ton diabète"></div>
      <div class="full"><button class="btn" type="submit">Associer au patient</button></div>
    </form>
<?php endif; ?>
  </section>
</div>

<section class="card">
  <h2>Ajouter une note médicale</h2>
  <p class="hint">Les notes peuvent être privées aux médecins ou signalées comme visibles par le patient. L'affichage côté patient sera relié à son interface lors de l'intégration de sa connexion.</p>
  <div class="two">
    <form method="post" action="<?= abdo_article_url('doctor/patient/note') ?>" class="grid" novalidate data-abdo-validate="note-measure">
      <?= abdo_article_csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
      <div class="full"><label for="measure-id">Associer à une mesure récente</label>
        <select id="measure-id" name="measure_id"><option value="">— Choisir une mesure —</option>
<?php foreach ($measures as $measure): ?>
          <option value="<?= (int)$measure['id'] ?>"><?= abdo_article_h(date('d/m/Y H:i', strtotime($measure['horodatage']))) ?> · <?= abdo_article_h($display($measure['mg'])) ?> mg/dL</option>
<?php endforeach; ?>
        </select></div>
      <div class="full"><label for="measure-note">Commentaire</label><textarea id="measure-note" name="note" rows="3" placeholder="À surveiller…"></textarea></div>
      <div class="full"><label for="measure-visibility">Visibilité</label>
        <select id="measure-visibility" name="visibility"><option value="doctor">Médecins uniquement</option><option value="patient">Visible aussi par le patient</option></select></div>
      <div class="full"><button class="btn" type="submit">Ajouter à la mesure</button></div>
    </form>
    <form method="post" action="<?= abdo_article_url('doctor/patient/note') ?>" class="grid" novalidate data-abdo-validate="note-period">
      <?= abdo_article_csrf_field() ?><input type="hidden" name="patient_id" value="<?= (int)$patient['id'] ?>">
      <div><label for="period-start">Du</label><input id="period-start" name="period_start" type="date"></div>
      <div><label for="period-end">Au</label><input id="period-end" name="period_end" type="date"></div>
      <div class="full"><label for="period-note">Commentaire sur la période</label><textarea id="period-note" name="note" rows="3" placeholder="Ajuster le traitement…"></textarea></div>
      <div class="full"><label for="period-visibility">Visibilité</label>
        <select id="period-visibility" name="visibility"><option value="doctor">Médecins uniquement</option><option value="patient">Visible aussi par le patient</option></select></div>
      <div class="full"><button class="btn" type="submit">Ajouter à la période</button></div>
    </form>
  </div>
</section>

<section class="card">
  <h2>Notes</h2>
<?php if (!$notes): ?><div class="empty-state">Aucune note médicale.</div>
<?php else: foreach ($notes as $note): ?>
  <article class="note-card">
    <small><?= abdo_article_h(date('d/m/Y H:i', strtotime($note['created_at']))) ?> · <?= $note['visibility'] === 'patient' ? 'Visible par le patient' : 'Médecins uniquement' ?>
<?php if ($note['measure_id']): ?> · mesure #<?= (int)$note['measure_id'] ?><?php else: ?> · période <?= abdo_article_h(date('d/m/Y', strtotime($note['period_start']))) ?>–<?= abdo_article_h(date('d/m/Y', strtotime($note['period_end']))) ?><?php endif; ?>
    </small>
    <p><?= abdo_article_h($note['note']) ?></p>
  </article>
<?php endforeach; endif; ?>
</section>

<section class="card">
  <h2>Articles recommandés</h2>
<?php if (!$recommendations): ?><div class="empty-state">Aucun article recommandé pour le moment.</div>
<?php else: foreach ($recommendations as $recommendation): ?>
  <article class="note-card">
    <a href="<?= abdo_article_url('article', ['id' => (int)$recommendation['article_id']]) ?>"><b><?= abdo_article_h($recommendation['titre']) ?></b></a>
    <small> · <?= abdo_article_h(date('d/m/Y', strtotime($recommendation['created_at']))) ?></small>
    <?php if ($recommendation['note'] !== ''): ?><p><?= abdo_article_h($recommendation['note']) ?></p><?php endif; ?>
  </article>
<?php endforeach; endif; ?>
</section>

<section class="card">
  <h2>Mesures enregistrées</h2>
  <p class="hint">Lecture seule : les mesures ne peuvent pas être modifiées ou supprimées depuis le portail médecin.</p>
<?php if (!$measures): ?><div class="empty-state">Aucune mesure associée à ce patient.</div>
<?php else: ?>
  <div class="tw"><table><thead><tr><th>Date</th><th>Valeur</th><th>Équivalent</th><th>Source</th><th>État</th></tr></thead><tbody>
<?php foreach ($measures as $measure):
  $isLow = (float)$measure['mg'] < (float)$patient['min_mg'];
  $isHigh = (float)$measure['mg'] > (float)$patient['max_mg'];
  $badge = $isLow ? ['lo','Bas'] : ($isHigh ? ['hi','Élevé'] : ['ok','Normal']); ?>
    <tr>
      <td><?= abdo_article_h(date('d/m/Y H:i', strtotime($measure['horodatage']))) ?></td>
      <td><?= abdo_article_h($display($measure['valeur'])) ?> <?= abdo_article_h($measure['unite']) ?></td>
      <td><?= abdo_article_h($display($measure['mg'])) ?> mg/dL</td>
      <td><?= abdo_article_h($measure['source']) ?></td>
      <td><span class="badge <?= abdo_article_h($badge[0]) ?>"><?= abdo_article_h($badge[1]) ?></span></td>
    </tr>
<?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</section>

<script>
const SERIES = <?= $chartData ?: '{}' ?>;
const ACCENT = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim();
let chart;
function renderPatientChart(view) {
  const data = SERIES[view];
  document.getElementById('stat-min').textContent = data.min;
  document.getElementById('stat-max').textContent = data.max;
  document.getElementById('stat-avg').textContent = data.avg;
  const config = {
    labels: data.labels,
    datasets: [{data: data.values, borderColor: ACCENT, backgroundColor: 'rgba(32,168,181,.13)', fill: true, tension: .38, borderWidth: 2.5, spanGaps: true, pointRadius: data.values.length < 8 ? 3 : 0}]
  };
  if (chart) { chart.data = config; chart.update(); return; }
  chart = new Chart(document.getElementById('patientChart'), {
    type: 'line', data: config, options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {legend: {display: false}, tooltip: {callbacks: {label: item => item.parsed.y + ' mg/dL'}}},
      scales: {y: {suggestedMin: 40, title: {display: true, text: 'mg/dL'}, grid: {color: 'rgba(23,33,43,.08)'}}, x: {grid: {display: false}, ticks: {maxTicksLimit: 8, autoSkip: true}}}
    }
  });
}
document.querySelectorAll('.tab').forEach(button => button.addEventListener('click', () => {
  document.querySelectorAll('.tab').forEach(tab => tab.setAttribute('aria-selected', tab === button));
  renderPatientChart(button.dataset.view);
}));
renderPatientChart('jour');
</script>
