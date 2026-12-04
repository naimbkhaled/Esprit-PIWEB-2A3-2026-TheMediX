<?php
$v = fn($key) => h($article[$key] ?? '');
$image = (string)($article['image'] ?? '');
$status = in_array($article['statut'] ?? 'draft', ['draft', 'pending'], true) ? $article['statut'] : 'pending';
?>
<h1><?= $editId ? 'Modifier mon article' : 'Écrire un article' ?></h1>
<p class="sub">Les articles soumis sont relus par l'équipe MediX avant publication.</p>

<section class="card">
<?php if ($errors): ?>
  <div class="flash bad">Le formulaire contient <?= count($errors) ?> erreur<?= count($errors) > 1 ? 's' : '' ?>. Corrigez les champs signalés.</div>
<?php endif; ?>
  <form class="grid" method="post" enctype="multipart/form-data" novalidate
        action="<?= $editId ? url('doctor/articles/update') : url('doctor/articles/store') ?>">
    <?= csrf_field() ?>
<?php if ($editId): ?><input type="hidden" name="id" value="<?= (int)$editId ?>"><?php endif; ?>

    <div class="full"><label for="titre">Titre</label>
      <input id="titre" name="titre" maxlength="150" value="<?= $v('titre') ?>"<?= inv($errors, 'titre') ?>><?= field_error($errors, 'titre') ?></div>

    <div><label for="category_id">Catégorie</label>
      <select id="category_id" name="category_id"<?= inv($errors, 'category_id') ?>>
        <option value="">— Choisir une catégorie —</option>
<?php foreach ($categories as $category): ?>
        <option value="<?= (int)$category['id'] ?>"<?= sel($article['category_id'] ?? '', $category['id']) ?>><?= h($category['nom']) ?></option>
<?php endforeach; ?>
      </select><?= field_error($errors, 'category_id') ?>
      <div class="hint">Les catégories sont gérées par l'administration.</div></div>

    <div><label for="date_publication">Date de publication</label>
      <input id="date_publication" name="date_publication" type="date" value="<?= $v('date_publication') ?>"<?= inv($errors, 'date_publication') ?>><?= field_error($errors, 'date_publication') ?></div>

    <div><label for="source">Source</label>
      <input id="source" name="source" maxlength="100" value="<?= $v('source') ?>" placeholder="Organisme ou référence"<?= inv($errors, 'source') ?>><?= field_error($errors, 'source') ?></div>

    <div><label for="image">Image (JPG, PNG, WebP ou GIF — 2 Mo max)</label>
      <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif"<?= inv($errors, 'image') ?>><?= field_error($errors, 'image') ?>
      <img id="preview" class="preview" alt="Aperçu de l'image" <?= $image ? 'src="' . h(img_url($image)) . '"' : 'style="display:none"' ?>>
<?php if ($image): ?><label class="chk"><input type="checkbox" name="remove_image" value="1"> Supprimer l'image actuelle</label><?php endif; ?>
    </div>

    <div class="full"><label for="chapeau">Résumé</label>
      <textarea id="chapeau" name="chapeau" rows="2" maxlength="300"<?= inv($errors, 'chapeau') ?>><?= $v('chapeau') ?></textarea><?= field_error($errors, 'chapeau') ?></div>

    <div class="full"><label for="contenu">Contenu</label>
      <textarea id="contenu" name="contenu" rows="9" maxlength="5000"<?= inv($errors, 'contenu') ?>><?= $v('contenu') ?></textarea><?= field_error($errors, 'contenu') ?>
      <div class="hint">Une section par ligne : <code>Titre | texte</code>. Ajoutez <code>- élément</code> pour une liste ou <code>&gt; texte</code> pour un encadré « À retenir ».</div></div>

    <div><label for="statut">Action</label>
      <select id="statut" name="statut"<?= inv($errors, 'statut') ?>>
        <option value="draft"<?= sel($status, 'draft') ?>>Enregistrer comme brouillon</option>
        <option value="pending"<?= sel($status, 'pending') ?>>Soumettre pour validation</option>
      </select><?= field_error($errors, 'statut') ?></div>

    <div class="full" style="display:flex;gap:10px;flex-wrap:wrap">
      <button class="btn" type="submit">Enregistrer</button>
      <a class="btn ghost" href="<?= url('doctor/articles') ?>">Annuler</a>
    </div>
  </form>
</section>

<script>
document.getElementById('image').addEventListener('change', event => {
  const file = event.target.files[0], preview = document.getElementById('preview');
  if (file) { preview.src = URL.createObjectURL(file); preview.style.display = 'block'; }
});
</script>
