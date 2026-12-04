<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/sidebar.php';
?>
<div class="overlay"></div>
<main class="main-wrapper">
    <?php require_once __DIR__ . '/partials/header.php'; ?>
    <div class="page-body">
        <?php foreach (getFlash() as $fl): ?>
            <div class="alert alert-<?= $fl['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
                <span><?= e($fl['message']) ?></span>
            </div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
    <?php require_once __DIR__ . '/partials/footer.php'; ?>
</main>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
