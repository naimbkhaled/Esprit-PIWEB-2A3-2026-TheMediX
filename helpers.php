<?php
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function url(string $page, array $p = []): string { return 'index.php?' . http_build_query(['page' => $page] + $p); }

function statut_badge(string $s): string
{
    $m = [
        'en_attente' => ['en attente', 'bg-warning text-dark'],
        'approuve'   => ['approuvé', 'bg-success'],
        'rejete'     => ['rejeté', 'bg-danger'],
        'accepte'    => ['accepté', 'bg-success'],
        'refuse'     => ['refusé', 'bg-secondary']
    ];
    [$l, $c] = $m[$s] ?? [$s, 'bg-secondary'];
    return '<span class="badge ' . $c . '">' . e($l) . '</span>';
}

function categorie_badge(string $c): string
{
    $colors = [
        'Diabète'     => 'bg-primary',
        'Nutrition'   => 'bg-success',
        'Sport'       => 'bg-info text-dark',
        'Bien-être'   => 'bg-warning text-dark',
        'Prévention'  => 'bg-secondary',
        'Autre'       => 'bg-dark'
    ];
    $cls = $colors[$c] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . e($c) . '</span>';
}

function type_badge(string $t): string
{
    $types = [
        'question'   => ['<i class="bi bi-question-circle"></i> Question', 'bg-info text-dark'],
        'experience' => ['<i class="bi bi-person-lines-fill"></i> Expérience', 'bg-primary'],
        'conseil'    => ['<i class="bi bi-lightbulb"></i> Conseil', 'bg-success']
    ];
    [$label, $cls] = $types[$t] ?? [ucfirst($t), 'bg-secondary'];
    return '<span class="badge ' . $cls . '">' . $label . '</span>';
}

function statut_options(string $sel): string
{
    $o = ['' => 'Tous les statuts', 'approuve' => 'approuvé', 'en_attente' => 'en attente', 'rejete' => 'rejeté'];
    $h = '';
    foreach ($o as $v => $l) { $h .= '<option value="' . $v . '"' . ($v === $sel ? ' selected' : '') . '>' . $l . '</option>'; }
    return $h;
}

function champ(string $id, string $label, string $kind, array $old, array $errors, string $placeholder = ''): string
{
    $inv = isset($errors[$id]) ? ' is-invalid' : '';
    $v = e($old[$id] ?? '');
    $pl = $placeholder !== '' ? ' placeholder="' . e($placeholder) . '"' : '';
    if ($kind === 'area') { $ctl = "<textarea id=\"$id\" name=\"$id\" rows=\"4\" class=\"form-control$inv\"$pl>$v</textarea>"; }
    elseif ($kind === 'password') { $ctl = "<input id=\"$id\" name=\"$id\" type=\"password\" class=\"form-control$inv\"$pl>"; }
    else { $ctl = "<input id=\"$id\" name=\"$id\" type=\"text\" class=\"form-control$inv\" value=\"$v\"$pl>"; }
    return "<div class=\"mb-3\"><label class=\"form-label\" for=\"$id\">$label</label>$ctl<div class=\"invalid-feedback\" id=\"err-$id\">" . e($errors[$id] ?? '') . '</div></div>';
}

function pagination(int $page, int $pages, string $nom, array $params): string
{
    if ($pages <= 1) { return ''; }
    $li = function ($n, $label, $dis = false, $act = false) use ($nom, $params) {
        return '<li class="page-item' . ($dis ? ' disabled' : '') . ($act ? ' active' : '') . '"><a class="page-link" href="' . e(url($nom, $params + ['p' => $n])) . '">' . $label . '</a></li>';
    };
    $h = '<nav><ul class="pagination justify-content-center mb-0">' . $li($page - 1, 'Précédent', $page <= 1);
    for ($i = 1; $i <= $pages; $i++) { $h .= $li($i, $i, false, $i === $page); }
    return $h . $li($page + 1, 'Suivant', $page >= $pages) . '</ul></nav>';
}
