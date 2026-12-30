<?php
function gabsi_community_and_forum_e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function gabsi_community_and_forum_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . gabsi_community_and_forum_e($_SESSION['csrf']) . '">';
}

function gabsi_community_and_forum_url(string $page, array $p = []): string
{
    $map = [
        'home' => ['groupe', 'home'], 'groupes' => ['groupe', 'index'], 'groupes-search' => ['groupe', 'liveSearch'],
        'groupes-export' => ['groupe', 'export'], 'groupe-form' => ['groupe', 'form'], 'groupe-save' => ['groupe', 'save'],
        'groupe-delete' => ['groupe', 'delete'], 'groupe-detail' => ['groupe', 'detail'],
        'groupe-publications-search' => ['groupe', 'publicationsSearch'], 'users-search' => ['groupe', 'usersSearch'],
        'groupe-join' => ['groupe', 'join'], 'groupe-leave' => ['groupe', 'leave'],
        'groupe-adhesion-approve' => ['groupe', 'approveAdhesion'], 'groupe-adhesion-reject' => ['groupe', 'rejectAdhesion'],
        'groupe-invite' => ['groupe', 'invite'], 'publication-form' => ['publication', 'form'],
        'publication-save' => ['publication', 'save'], 'publication-delete' => ['publication', 'delete'],
        'publication-detail' => ['publication', 'detail'], 'publication-like' => ['publication', 'toggleLike'],
        'publication-report' => ['publication', 'report'], 'commentaire-save' => ['commentaire', 'save'],
        'commentaire-delete' => ['commentaire', 'delete'], 'commentaire-like' => ['commentaire', 'toggleLike'],
        'commentaire-report' => ['commentaire', 'report'], 'admin-login' => ['admin', 'login'],
        'admin-logout' => ['admin', 'logout'], 'admin-dashboard' => ['admin', 'dashboard'],
        'admin-groupes' => ['admin', 'index'], 'admin-groupes-search' => ['admin', 'groupesSearch'],
        'admin-groupes-export' => ['admin', 'exportGroupes'], 'admin-groupe-detail' => ['admin', 'groupeDetail'],
        'admin-groupe-pubs-search' => ['admin', 'groupePubsSearch'], 'admin-approve' => ['admin', 'approveGroup'],
        'admin-reject' => ['admin', 'rejectGroup'], 'admin-block' => ['admin', 'blockGroup'],
        'admin-group-delete' => ['admin', 'deleteGroup'], 'admin-publications' => ['admin', 'publications'],
        'admin-publications-search' => ['admin', 'publicationsSearch'], 'admin-publications-export' => ['admin', 'exportPublications'],
        'admin-publication-detail' => ['admin', 'publicationDetail'], 'admin-pub-hide' => ['admin', 'toggleHidePub'],
        'admin-pub-delete' => ['admin', 'deletePub'], 'admin-comm-hide' => ['admin', 'toggleHideComm'],
        'admin-comm-delete' => ['admin', 'deleteComm'], 'admin-commentaires-export' => ['admin', 'exportCommentaires'],
        'admin-signalements' => ['admin', 'signalements'], 'admin-report-pub-resolve' => ['admin', 'resolvePubReport'],
        'admin-report-comm-resolve' => ['admin', 'resolveCommReport'],
    ];
    [$controller, $action] = $map[$page] ?? ['groupe', 'index'];
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $query = ['page' => 'gabsi_community_and_forum', 'controller' => $controller, 'action' => $action] + $p;
    return $base . '/index.php?' . http_build_query($query);
}

function gabsi_community_and_forum_asset_v(string $relPath): string
{
    if (str_starts_with($relPath, 'assets/css/')) {
        $mapped = '/css/gabsi_community_and_forum/' . substr($relPath, strlen('assets/css/'));
    } elseif (str_starts_with($relPath, 'assets/js/')) {
        $mapped = '/js/gabsi_community_and_forum/' . substr($relPath, strlen('assets/js/'));
    } else {
        $mapped = str_replace('/css/naim_doissier_medicale/', '/css/gabsi_community_and_forum/', $relPath);
        $mapped = str_replace('/js/naim_doissier_medicale/', '/js/gabsi_community_and_forum/', $mapped);
    }
    $full = PUBLIC_PATH . $mapped;
    $v = is_file($full) ? filemtime($full) : time();
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $base . $mapped . '?v=' . $v;
}

function gabsi_community_and_forum_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts || $parts[0] === '') return 'TM';
    if (count($parts) === 1) return mb_strtoupper(mb_substr($parts[0], 0, 2));
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
}

function gabsi_community_and_forum_avatar_hue(string $name): int
{
    return abs(crc32($name)) % 360;
}

