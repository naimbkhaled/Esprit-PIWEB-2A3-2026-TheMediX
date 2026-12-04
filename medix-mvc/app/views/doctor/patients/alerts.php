<h1>Alertes glycémie</h1>
<p class="sub">Dernière mesure hors plage observée sur les 30 derniers jours, selon la plage propre à chaque patient.</p>

<section class="card">
<?php if (!$rows): ?>
  <div class="empty-state">Aucune mesure récente hors plage pour vos patients.</div>
<?php else: ?>
  <div class="tw"><table>
    <thead><tr><th>Patient</th><th>Mesure</th><th>Date</th><th>Plage cible</th><th>État</th><th></th></tr></thead>
    <tbody>
<?php foreach ($rows as $row): ?>
<?php [$statusClass, $statusLabel] = $row['status']; ?>
      <tr>
        <td><b><?= h($row['nom_complet']) ?></b></td>
        <td><?= h(rtrim(rtrim(number_format((float)$row['mg'], 1, '.', ''), '0'), '.')) ?> mg/dL <small>(<?= h($row['valeur']) ?> <?= h($row['unite']) ?>)</small></td>
        <td><?= h(date('d/m/Y H:i', strtotime($row['horodatage']))) ?></td>
        <td><?= h($row['min_mg']) ?>–<?= h($row['max_mg']) ?> mg/dL</td>
        <td><span class="badge <?= h($statusClass) ?>"><?= h($statusLabel) ?></span></td>
        <td><a class="btn sm ghost" href="<?= url('doctor/patient', ['id' => (int)$row['patient_id']]) ?>">Voir le dossier</a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
