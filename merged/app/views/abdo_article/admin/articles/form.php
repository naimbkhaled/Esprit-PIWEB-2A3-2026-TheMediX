<?php /* Page « Nouvel article » / « Modifier ». Variables : $article, $errors, $editId, $categories */
$v   = fn($k) => abdo_article_h($article[$k] ?? '');
$cur = $article['image'] ?? '';
?>
<h1><?= $editId ? "Modifier l'article" : 'Nouvel article' ?></h1>
<p class="sub"><?= $editId ? 'Mettez à jour les informations puis enregistrez' : 'Remplissez le formulaire pour publier un article' ?></p>

<section class="card">
<?php if ($errors): ?>
  <div class="flash bad">Le formulaire contient <?= count($errors) ?> erreur<?= count($errors) > 1 ? 's' : '' ?>. Corrigez les champs en rouge.</div>
<?php endif; ?>
<?php if (!$categories): ?>
  <div class="flash bad">Aucune catégorie n'existe encore. <a href="<?= abdo_article_url('admin/categories') ?>">Ajoutez-en une d'abord</a>.</div>
<?php endif; ?>

  <!-- novalidate : le contrôle de saisie est fait par PHP (AbdoValidator::article) -->
  <form class="grid" method="post" enctype="multipart/form-data" novalidate data-abdo-validate="article"
        action="<?= $editId ? abdo_article_url('admin/articles/update') : abdo_article_url('admin/articles/store') ?>">
    <?= abdo_article_csrf_field() ?>
<?php if ($editId): ?>
    <input type="hidden" name="id" value="<?= (int)$editId ?>">
<?php endif; ?>

    <div class="full"><label for="titre">Titre</label>
      <input id="titre" name="titre" value="<?= $v('titre') ?>"<?= abdo_article_inv($errors, 'titre') ?>><?= abdo_article_field_error($errors, 'titre') ?></div>

    <div><label for="category_id">Catégorie</label>
      <select id="category_id" name="category_id"<?= abdo_article_inv($errors, 'category_id') ?>>
        <option value="">— Choisir —</option>
<?php foreach ($categories as $c): ?>
        <option value="<?= (int)$c['id'] ?>"<?= abdo_article_sel($article['category_id'] ?? '', $c['id']) ?>><?= abdo_article_h($c['nom']) ?></option>
<?php endforeach; ?>
      </select><?= abdo_article_field_error($errors, 'category_id') ?>
      <div class="hint"><a href="<?= abdo_article_url('admin/categories') ?>">Gérer les catégories</a></div></div>

    <div><label for="date_publication">Date</label>
      <input id="date_publication" name="date_publication" type="date" value="<?= $v('date_publication') ?>"<?= abdo_article_inv($errors, 'date_publication') ?>><?= abdo_article_field_error($errors, 'date_publication') ?></div>

    <div><label for="source">Source</label>
      <input id="source" name="source" value="<?= $v('source') ?>" placeholder="Santé Publique France"<?= abdo_article_inv($errors, 'source') ?>><?= abdo_article_field_error($errors, 'source') ?></div>

    <div><label for="image">Image (JPG, PNG, WebP ou GIF — 2 Mo max)</label>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif"<?= abdo_article_inv($errors, 'image') ?>><?= abdo_article_field_error($errors, 'image') ?>
      <img id="preview" class="preview" alt="Aperçu de l'image" <?= $cur ? 'src="' . abdo_article_h(abdo_article_img_url($cur)) . '"' : 'style="display:none"' ?>>
<?php if ($cur): ?>
      <label class="chk"><input type="checkbox" name="remove_image" value="1"> Supprimer l'image actuelle</label>
<?php endif; ?>
    </div>

    <div class="full"><label for="chapeau">Chapeau</label>
      <textarea id="chapeau" name="chapeau" rows="2"<?= abdo_article_inv($errors, 'chapeau') ?>><?= $v('chapeau') ?></textarea><?= abdo_article_field_error($errors, 'chapeau') ?></div>

    <div class="full"><label for="contenu">Contenu</label>
      <textarea id="contenu" name="contenu" rows="8"<?= abdo_article_inv($errors, 'contenu') ?>><?= $v('contenu') ?></textarea><?= abdo_article_field_error($errors, 'contenu') ?>
      <div class="hint">Une section par ligne : <code>Titre | texte</code>. Ajoutez <code>- élément</code> pour une liste ou <code>&gt; texte</code> pour un encadré « À retenir » juste après la section.</div></div>

    <div><label for="statut">Statut</label>
      <select id="statut" name="statut"<?= abdo_article_inv($errors, 'statut') ?>>
        <option value="pub"<?= abdo_article_sel($article['statut'] ?? 'pub', 'pub') ?>>Publié</option>
        <option value="draft"<?= abdo_article_sel($article['statut'] ?? 'pub', 'draft') ?>>Brouillon</option>
      </select><?= abdo_article_field_error($errors, 'statut') ?></div>

    <div class="full" style="display:flex;gap:10px">
      <button class="btn" type="submit">Enregistrer</button>
      <a class="btn ghost" href="<?= abdo_article_url('admin/articles') ?>">Annuler</a>
    </div>
  </form>
</section>

<script>
document.getElementById('image').addEventListener('change', e => {
  const f = e.target.files[0], p = document.getElementById('preview');
  if (f) { p.src = URL.createObjectURL(f); p.style.display = 'block'; }
});
</script>
