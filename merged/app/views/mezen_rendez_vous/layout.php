<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/head.php';
?>
<div class="mx-shell">
<?php require_once __DIR__ . '/partials/sidebar.php'; ?>
<main class="main-wrapper">
    <?php require_once __DIR__ . '/partials/header.php'; ?>
    <div class="page-body">
        <?php foreach (mezen_rendez_vous_getFlash() as $fl): ?>
            <div class="alert alert-<?= $fl['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
                <span><?= mezen_rendez_vous_e($fl['message']) ?></span>
            </div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
    <?php require_once __DIR__ . '/partials/footer.php'; ?>
</main>
</div>
<?php require ROOT . '/app/views/shared/task-switcher.php'; ?>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
