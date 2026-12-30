<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="flash <?= gabsi_community_and_forum_e($f['type']) ?>" role="alert">
    <span><?= gabsi_community_and_forum_e($f['msg']) ?></span>
    <button type="button" class="ib" style="width:1.75rem;height:1.75rem" onclick="this.closest('.flash').remove()" aria-label="Fermer">
      <svg class="ic"><use href="#i-x"/></svg>
    </button>
  </div>
<?php endif; ?>
