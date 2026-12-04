<h1>Mes articles</h1>
<p class="sub">Vos articles et leur état de validation.</p>

<section class="card">
  <div class="card-head">
    <h2>Articles rédigés</h2>
    <a class="btn" href="<?= url('doctor/articles/create') ?>">+ Écrire un article</a>
  </div>
<?php if (!$rows): ?>
  <div class="empty-state">Vous n'avez pas encore rédigé d'article.</div>
<?php else: ?>
  <div class="tw"><table>
    <thead><tr><th>Titre</th><th>Catégorie</th><th>Mis à jour</th><th>État</th><th></th></tr></thead>
    <tbody>
<?php foreach ($rows as $row):
  $status = ['pub' => ['ok', 'Publié'], 'pending' => ['b-pending', 'En attente de validation'], 'draft' => ['empty', 'Brouillon']][$row['statut']] ?? ['empty', 'Brouillon']; ?>
      <tr>
        <td><?= h($row['titre']) ?></td>
        <td><?= h($row['categorie']) ?></td>
        <td><?= h(date('d/m/Y', strtotime($row['created_at']))) ?></td>
        <td><span class="badge <?= h($status[0]) ?>"><?= h($status[1]) ?></span></td>
        <td><a class="btn sm ghost" href="<?= url('doctor/articles/edit', ['id' => (int)$row['id']]) ?>">Modifier</a></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
