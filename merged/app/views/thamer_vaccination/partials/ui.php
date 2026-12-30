<?php
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function icon($n, $c = '') { return '<svg class="ic ' . $c . '"><use href="#i-' . $n . '"/></svg>'; }
function age($d) { return date_diff(date_create($d), date_create('today'))->y; }
function fdate($d) { return date('d/m/Y', strtotime($d)); }
function csrf() { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf'] ?? '') . '">'; }
function av($name, $big = false) {
    $p = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    $a = isset($p[0]) && preg_match('/\p{L}/u', $p[0], $m1) ? $m1[0] : '?';
    $b = count($p) > 1 && preg_match('/\p{L}/u', end($p), $m2) ? $m2[0] : '';
    $i = $a . $b; $i = function_exists('mb_strtoupper') ? mb_strtoupper($i, 'UTF-8') : strtoupper($i);
    return '<span class="av' . ($big ? ' big' : '') . '" style="--h:' . (crc32((string) $name) % 360) . '">' . h($i) . '</span>';
}
function chip($s) { return '<span class="chip ' . $s . '"><i></i>' . ['fait' => 'Fait', 'prog' => 'Programmée', 'retard' => 'En retard'][$s] . '</span>'; }
/** one form block: label + input + the red message RIGHT UNDER the field */
function fld($name, $label, $input, $errs, $cls = '') {
    $e = $errs[$name] ?? '';
    return '<div class="f ' . $cls . ($e ? ' bad' : '') . '" data-f="' . $name . '"><label>' . $label . '</label>' . $input . '<small class="err">' . h($e) . '</small></div>';
}
/** icon button that POSTs one action (done / relance / del_vac ...) */
function act($do, $id, $ic, $title, $cls = '', $confirm = '') {
    global $here;
    return '<form method="post" action="' . h($here) . '" class="inline"' . ($confirm ? ' data-confirm="' . h($confirm) . '"' : '') . '>'
        . csrf() . '<input type="hidden" name="action" value="' . $do . '"><input type="hidden" name="id" value="' . (int) $id . '"><input type="hidden" name="back" value="' . h($here) . '">'
        . '<button class="ib ' . $cls . '" title="' . h($title) . '" aria-label="' . h($title) . '">' . icon($ic) . '</button></form>';
}
function kpi($ic, $label, $val, $hint = '', $cls = '') {
    return '<div class="card kpi ' . $cls . '"><span class="kic">' . icon($ic) . '</span><div><small>' . $label . '</small><b>' . $val . '</b><em>' . $hint . '</em></div></div>';
}
