<?php /* Page « Gestion des articles ». Variables : $rows, $cats, $catId, $q */ ?>
<h1>Gestion des articles</h1>
<p class="sub">Articles de santé &amp; prévention</p>

<section class="card">
  <form class="bar" method="get" action="<?= abdo_article_base_url() ?>/index.php">
    <input type="hidden" name="page" value="abdo_article">
    <input type="hidden" name="controller" value="adminarticle">
    <input type="hidden" name="action" value="index">
    <input name="q" type="search" value="<?= abdo_article_h($q) ?>" placeholder="Rechercher par mot-clé…" maxlength="100">
    <select name="cat" onchange="this.form.submit()">
      <option value="">Toutes catégories</option>
<?php foreach ($cats as $c): ?>
      <option value="<?= (int)$c['id'] ?>"<?= abdo_article_sel($catId, $c['id']) ?>><?= abdo_article_h($c['nom']) ?></option>
<?php endforeach; ?>
    </select>
    <button class="btn ghost" type="submit">Filtrer</button>
    <a class="btn" href="<?= abdo_article_url('admin/articles/create') ?>">+ Nouvel article</a>
  </form>

  <div class="tw"><table>
    <thead><tr><th>Titre</th><th>Catégorie</th><th>Date</th><th>Source</th><th>Statut</th><th></th></tr></thead>
    <tbody>
<?php if (!$rows): ?>
      <tr><td colspan="6" style="color:var(--muted)">Aucun article.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $a): ?>
      <tr>
        <td><?= abdo_article_h($a['titre']) ?></td>
        <td><?= abdo_article_h($a['categorie']) ?></td>
        <td><?= abdo_article_fr_date($a['date_publication']) ?></td>
        <td><?= abdo_article_h($a['source']) ?></td>
        <td><span class="badge <?= $a['statut'] === 'pub' ? 'b-pub' : ($a['statut'] === 'pending' ? 'b-pending' : 'b-draft') ?>"><?= $a['statut'] === 'pub' ? 'Publié' : ($a['statut'] === 'pending' ? 'En attente' : 'Brouillon') ?></span></td>
        <td style="white-space:nowrap">
          <a class="btn sm ghost" href="<?= abdo_article_url('admin/articles/edit', ['id' => (int)$a['id']]) ?>">Modifier</a>
          <form method="post" action="<?= abdo_article_url('admin/articles/delete') ?>" style="display:inline" onsubmit="return confirm('Supprimer cet article ?')">
            <?= abdo_article_csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
            <button class="btn sm del" type="submit" style="margin-left:6px">Supprimer</button>
          </form>
        </td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</section>
