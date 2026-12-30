<?php /* Variables : $a, $sections, $related */ ?>
<div class="wrap">

  <main class="article">
    <div class="breadcrumb">
      <a href="<?= abdo_article_url('articles') ?>">Articles de santé &amp; prévention</a> &nbsp;›&nbsp;
      <a href="<?= abdo_article_url('articles', ['cat' => (int)$a['category_id']]) ?>"><?= abdo_article_h($a['categorie']) ?></a>
    </div>

    <a class="category" href="<?= abdo_article_url('articles', ['cat' => (int)$a['category_id']]) ?>"><?= abdo_article_h($a['categorie']) ?></a>
    <h1><?= abdo_article_h($a['titre']) ?></h1>

    <div class="meta">
      <span><time datetime="<?= abdo_article_h($a['date_publication']) ?>"><?= abdo_article_fr_date($a['date_publication']) ?></time></span>
<?php if (!empty($a['auteur_docteur'])): ?>
      <span>Par <strong>Dr. <?= abdo_article_h($a['auteur_docteur']) ?></strong></span>
<?php endif; ?>
      <span>Source : <strong><?= abdo_article_h($a['source']) ?></strong></span>
      <span><?= abdo_article_reading_time($a) ?> min de lecture</span>
    </div>

<?php if ($a['image']): ?>
    <figure class="hero"><img src="<?= abdo_article_h(abdo_article_img_url($a['image'])) ?>" alt=""></figure>
<?php endif; ?>

    <p class="lead"><?= abdo_article_h($a['chapeau']) ?></p>

<?php foreach ($sections as $i => $s): ?>
    <section id="section-<?= $i + 1 ?>">
      <h2><?= abdo_article_h($s['titre']) ?></h2>
      <p><?= abdo_article_h($s['texte']) ?></p>
<?php if ($s['liste']): ?>
      <ul>
<?php foreach ($s['liste'] as $li): ?>
        <li><?= abdo_article_h($li) ?></li>
<?php endforeach; ?>
      </ul>
<?php endif; ?>
<?php if ($s['astuce']): ?>
      <div class="callout"><strong>À retenir :</strong> <?= abdo_article_h($s['astuce']) ?></div>
<?php endif; ?>
    </section>
<?php endforeach; ?>

    <div class="source-box">
      Source : <?= abdo_article_h($a['source']) ?> — publié le <?= abdo_article_fr_date($a['date_publication']) ?>.
      Ces informations ne remplacent pas un avis médical.
    </div>

<?php if ($related): ?>
    <h2 class="related-title">À lire aussi</h2>
    <div class="related">
<?php foreach ($related as $r): ?>
      <a class="related__card" href="<?= abdo_article_url('article', ['id' => (int)$r['id']]) ?>">
        <span class="related__emoji"><?= abdo_article_cat_emoji($r['categorie']) ?></span>
        <span class="related__cat"><?= abdo_article_h($r['categorie']) ?></span>
        <strong><?= abdo_article_h($r['titre']) ?></strong>
      </a>
<?php endforeach; ?>
    </div>
<?php endif; ?>

    <p><a href="<?= abdo_article_url('articles') ?>">← Retour à tous les articles</a></p>
  </main>

  <aside class="toc" aria-label="Sommaire">
    <h2 class="toc__title">Dans cet article</h2>
    <ol>
<?php foreach ($sections as $i => $s): ?>
      <li><a href="#section-<?= $i + 1 ?>"><?= abdo_article_h($s['titre']) ?></a></li>
<?php endforeach; ?>
    </ol>
    <div class="toc-card">
      <p>Besoin d'un avis personnalisé ? Prenez rendez-vous avec un médecin.</p>
      <?php
      $rdvRole = class_exists('MergedAuth') ? MergedAuth::role() : '';
      $rdvHref = match ($rdvRole) {
        'admin' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=index',
        'doctor' => 'index.php?page=mezen_rendez_vous&controller=doctordashboard&action=index',
        default => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=patientCreateForm',
      };
      ?>
      <a class="btn" href="<?= $rdvHref ?>">Prendre rendez-vous</a>
    </div>
  </aside>

</div>
