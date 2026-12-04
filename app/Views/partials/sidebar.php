<?php

declare(strict_types=1);

$currentPage = $currentPage ?? 'dashboard';
$role = (string) ($_SESSION['role'] ?? 'patient');
$allMenus = require __DIR__ . '/../../menus.php';
$roleMenu = $allMenus[$role] ?? [];
$dashboardPage = roleDashboardPage($role);
?>
<aside class="rail" aria-label="Navigation principale">
    <a href="<?= e(url($dashboardPage)) ?>" class="rail-logo" title="Medix - Tableau de bord" aria-label="Medix - Tableau de bord">M</a>
    <div class="rail-nav">
        <?php foreach ($roleMenu as $section): ?>
            <?php
            $sectionPages = $section['pages'] ?? [];
            $sectionActive = in_array($currentPage, $sectionPages, true) ? 'on' : '';
            ?>
            <?php if (!empty($section['page'])): ?>
                <a href="<?= e(url($section['page'])) ?>"
                   class="rail-btn <?= e(isActive($section['page'], $currentPage)) ?>"
                   title="<?= e($section['label']) ?>"
                   aria-label="<?= e($section['label']) ?>">
                    <svg class="ic" aria-hidden="true"><use href="#ic-<?= e($section['icon']) ?>"></use></svg>
                </a>
            <?php else: ?>
                <button type="button"
                        class="rail-btn <?= e($sectionActive) ?>"
                        data-section="<?= e($section['key']) ?>"
                        data-label="<?= e($section['label']) ?>"
                        aria-expanded="<?= e(groupIsExpanded($sectionPages, $currentPage)) ?>"
                        aria-controls="rail-panel"
                        title="<?= e($section['label']) ?>"
                        aria-label="<?= e($section['label']) ?>">
                    <svg class="ic" aria-hidden="true"><use href="#ic-<?= e($section['icon']) ?>"></use></svg>
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <div class="rail-bottom">
        <button type="button" class="rail-btn" data-theme-toggle title="Changer de thème" aria-label="Changer de thème">
            <svg class="ic" aria-hidden="true"><use href="#ic-moon"></use></svg>
        </button>
        <form method="post" action="<?= e(url('logout')) ?>" class="rail-logout-form">
            <?= csrfField() ?>
            <button type="submit" class="rail-btn" title="Déconnexion" aria-label="Déconnexion">
                <svg class="ic" aria-hidden="true"><use href="#ic-logout"></use></svg>
            </button>
        </form>
    </div>
</aside>

<aside class="panel" id="rail-panel" aria-hidden="true">
    <div class="panel-head">
        <span class="eyebrow" id="panel-title">Navigation</span>
        <div class="panel-actions">
            <button type="button" class="panel-icon-btn" id="panel-pin" title="Épingler le panneau" aria-label="Épingler le panneau" aria-pressed="false">
                <svg class="ic" aria-hidden="true"><use href="#ic-pin"></use></svg>
            </button>
            <button type="button" class="panel-icon-btn" id="panel-close" title="Fermer le panneau" aria-label="Fermer le panneau">
                <svg class="ic" aria-hidden="true"><use href="#ic-close"></use></svg>
            </button>
        </div>
    </div>
    <?php foreach ($roleMenu as $section): ?>
        <?php if (!empty($section['items'])): ?>
            <div class="panel-section hidden" data-section="<?= e($section['key']) ?>">
                <nav class="nav" aria-label="<?= e($section['label']) ?>">
                    <?php foreach ($section['items'] as $item): ?>
                        <?php
                        $itemPages = $item['pages'] ?? [$item['page']];
                        $itemClass = in_array($currentPage, $itemPages, true) ? 'on' : '';
                        ?>
                        <a href="<?= e(url($item['page'])) ?>" class="<?= e($itemClass) ?>">
                            <svg class="ic" aria-hidden="true"><use href="#ic-<?= e($item['icon']) ?>"></use></svg>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</aside>
