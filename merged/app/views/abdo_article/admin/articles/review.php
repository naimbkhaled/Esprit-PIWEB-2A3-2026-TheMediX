<h1>Validation des articles</h1>
<p class="sub">Les soumissions des médecins restent invisibles au public jusqu'à validation.</p>

<section class="card">
<?php if (!$rows): ?>
  <div class="empty-state">Aucun article en attente de validation.</div>
<?php else: ?>
  <div class="tw"><table>
    <thead><tr><th>Article</th><th>Auteur</th><th>Catégorie</th><th>Soumis le</th><th>Actions</th></tr></thead>
    <tbody>
<?php foreach ($rows as $row): ?>
      <tr>
        <td><b><?= abdo_article_h($row['titre']) ?></b><br><small><?= abdo_article_h($row['chapeau']) ?></small></td>
        <td>Dr. <?= abdo_article_h($row['auteur_docteur'] ?? 'Médecin') ?></td>
        <td><?= abdo_article_h($row['categorie']) ?></td>
        <td><?= abdo_article_h(date('d/m/Y', strtotime($row['created_at']))) ?></td>
        <td style="white-space:nowrap">
          <form method="post" action="<?= abdo_article_url('admin/articles/review') ?>" style="display:inline">
            <?= abdo_article_csrf_field() ?><input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button class="btn sm" name="decision" value="approve" type="submit">Approuver</button>
            <button class="btn sm del" name="decision" value="reject" type="submit" style="margin-left:5px">Renvoyer en brouillon</button>
          </form>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</section>
