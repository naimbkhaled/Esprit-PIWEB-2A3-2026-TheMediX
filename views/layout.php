<?php
require_once __DIR__ . '/partials/ui.php'; require_once __DIR__ . '/partials/charts.php';
$nav = ['doctor' => [['overview', 'grid', 'Aperçu'], ['carnets', 'book', 'Carnets'], ['vaccinations', 'syringe', 'Vaccinations']],
        'admin' => [['overview', 'chart', 'Statistiques'], ['vaccinations', 'syringe', 'Vaccinations'], ['carnets', 'book', 'Carnets']],
        'patient' => [['carnet', 'shield', 'Mon carnet']]];
$spaces = ['doctor' => ['stetho', 'Médecin'], 'patient' => ['user', 'Patient'], 'admin' => ['chart', 'Admin']];
$who = ['doctor' => ['Dr. Ben Salah', 'Médecin'], 'admin' => ['Administrateur', 'Admin'], 'patient' => [isset($row) && $row ? $row['prenom'] . ' ' . $row['nom'] : 'Patient', 'Patient']][$space];
$title = $title ?? 'Nébula Care';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= h($title) ?> · Nébula Care</title>
<script>if (localStorage.getItem('d') === '1') document.documentElement.classList.add('d')</script>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<linearGradient id="gp" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="var(--p)"/><stop offset="1" stop-color="var(--p2)"/></linearGradient>
<linearGradient id="ga" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--p)" stop-opacity=".35"/><stop offset="1" stop-color="var(--p)" stop-opacity="0"/></linearGradient>
<symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></symbol>
<symbol id="i-book" viewBox="0 0 24 24"><path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2V5z"/><path d="M4 19a2 2 0 012-2h13"/></symbol>
<symbol id="i-syringe" viewBox="0 0 24 24"><path d="m18 2 4 4M17 7l3-3M19 9 8.7 19.3c-1 1-2.5 1-3.4 0l-.6-.6c-1-1-1-2.5 0-3.4L15 5M9 11l4 4M5 19l-3 3M14 4l6 6"/></symbol>
<symbol id="i-chart" viewBox="0 0 24 24"><path d="M3 3v18h18M8 17V9M13 17V5M18 17v-6"/></symbol>
<symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></symbol>
<symbol id="i-edit" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16v4zM13 7l4 4"/></symbol>
<symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0112 0c0 7 3 8 3 8H3s3-1 3-8M10 21a2 2 0 004 0"/></symbol>
<symbol id="i-trash" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></symbol>
<symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5"/></symbol>
<symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 13A9 9 0 1111 3a7 7 0 0010 10z"/></symbol>
<symbol id="i-print" viewBox="0 0 24 24"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M7 14h10v7H7z"/></symbol>
<symbol id="i-wand" viewBox="0 0 24 24"><path d="M12 3l2 5 5 2-5 2-2 5-2-5-5-2 5-2zM19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></symbol>
<symbol id="i-clip" viewBox="0 0 24 24"><path d="M21 11l-9 9a5 5 0 01-7-7l9-9a3.5 3.5 0 015 5l-9 9a2 2 0 01-3-3l8-8"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></symbol>
<symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3l10 18H2L12 3zM12 10v5M12 18v.5"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
<symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6M16 4.5a3.5 3.5 0 010 7M18 14.5c2.5.6 4 2.6 4 5.5"/></symbol>
<symbol id="i-stetho" viewBox="0 0 24 24"><path d="M6 3v6a4 4 0 008 0V3M10 13v2a5 5 0 0010 0v-1"/><circle cx="20" cy="12" r="2"/></symbol>
<symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="5" width="16" height="16" rx="2"/><path d="M3 10h16M8 3v4M14 3v4"/></symbol>
<symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
</defs></svg>

<div class="shell">
<aside class="side">
    <a class="brand" href="index.php"><span class="logo"><?= icon('syringe') ?></span>Nébula<small>Care</small></a>
    <nav class="nav">
        <?php foreach ($nav[$space] as [$p, $ic, $lab]): $on = $page === $p || ($p === 'carnets' && $page === 'carnet' && $space === 'doctor'); ?>
            <a href="index.php?space=<?= $space ?>&amp;page=<?= $p ?>" class="<?= $on ? 'on' : '' ?>"><?= icon($ic) ?><span><?= $lab ?></span></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($space !== 'patient'): ?>
    <div class="side-card">
        <b><?= $kpi['retard'] ?></b><span>vaccinations en retard</span>
        <small><?= $kpi['relances'] ?> rappel<?= $kpi['relances'] > 1 ? 's' : '' ?> envoyé<?= $kpi['relances'] > 1 ? 's' : '' ?></small>
        <a class="btn pri sm" href="index.php?space=<?= $space ?>&amp;page=vaccinations&amp;statut=retard">Voir les retards <?= icon('arrow') ?></a>
    </div>
    <?php endif; ?>
</aside>

<div class="wrap">
<header class="top">
    <h1><?= h($title) ?></h1>
    <?php if ($space !== 'patient'): ?>
    <form class="search" method="get" action="index.php"><?= icon('search') ?>
        <input type="hidden" name="space" value="<?= $space ?>"><input type="hidden" name="page" value="<?= $page === 'vaccinations' ? 'vaccinations' : 'carnets' ?>">
        <input type="text" name="q" placeholder="Rechercher un patient ou un vaccin…" value="<?= h($q) ?>">
    </form>
    <?php else: ?>
    <form class="pick" method="get" action="index.php"><input type="hidden" name="space" value="patient"><label>Voir en tant que</label>
        <select name="pid" data-autosubmit><?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>" <?= $p['id'] == ($pid ?? 0) ? 'selected' : '' ?>><?= h($p['prenom'] . ' ' . $p['nom']) ?></option><?php endforeach; ?></select></form>
    <?php endif; ?>
    <div class="seg" role="tablist"><?php foreach ($spaces as $k => [$ic, $lab]): ?>
        <a href="index.php?space=<?= $k ?>" class="<?= $space === $k ? 'on' : '' ?>"><?= icon($ic) ?><span><?= $lab ?></span></a><?php endforeach; ?></div>
    <button class="ib" id="theme" title="Mode clair / sombre" aria-label="Mode clair / sombre"><?= icon('moon', 'm') ?><?= icon('sun', 's') ?></button>
    <?php if ($space === 'doctor'): ?><button class="btn pri" data-open="dlg-carnet"><?= icon('plus') ?><span>Nouveau carnet</span></button><?php endif; ?>
    <span class="me"><?= av($who[0]) ?><span><b><?= h($who[0]) ?></b><small><?= $who[1] ?></small></span></span>
</header>
<main class="pg">
<?= $content ?>
</main>
</div>
</div>

<?php if ($space === 'doctor') require __DIR__ . '/partials/dialogs.php'; ?>
<div id="flash-data" data-ok="<?= h($_SESSION['flash'] ?? '') ?>" data-err="<?= h($_SESSION['flash_err'] ?? '') ?>" hidden></div>
<?php unset($_SESSION['flash'], $_SESSION['flash_err']); ?>
<script src="node_modules/sweetalert2/dist/sweetalert2.all.min.js?v=<?= filemtime(__DIR__ . '/../node_modules/sweetalert2/dist/sweetalert2.all.min.js') ?>"></script>
<script src="assets/app.js?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
