<h1>Mes patients</h1>
<p class="sub">Suivez la dernière mesure de chaque patient et consultez son tableau de bord.</p>

<section class="card">
<?php if (!$rows): ?>
  <div class="empty-state">Aucun patient ne vous est actuellement attribué. Contactez l'administration pour ajouter vos patients.</div>
<?php else: ?>
  <div class="tw"><table>
    <thead><tr><th>Patient</th><th>Dernière mesure</th><th>Date</th><th>État</th><th></th></tr></thead>
    <tbody>
<?php foreach ($rows as $patient): ?>
<?php [$statusClass, $statusLabel] = $patient['status']; ?>
      <tr>
        <td><b><?= abdo_article_h($patient['nom_complet']) ?></b></td>
        <td><?= $patient['latest_mg'] === null ? '—' : abdo_article_h(rtrim(rtrim(number_format((float)$patient['latest_mg'], 1, '.', ''), '0'), '.')) . ' mg/dL' ?></td>
        <td><?= $patient['latest_time'] ? abdo_article_h(date('d/m/Y H:i', strtotime($patient['latest_time']))) : '—' ?></td>
        <td><span class="badge <?= abdo_article_h($statusClass) ?>"><?= abdo_article_h($statusLabel) ?></span></td>
        <td><a class="btn sm ghost" href="<?= abdo_article_url('doctor/patient', ['id' => (int)$patient['id']]) ?>">Ouvrir le dossier</a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
