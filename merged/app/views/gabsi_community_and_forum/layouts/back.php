<?php
require_once __DIR__ . '/../partials/head.php';
require_once __DIR__ . '/../partials/admin-navbar.php';
?>
<main class="pg">
  <?php require_once __DIR__ . '/../partials/flash.php'; ?>
  <?= $content ?>
</main>
<?php
require_once __DIR__ . '/../partials/modal-rejet.php';
require_once __DIR__ . '/../partials/footer.php';
require ROOT . '/app/views/shared/task-switcher.php';
require_once __DIR__ . '/../partials/scripts.php';
