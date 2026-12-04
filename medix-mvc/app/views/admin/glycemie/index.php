<?php /* Page « Glycémie ». Variables : $rows, $kpi, $old, $errors */
$v  = fn($k, $def = '') => h($old[$k] ?? $def);
$mg = fn($m) => (float)$m['mg'];
$statut = function ($m) { $x = (float)$m['mg']; return $x < 70 ? ['lo', 'bas'] : ($x > 180 ? ['hi', 'élevé'] : ['ok', 'normal']); };
$num = fn($x) => rtrim(rtrim(number_format((float)$x, 1, '.', ''), '0'), '.');
?>
<h1>Gestion de la glycémie</h1>
<p class="sub">Mesures, sources et intégrations</p>

<div class="kpis">
  <div class="kpi"><small>Mesures</small><b><?= $kpi['n'] ?></b></div>
  <div class="kpi"><small>Minimum (mg/dL)</small><b><?= $kpi['min'] ?></b></div>
  <div class="kpi"><small>Maximum (mg/dL)</small><b><?= $kpi['max'] ?></b></div>
  <div class="kpi"><small>Moyenne (mg/dL)</small><b><?= $kpi['avg'] ?></b></div>
</div>

<div class="two">
  <section class="card">
    <h2>Ajouter une mesure</h2>
<?php if ($errors): ?><div class="flash bad">Corrigez les champs en rouge.</div><?php endif; ?>
    <!-- novalidate : le contrôle de saisie est fait par PHP (Validator::mesure) -->
    <form class="grid" method="post" action="<?= url('admin/glycemie/store') ?>" novalidate>
      <?= csrf_field() ?>
      <div><label for="valeur">Valeur</label>
        <input id="valeur" name="valeur" type="number" step="any" value="<?= $v('valeur') ?>"<?= inv($errors, 'valeur') ?>><?= field_error($errors, 'valeur') ?></div>
      <div><label for="unite">Unité</label>
        <select id="unite" name="unite"<?= inv($errors, 'unite') ?>>
<?php foreach (Mesure::UNITES as $u): ?>
          <option<?= sel($old['unite'] ?? 'mg/dL', $u) ?>><?= h($u) ?></option>
<?php endforeach; ?>
        </select><?= field_error($errors, 'unite') ?></div>
      <div><label for="horodatage">Horodatage</label>
        <input id="horodatage" name="horodatage" type="datetime-local" value="<?= $v('horodatage', date('Y-m-d\TH:i')) ?>"<?= inv($errors, 'horodatage') ?>><?= field_error($errors, 'horodatage') ?></div>
      <div><label for="source">Source</label>
        <select id="source" name="source"<?= inv($errors, 'source') ?>>
<?php foreach (Mesure::SOURCES as $s): ?>
          <option<?= sel($old['source'] ?? '', $s) ?>><?= h($s) ?></option>
<?php endforeach; ?>
        </select><?= field_error($errors, 'source') ?></div>
      <div style="grid-column:1/-1"><button class="btn" type="submit">Enregistrer la mesure</button></div>
    </form>
  </section>

  <section class="card">
    <h2>Intégration</h2>
    <div class="src"><span><i class="dot"></i>API fabricant</span><span class="badge ok">connecté</span></div>
    <div class="src"><span><i class="dot"></i>Relais mobile</span><span class="badge ok">connecté</span></div>
    <div class="src"><span><i class="dot" id="demodot"></i>Mode démo (données fictives)</span>
      <label class="switch"><input type="checkbox" id="demo" checked><span></span></label></div>
  </section>
</div>

<section class="card">
  <h2>Historique des mesures</h2>
  <div class="tw"><table>
    <thead><tr><th>Valeur</th><th>Unité</th><th>Horodatage</th><th>Source</th><th>Statut</th><th></th></tr></thead>
    <tbody>
<?php if (!$rows): ?>
      <tr><td colspan="6" style="color:var(--muted)">Aucune mesure.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $m): [$cls, $txt] = $statut($m); ?>
      <tr>
        <td><?= $num($m['valeur']) ?></td>
        <td><?= h($m['unite']) ?></td>
        <td><?= date('d/m/Y H:i', strtotime($m['horodatage'])) ?></td>
        <td><?= h($m['source']) ?></td>
        <td><span class="badge <?= $cls ?>"><?= $txt ?></span></td>
        <td>
          <form method="post" action="<?= url('admin/glycemie/delete') ?>" style="display:inline" onsubmit="return confirm('Supprimer cette mesure ?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn sm del" type="submit">Supprimer</button>
          </form>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<p class="note">Données fictives d'illustration ; ne remplace pas un diagnostic ou un avis médical.</p>

<script>
document.getElementById('demo').onchange = e => document.getElementById('demodot').classList.toggle('off', !e.target.checked);
</script>
