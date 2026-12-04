<?php /* Variables : $a, $sections, $related */ ?>
<div class="wrap">

  <main class="article">
    <div class="breadcrumb">
      <a href="<?= url('articles') ?>">Articles de santé &amp; prévention</a> &nbsp;›&nbsp;
      <a href="<?= url('articles', ['cat' => (int)$a['category_id']]) ?>"><?= h($a['categorie']) ?></a>
    </div>

    <a class="category" href="<?= url('articles', ['cat' => (int)$a['category_id']]) ?>"><?= h($a['categorie']) ?></a>
    <h1><?= h($a['titre']) ?></h1>

    <div class="meta">
      <span><time datetime="<?= h($a['date_publication']) ?>"><?= fr_date($a['date_publication']) ?></time></span>
<?php if (!empty($a['auteur_docteur'])): ?>
      <span>Par <strong>Dr. <?= h($a['auteur_docteur']) ?></strong></span>
<?php endif; ?>
      <span>Source : <strong><?= h($a['source']) ?></strong></span>
      <span><?= reading_time($a) ?> min de lecture</span>
    </div>

<?php if ($a['image']): ?>
    <figure class="hero"><img src="<?= h(img_url($a['image'])) ?>" alt=""></figure>
<?php endif; ?>

    <p class="lead"><?= h($a['chapeau']) ?></p>

<?php foreach ($sections as $i => $s): ?>
    <section id="section-<?= $i + 1 ?>">
      <h2><?= h($s['titre']) ?></h2>
      <p><?= h($s['texte']) ?></p>
<?php if ($s['liste']): ?>
      <ul>
<?php foreach ($s['liste'] as $li): ?>
        <li><?= h($li) ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
<?php if ($s['astuce']): ?>
      <div class="callout"><strong>À retenir :</strong> <?= h($s['astuce']) ?></div>
<?php endif; ?>
    </section>
<?php endforeach; ?>

    <div class="source-box">
      Source : <?= h($a['source']) ?> — publié le <?= fr_date($a['date_publication']) ?>.
      Ces informations ne remplacent pas un avis médical.
    </div>

<?php if ($related): ?>
    <h2 class="related-title">À lire aussi</h2>
    <div class="related">
<?php foreach ($related as $r): ?>
      <a class="related__card" href="<?= url('article', ['id' => (int)$r['id']]) ?>">
        <span class="related__emoji"><?= cat_emoji($r['categorie']) ?></span>
        <span class="related__cat"><?= h($r['categorie']) ?></span>
        <strong><?= h($r['titre']) ?></strong>
      </a>
<?php endforeach; ?>
    </div>
<?php endif; ?>

    <p><a href="<?= url('articles') ?>">← Retour à tous les articles</a></p>
  </main>

  <aside class="toc" aria-label="Sommaire">
    <h2 class="toc__title">Dans cet article</h2>
    <ol>
<?php foreach ($sections as $i => $s): ?>
      <li><a href="#section-<?= $i + 1 ?>"><?= h($s['titre']) ?></a></li>
<?php endforeach; ?>
    </ol>
    <div class="toc-card">
      <p>Besoin d'un avis personnalisé ? Prenez rendez-vous avec un médecin.</p>
      <a class="btn" href="#">Prendre rendez-vous</a>
    </div>
  </aside>

</div>
