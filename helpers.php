<?php
function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function url(string $page, array $p = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $p);
}

function asset_v(string $relPath): string
{
    $full = __DIR__ . '/' . ltrim($relPath, '/');
    $v = is_file($full) ? filemtime($full) : time();
    return $relPath . '?v=' . $v;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (!$parts || $parts[0] === '') return 'TM';
    if (count($parts) === 1) return mb_strtoupper(mb_substr($parts[0], 0, 2));
    return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
}

function avatar_hue(string $name): int
{
    return abs(crc32($name)) % 360;
}

function statut_badge(string $s): string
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
    return '<span class="chip ' . $c . '"><i></i>' . e($l) . '</span>';
}

function categorie_badge(string $c): string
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
    return '<span class="chip ' . $cls . '"><i></i>' . e($c) . '</span>';
}

function type_badge(string $t): string
{
    $types = [
        'question'   => ['Question', 'prog'],
        'experience' => ['Expérience', 'warn'],
        'conseil'    => ['Conseil', 'fait']
    ];
    [$label, $cls] = $types[$t] ?? [ucfirst($t), ''];
    return '<span class="chip ' . $cls . '"><i></i>' . e($label) . '</span>';
}

function statut_options(string $sel, bool $includeBlocked = false): string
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
        $h .= '<option value="' . e($v) . '"' . ($v === $sel ? ' selected' : '') . '>' . e($l) . '</option>';
    }
    return $h;
}

function champ(string $id, string $label, string $kind, array $old, array $errors, string $placeholder = ''): string
{
    $inv = isset($errors[$id]) ? ' is-invalid' : '';
    $v = e($old[$id] ?? '');
    $pl = $placeholder !== '' ? ' placeholder="' . e($placeholder) . '"' : '';
    if ($kind === 'area') {
        $ctl = "<textarea id=\"$id\" name=\"$id\" rows=\"4\" class=\"f-ctrl$inv\"$pl>$v</textarea>";
    } elseif ($kind === 'password') {
        $ctl = "<input id=\"$id\" name=\"$id\" type=\"password\" class=\"f-ctrl$inv\"$pl>";
    } else {
        $ctl = "<input id=\"$id\" name=\"$id\" type=\"text\" class=\"f-ctrl$inv\" value=\"$v\"$pl>";
    }
    return "<div class=\"field\"><label class=\"f-lbl\" for=\"$id\">$label</label>$ctl<div class=\"err-msg\" id=\"err-$id\">" . e($errors[$id] ?? '') . '</div></div>';
}

function pagination(int $page, int $pages, string $nom, array $params, string $pageKey = 'p'): string
{
    if ($pages <= 1) {
        return '';
    }
    $item = function ($n, $label, $dis = false, $act = false) use ($nom, $params, $pageKey) {
        $cls = 'pg-btn' . ($dis ? ' dis' : '') . ($act ? ' on' : '');
        if ($dis) {
            return '<span class="' . $cls . '">' . $label . '</span>';
        }
        return '<a class="' . $cls . '" href="' . e(url($nom, $params + [$pageKey => $n])) . '" data-page="' . (int)$n . '">' . $label . '</a>';
    };
    $h = '<nav class="pag" aria-label="Pagination">' . $item($page - 1, '&laquo; Précédent', $page <= 1);
    for ($i = 1; $i <= $pages; $i++) {
        $h .= $item($i, (string)$i, false, $i === $page);
    }
    return $h . $item($page + 1, 'Suivant &raquo;', $page >= $pages) . '</nav>';
}
