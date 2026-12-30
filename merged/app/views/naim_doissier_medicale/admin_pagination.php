<?php
/** Expects: $pg (page, pages, total), $query (array of the current filters, including 'action') */
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$link = fn(int $p) => 'index.php?' . http_build_query(['page' => 'naim_doissier_medicale'] + $query + ['p' => $p]);
?>
<div class="p-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-top">
  <small class="text-muted"><?= (int) $pg['total'] ?> résultat(s) · page <?= (int) $pg['page'] ?> / <?= (int) $pg['pages'] ?></small>
  <?php if ($pg['pages'] > 1): ?>
  <ul class="pagination pagination-sm mb-0">
    <li class="page-item <?= $pg['page'] <= 1 ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= $e($link($pg['page'] - 1)) ?>">&laquo;</a></li>
    <?php for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++): ?>
      <li class="page-item <?= $i === $pg['page'] ? 'active' : '' ?>">
        <a class="page-link" href="<?= $e($link($i)) ?>"><?= $i ?></a></li>
    <?php endfor; ?>
    <li class="page-item <?= $pg['page'] >= $pg['pages'] ? 'disabled' : '' ?>">
      <a class="page-link" href="<?= $e($link($pg['page'] + 1)) ?>">&raquo;</a></li>
  </ul>
  <?php endif; ?>
</div>
