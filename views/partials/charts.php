<?php
/** All charts are inline SVG built in PHP: no library, works offline. */
function ring($pct, $label = '') {
    return '<svg viewBox="0 0 36 36" class="ringsvg"><circle class="rt" cx="18" cy="18" r="15.9155"/><circle class="rf" cx="18" cy="18" r="15.9155" stroke-dasharray="' . $pct . ' 100" transform="rotate(-90 18 18)"/>'
        . '<text x="18" y="' . ($label ? 18 : 20.4) . '" text-anchor="middle" class="rn">' . $pct . '%</text>' . ($label ? '<text x="18" y="23" text-anchor="middle" class="rl">' . h($label) . '</text>' : '') . '</svg>';
}
function donut($parts, $center) {
    $tot = max(1, array_sum(array_column($parts, 1))); $acc = 0;
    $o = '<svg viewBox="0 0 42 42" class="donut"><circle cx="21" cy="21" r="15.9155" class="seg0"/>';
    foreach ($parts as [$l, $v, $c]) {
        $p = round($v / $tot * 100, 2);
        $o .= '<circle cx="21" cy="21" r="15.9155" class="seg ' . $c . '" stroke-dasharray="' . $p . ' ' . round(100 - $p, 2) . '" stroke-dashoffset="' . -$acc . '" transform="rotate(-90 21 21)"><title>' . h($l) . ' : ' . $v . '</title></circle>';
        $acc += $p;
    }
    return $o . '<text x="21" y="22.6" text-anchor="middle" class="dn">' . $center . '</text></svg>';
}
function lineChart($rows) {                                    // rows: label,total,done  (two smooth lines + soft area)
    $W = 640; $H = 250; $L = 34; $T = 14; $B = 26; $pw = $W - $L - 12; $ph = $H - $T - $B; $n = count($rows);
    $max = max(1, ...array_column($rows, 'total')); $top = max(4, (int) (ceil($max / 4) * 4));
    $x = fn($i) => $L + ($n > 1 ? $i * $pw / ($n - 1) : 0); $y = fn($v) => $T + $ph - ($v / $top) * $ph;
    $path = function ($k) use ($rows, $x, $y) {
        $d = 'M' . round($x(0), 1) . ' ' . round($y($rows[0][$k]), 1);
        for ($i = 1; $i < count($rows); $i++) { $m = round(($x($i - 1) + $x($i)) / 2, 1);
            $d .= ' C' . $m . ' ' . round($y($rows[$i - 1][$k]), 1) . ' ' . $m . ' ' . round($y($rows[$i][$k]), 1) . ' ' . round($x($i), 1) . ' ' . round($y($rows[$i][$k]), 1); }
        return $d;
    };
    $o = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" class="chart" role="img" aria-label="Vaccinations par semaine">';
    foreach ([0, $top / 2, $top] as $g) $o .= '<line class="grid" x1="' . $L . '" x2="' . ($W - 12) . '" y1="' . $y($g) . '" y2="' . $y($g) . '"/><text class="axis" x="' . ($L - 8) . '" y="' . ($y($g) + 4) . '" text-anchor="end">' . round($g) . '</text>';
    $o .= '<path d="' . $path('done') . ' L' . round($x($n - 1), 1) . ' ' . ($T + $ph) . ' L' . $L . ' ' . ($T + $ph) . ' Z" fill="url(#ga)"/>';
    $o .= '<path class="ln l1" d="' . $path('total') . '"/><path class="ln l2" d="' . $path('done') . '"/>';
    foreach ($rows as $i => $r) {
        $o .= '<text class="axis" x="' . round($x($i), 1) . '" y="' . ($H - 6) . '" text-anchor="middle">' . h($r['label']) . '</text>';
        $o .= '<circle class="pt p1" cx="' . round($x($i), 1) . '" cy="' . round($y($r['total']), 1) . '" r="4"><title>' . $r['label'] . ' · planifiées : ' . $r['total'] . '</title></circle>';
        $o .= '<circle class="pt p2" cx="' . round($x($i), 1) . '" cy="' . round($y($r['done']), 1) . '" r="4"><title>' . $r['label'] . ' · effectuées : ' . $r['done'] . '</title></circle>';
    }
    return $o . '</svg>';
}
function pillBars($rows) {                                     // rows: label,total,done  (rounded pill bars)
    $W = 440; $H = 240; $T = 22; $B = 30; $ph = $H - $T - $B; $n = max(1, count($rows)); $slot = $W / $n; $bw = 30;
    $max = max(1, ...array_column($rows, 'total') ?: [1]);
    $o = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" class="chart" role="img" aria-label="Vaccins les plus fréquents">';
    foreach ($rows as $i => $r) {
        $cx = $slot * $i + $slot / 2; $x = round($cx - $bw / 2, 1); $ht = max(6, $r['total'] / $max * $ph); $hd = $r['done'] ? max(6, $r['done'] / $max * $ph) : 0;
        $o .= '<rect class="trk" x="' . $x . '" y="' . $T . '" width="' . $bw . '" height="' . $ph . '" rx="15"/>';
        $o .= '<rect class="b1 grow" style="--i:' . $i . '" x="' . $x . '" y="' . round($T + $ph - $ht, 1) . '" width="' . $bw . '" height="' . round($ht, 1) . '" rx="15"><title>' . h($r['label']) . ' : ' . $r['total'] . '</title></rect>';
        if ($hd) $o .= '<rect class="b2 grow" style="--i:' . $i . '" x="' . $x . '" y="' . round($T + $ph - $hd, 1) . '" width="' . $bw . '" height="' . round($hd, 1) . '" rx="15"/>';
        $lab = preg_match('/^.{1,9}/u', $r['label'], $m) ? $m[0] : $r['label'];
        $o .= '<text class="val" x="' . round($cx, 1) . '" y="' . ($T - 7) . '" text-anchor="middle">' . $r['total'] . '</text><text class="axis" x="' . round($cx, 1) . '" y="' . ($H - 8) . '" text-anchor="middle">' . h($lab) . '</text>';
    }
    return $o . '</svg>';
}
