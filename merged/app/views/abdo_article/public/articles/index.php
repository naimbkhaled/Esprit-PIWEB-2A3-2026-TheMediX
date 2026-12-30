<?php
/* Variables : $list, $cats, $catId, $q, $tri */
$catName = '';
foreach ($cats as $c) if ((int)$c['id'] === $catId) $catName = $c['nom'];

// Construit une URL en conservant les filtres actuels
$link = function (array $over = []) use ($catId, $q, $tri) {
  $p = array_filter(array_merge(['cat' => $catId ?: '', 'q' => $q, 'tri' => $tri === 'recents' ? '' : $tri], $over), fn($v) => $v !== '' && $v !== 0);
  return abdo_article_url('articles', $p);
};
?>
<div class="feed-wrap">

  <main>
    <div class="feed-head">
      <h1>Articles de santé &amp; prévention</h1>
      <p><?= count($list) ?> article<?= count($list) > 1 ? 's' : '' ?><?= $catName ? ' dans « ' . abdo_article_h($catName) . ' »' : '' ?></p>
    </div>

    <form class="feed-search" method="get" action="<?= abdo_article_base_url() ?>/index.php">
      <input type="hidden" name="page" value="abdo_article">
      <input type="hidden" name="controller" value="article">
      <input type="hidden" name="action" value="index">
      <?php if ($catId): ?><input type="hidden" name="cat" value="<?= (int)$catId ?>"><?php endif; ?>
      <?php if ($tri !== 'recents'): ?><input type="hidden" name="tri" value="<?= abdo_article_h($tri) ?>"><?php endif; ?>
      <input type="search" name="q" value="<?= abdo_article_h($q) ?>" placeholder="Rechercher un article…" aria-label="Rechercher" maxlength="100">
      <button class="btn" type="submit">Rechercher</button>
    </form>

    <div class="feed-sort">
      <a href="<?= $link(['tri' => '']) ?>"           class="<?= $tri === 'recents' ? 'on' : '' ?>">🕒 Récents</a>
      <a href="<?= $link(['tri' => 'populaires']) ?>" class="<?= $tri === 'populaires' ? 'on' : '' ?>">🔥 Populaires</a>
    </div>

<?php if (!$list): ?>
    <div class="empty">Aucun article ne correspond à votre recherche. <a href="<?= abdo_article_url('articles') ?>">Tout afficher</a></div>
<?php endif; ?>

<?php foreach ($list as $a): ?>
    <article class="post" data-id="<?= (int)$a['id'] ?>" data-votes="<?= (int)$a['votes'] ?>">
      <div class="vote">
        <button type="button" class="vote__btn" aria-label="Voter pour cet article" aria-pressed="false">▲</button>
        <span class="vote__count"><?= (int)$a['votes'] ?></span>
      </div>
      <div class="post__body">
        <div class="post__meta">
          <a class="chip chip--sm" href="<?= $link(['cat' => (int)$a['category_id']]) ?>"><?= abdo_article_h($a['categorie']) ?></a>
          <span><?= abdo_article_h($a['source']) ?></span><span>·</span>
          <time datetime="<?= abdo_article_h($a['date_publication']) ?>"><?= abdo_article_fr_date($a['date_publication']) ?></time><span>·</span>
          <span><?= abdo_article_reading_time($a) ?> min de lecture</span>
        </div>
        <h2 class="post__title"><a href="<?= abdo_article_url('article', ['id' => (int)$a['id']]) ?>"><?= abdo_article_h($a['titre']) ?></a></h2>
        <p class="post__excerpt"><?= abdo_article_h($a['chapeau']) ?></p>
      </div>
      <div class="post__thumb" aria-hidden="true">
        <?php if ($a['image']): ?><img src="<?= abdo_article_h(abdo_article_img_url($a['image'])) ?>" alt=""><?php else: ?><span><?= abdo_article_cat_emoji($a['categorie']) ?></span><?php endif; ?>
      </div>
    </article>
<?php endforeach; ?>
  </main>

  <aside class="feed-side">
    <div class="side-box">
      <h3>Catégories</h3>
      <div class="chips">
        <a class="chip <?= !$catId ? 'on' : '' ?>" href="<?= $link(['cat' => '']) ?>">Toutes</a>
<?php foreach ($cats as $c): ?>
        <a class="chip <?= $catId === (int)$c['id'] ? 'on' : '' ?>" href="<?= $link(['cat' => (int)$c['id']]) ?>"><?= abdo_article_cat_emoji($c['nom']) ?> <?= abdo_article_h($c['nom']) ?></a>
<?php endforeach; ?>
      </div>
    </div>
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

<script>
/* Votes : stockés dans le navigateur (démo). */
const KEY = 'medix_votes';
let voted = {};
try { voted = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}
document.querySelectorAll('.post').forEach(post => {
  const id = post.dataset.id, base = +post.dataset.votes;
  const btn = post.querySelector('.vote__btn'), out = post.querySelector('.vote__count');
  const paint = () => {
    const on = !!voted[id];
    btn.classList.toggle('on', on);
    btn.setAttribute('aria-pressed', on);
    out.textContent = base + (on ? 1 : 0);
  };
  btn.addEventListener('click', () => {
    voted[id] = !voted[id];
    try { localStorage.setItem(KEY, JSON.stringify(voted)); } catch (e) {}
    paint();
  });
  paint();
});
</script>
