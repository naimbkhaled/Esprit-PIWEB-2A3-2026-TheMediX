<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="flash <?= e($f['type']) ?>" role="alert">
    <span><?= e($f['msg']) ?></span>
    <button type="button" class="ib" style="width:1.75rem;height:1.75rem" onclick="this.closest('.flash').remove()" aria-label="Fermer">
      <svg class="ic"><use href="#i-x"/></svg>
    </button>
  </div>
<?php endif; ?>
