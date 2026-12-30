<?php /* Page « Catégories ». Variables : $rows, $newName, $error, $editId, $editName */ ?>
<h1>Catégories</h1>
<p class="sub">Les catégories sont utilisées dans le formulaire d'article et dans les filtres des deux pages Articles</p>

<section class="card">
  <h2>Ajouter une catégorie</h2>
  <form class="cat-add" method="post" action="<?= abdo_article_url('admin/categories/store') ?>" novalidate data-abdo-validate="category">
    <?= abdo_article_csrf_field() ?>
    <div style="flex:1;min-width:220px">
      <label for="nom">Nom</label>
      <input id="nom" name="nom" value="<?= abdo_article_h($newName) ?>" placeholder="Ex. Santé mentale"<?= ($error && !$editId) ? ' class="invalid"' : '' ?>>
<?php if ($error && !$editId): ?><div class="err"><?= abdo_article_h($error) ?></div><?php endif; ?>
    </div>
    <button class="btn" type="submit">+ Ajouter</button>
  </form>
</section>

<section class="card">
  <h2>Liste des catégories</h2>
  <div class="tw"><table>
    <thead><tr><th>Nom</th><th>Articles</th><th></th></tr></thead>
    <tbody>
<?php if (!$rows): ?>
      <tr><td colspan="3" style="color:var(--muted)">Aucune catégorie.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $c):
  $isEdit = $editId === (int)$c['id']; ?>
      <tr>
        <td>
          <form id="rename-<?= (int)$c['id'] ?>" method="post" action="<?= abdo_article_url('admin/categories/update') ?>" novalidate data-abdo-validate="category">
            <?= abdo_article_csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <input name="nom" value="<?= abdo_article_h($isEdit ? $editName : $c['nom']) ?>" aria-label="Nom de la catégorie"<?= $isEdit ? ' class="invalid"' : '' ?>>
<?php if ($isEdit && $error): ?><div class="err"><?= abdo_article_h($error) ?></div><?php endif; ?>
          </form>
        </td>
        <td><?= (int)$c['nb'] ?></td>
        <td style="white-space:nowrap">
          <button class="btn sm ghost" type="submit" form="rename-<?= (int)$c['id'] ?>">Renommer</button>
          <form method="post" action="<?= abdo_article_url('admin/categories/delete') ?>" style="display:inline" onsubmit="return confirm('Supprimer cette catégorie ?')">
            <?= abdo_article_csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
            <button class="btn sm del" type="submit" style="margin-left:6px">Supprimer</button>
          </form>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint" style="margin-top:12px">Une catégorie utilisée par au moins un article ne peut pas être supprimée.</p>
</section>