function gabsi_community_and_forum_statut_badge(string $s): string
{
    $m = [
        'en_attente' => ['En attente', 'warn'],
        'approuve'   => ['Approuvé', 'fait'],
        'rejete'     => ['Rejeté', 'retard'],
        'bloque'     => ['Bloqué', 'retard'],
        'accepte'    => ['Accepté', 'fait'],
        'refuse'     => ['Refusé', 'retard'],
        'publiee'    => ['Publiée', 'fait'],
        'masquee'    => ['Masquée', 'warn'],
        'signalee'   => ['Signalée', 'retard'],
        'publie'     => ['Publié', 'fait'],
        'masque'     => ['Masqué', 'warn'],
        'signale'    => ['Signalé', 'retard'],
        'traite'     => ['Traité', 'fait']
    ];
    [$l, $c] = $m[$s] ?? [$s, 'prog'];
    return '<span class="chip ' . $c . '"><i></i>' . gabsi_community_and_forum_e($l) . '</span>';
}

function gabsi_community_and_forum_categorie_badge(string $c): string
{
    $colors = [
        'Diabète'    => 'prog',
        'Nutrition'  => 'fait',
        'Sport'      => 'prog',
        'Bien-être'  => 'warn',
        'Prévention' => 'fait',
        'Autre'      => ''
    ];
    $cls = $colors[$c] ?? 'prog';
    return '<span class="chip ' . $cls . '"><i></i>' . gabsi_community_and_forum_e($c) . '</span>';
}

function gabsi_community_and_forum_type_badge(string $t): string
{
    $types = [
        'question'   => ['Question', 'prog'],
        'experience' => ['Expérience', 'warn'],
        'conseil'    => ['Conseil', 'fait']
    ];
    [$label, $cls] = $types[$t] ?? [ucfirst($t), ''];
    return '<span class="chip ' . $cls . '"><i></i>' . gabsi_community_and_forum_e($label) . '</span>';
}

function gabsi_community_and_forum_statut_options(string $sel, bool $includeBlocked = false): string
{
    $o = [
        ''           => 'Tous les statuts',
        'approuve'   => 'Approuvé',
        'en_attente' => 'En attente',
        'rejete'     => 'Rejeté'
    ];
    if ($includeBlocked) {
        $o['bloque'] = 'Bloqué';
    }
    $h = '';
    foreach ($o as $v => $l) {
        $h .= '<option value="' . gabsi_community_and_forum_e($v) . '"' . ($v === $sel ? ' selected' : '') . '>' . gabsi_community_and_forum_e($l) . '</option>';
    }
    return $h;
}

function gabsi_community_and_forum_champ(string $id, string $label, string $kind, array $old, array $errors, string $placeholder = ''): string
{
    $inv = isset($errors[$id]) ? ' is-invalid' : '';
    $v = gabsi_community_and_forum_e($old[$id] ?? '');
    $pl = $placeholder !== '' ? ' placeholder="' . gabsi_community_and_forum_e($placeholder) . '"' : '';
    if ($kind === 'area') {
        $ctl = "<textarea id=\"$id\" name=\"$id\" rows=\"4\" class=\"f-ctrl$inv\"$pl>$v</textarea>";
    } elseif ($kind === 'password') {
        $ctl = "<input id=\"$id\" name=\"$id\" type=\"password\" class=\"f-ctrl$inv\"$pl>";
    } else {
        $ctl = "<input id=\"$id\" name=\"$id\" type=\"text\" class=\"f-ctrl$inv\" value=\"$v\"$pl>";
    }
    return "<div class=\"field\"><label class=\"f-lbl\" for=\"$id\">$label</label>$ctl<div class=\"err-msg\" id=\"err-$id\">" . gabsi_community_and_forum_e($errors[$id] ?? '') . '</div></div>';
}

function gabsi_community_and_forum_pagination(int $page, int $pages, string $nom, array $params, string $pageKey = 'p'): string
{
    if ($pages <= 1) {
        return '';
    }
    $item = function ($n, $label, $dis = false, $act = false) use ($nom, $params, $pageKey) {
        $cls = 'pg-btn' . ($dis ? ' dis' : '') . ($act ? ' on' : '');
        if ($dis) {
            return '<span class="' . $cls . '">' . $label . '</span>';
        }
        return '<a class="' . $cls . '" href="' . gabsi_community_and_forum_e(gabsi_community_and_forum_url($nom, $params + [$pageKey => $n])) . '" data-page="' . (int)$n . '">' . $label . '</a>';
    };
    $h = '<nav class="pag" aria-label="Pagination">' . $item($page - 1, '&laquo; Précédent', $page <= 1);
    for ($i = 1; $i <= $pages; $i++) {
        $h .= $item($i, (string)$i, false, $i === $page);
    }
    return $h . $item($page + 1, 'Suivant &raquo;', $page >= $pages) . '</nav>';
}
