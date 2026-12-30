<?php

declare(strict_types=1);

require_once __DIR__ . '/partials/head.php';
$isNarrow = ($currentPage ?? '') === 'login';
?>
<main class="auth-wrap">
    <div class="auth-top <?= $isNarrow ? 'narrow' : '' ?>">
        <div class="auth-brand">
            <span class="rail-logo">M</span>
            <span>Medix</span>
        </div>
        <button type="button" class="ib" data-theme-toggle title="Changer de thème" aria-label="Changer de thème">
            <svg class="ic" aria-hidden="true"><use href="#ic-moon"></use></svg>
        </button>
    </div>
    <div class="auth-card <?= $isNarrow ? 'narrow' : '' ?>">
        <?php foreach (mezen_rendez_vous_getFlash() as $fl): ?>
            <div class="alert alert-<?= $fl['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
                <span><?= mezen_rendez_vous_e($fl['message']) ?></span>
            </div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
</main>
<?php require_once __DIR__ . '/partials/scripts.php'; ?>
