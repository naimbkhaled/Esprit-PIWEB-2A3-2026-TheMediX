<?php

declare(strict_types=1);

$user = mezen_rendez_vous_currentUser();
$displayTitle = trim(str_replace(' - Medix', '', (string) ($title ?? 'Medix')));
?>
<header class="topbar">
    <div class="topbar-left">
        <div class="crumb">
            <span>Medix</span>
            <span>/</span>
            <span><?= mezen_rendez_vous_e($user['role_label'] ?? '') ?></span>
        </div>
        <h1 class="topbar-title"><?= mezen_rendez_vous_e($displayTitle) ?></h1>
    </div>
    <div class="topbar-right">
        <button type="button" class="ib" data-theme-toggle title="Changer de thème" aria-label="Changer de thème">
            <svg class="ic" aria-hidden="true"><use href="#ic-moon"></use></svg>
        </button>
        <?php if ($user): ?>
            <a href="<?= mezen_rendez_vous_e(mezen_rendez_vous_url('profile')) ?>" class="user-pill" title="Mon profil">
                <span class="av"><?= mezen_rendez_vous_e($user['initials']) ?></span>
                <span class="user-meta">
                    <span class="user-name"><?= mezen_rendez_vous_e($user['full_name']) ?></span>
                    <span class="user-role"><?= mezen_rendez_vous_e($user['role_label']) ?></span>
                </span>
            </a>
        <?php endif; ?>
    </div>
</header>
