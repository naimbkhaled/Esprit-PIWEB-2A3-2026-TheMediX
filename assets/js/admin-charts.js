// THE MEDIX — Admin Dashboard SVG Charts (d'après chart/chart.js)
(function () {
  var DATA = window.ADMIN_CHART_DATA;
  if (!DATA) return;

  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (m) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
    });
  };

  function renderRing(el, pct, label) {
    if (!el) return;
    el.innerHTML =
      '<svg viewBox="0 0 36 36" class="ringsvg">' +
      '<circle class="rt" cx="18" cy="18" r="15.9155"/>' +
      '<circle class="rf" cx="18" cy="18" r="15.9155" stroke-dasharray="' + pct + ' 100" transform="rotate(-90 18 18)"/>' +
      '<text x="18" y="' + (label ? 18 : 20.4) + '" text-anchor="middle" class="rn">' + pct + '%</text>' +
      (label ? '<text x="18" y="23" text-anchor="middle" class="rl">' + esc(label) + '</text>' : '') +
      '</svg>';
  }

  function renderDonut(el, parts, center) {
    if (!el) return;
    var tot = Math.max(1, parts.reduce(function (s, p) { return s + p[1]; }, 0));
    var acc = 0;
    var segs = parts.map(function (pt) {
      var l = pt[0], v = pt[1], c = pt[2];
      var p = +(v / tot * 100).toFixed(2);
      var out = '<circle cx="21" cy="21" r="15.9155" class="seg ' + c + '" stroke-dasharray="' + p + ' ' + (100 - p).toFixed(2) + '" stroke-dashoffset="' + (-acc).toFixed(2) + '" transform="rotate(-90 21 21)"><title>' + esc(l) + ' : ' + v + '</title></circle>';
      acc += p;
      return out;
    }).join('');
    el.innerHTML = '<svg viewBox="0 0 42 42" class="donut"><circle cx="21" cy="21" r="15.9155" class="seg0"/>' + segs + '<text x="21" y="22.6" text-anchor="middle" class="dn">' + center + '</text></svg>';
  }

  function renderLineChart(el, rows) {
    if (!el || !rows || !rows.length) return;
    var W = 640, H = 250, L = 34, T = 14, B = 26, pw = W - L - 12, ph = H - T - B, n = rows.length;
    var maxVal = Math.max.apply(null, [1].concat(rows.map(function (r) { return r.total; })));
    var top = Math.max(4, Math.ceil(maxVal / 4) * 4);
    var x = function (i) { return L + (n > 1 ? i * pw / (n - 1) : 0); };
    var y = function (v) { return T + ph - (v / top) * ph; };

    var path = function (k) {
      return rows.slice(1).reduce(function (d, r, idx) {
        var i = idx + 1;
        var m = ((x(i - 1) + x(i)) / 2).toFixed(1);
        return d + ' C' + m + ' ' + y(rows[i - 1][k]).toFixed(1) + ' ' + m + ' ' + y(r[k]).toFixed(1) + ' ' + x(i).toFixed(1) + ' ' + y(r[k]).toFixed(1);
      }, 'M' + x(0).toFixed(1) + ' ' + y(rows[0][k]).toFixed(1));
    };

    var grid = [0, top / 2, top].map(function (g) {
      return '<line class="grid" x1="' + L + '" x2="' + (W - 12) + '" y1="' + y(g) + '" y2="' + y(g) + '"/><text class="axis" x="' + (L - 8) + '" y="' + (y(g) + 4) + '" text-anchor="end">' + Math.round(g) + '</text>';
    }).join('');

    var area = '<path d="' + path('done') + ' L' + x(n - 1).toFixed(1) + ' ' + (T + ph) + ' L' + L + ' ' + (T + ph) + ' Z" fill="url(#ga)"/>';

    var pts = rows.map(function (r, i) {
      return '<text class="axis" x="' + x(i).toFixed(1) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(r.label) + '</text>' +
        '<circle class="pt p1" cx="' + x(i).toFixed(1) + '" cy="' + y(r.total).toFixed(1) + '" r="4"><title>' + esc(r.label) + ' · Total activités : ' + r.total + '</title></circle>' +
        '<circle class="pt p2" cx="' + x(i).toFixed(1) + '" cy="' + y(r.done).toFixed(1) + '" r="4"><title>' + esc(r.label) + ' · Publications : ' + r.done + '</title></circle>';
    }).join('');

    el.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" class="chart" role="img" aria-label="Activité par semaine">' + grid + area + '<path class="ln l1" d="' + path('total') + '"/><path class="ln l2" d="' + path('done') + '"/>' + pts + '</svg>';
  }

  function renderPillBars(el, rows) {
    if (!el || !rows || !rows.length) {
      if (el) el.innerHTML = '<p style="color:var(--mu);text-align:center;padding:2rem;">Aucune donnée disponible.</p>';
      return;
    }
    var W = 440, H = 240, T = 22, B = 30, ph = H - T - B, slot = W / Math.max(1, rows.length), bw = 30;
    var max = Math.max.apply(null, [1].concat(rows.map(function (r) { return r.total; })));
    var bars = rows.map(function (r, i) {
      var cx = slot * i + slot / 2;
      var x = (cx - bw / 2).toFixed(1);
      var ht = Math.max(6, r.total / max * ph);
      var hd = r.done ? Math.max(6, r.done / max * ph) : 0;
      var lab = r.label.slice(0, 9);
      return '<rect class="trk" x="' + x + '" y="' + T + '" width="' + bw + '" height="' + ph + '" rx="15"/>' +
        '<rect class="b1 grow" style="--i:' + i + '" x="' + x + '" y="' + (T + ph - ht).toFixed(1) + '" width="' + bw + '" height="' + ht.toFixed(1) + '" rx="15"><title>' + esc(r.label) + ' : ' + r.total + ' (Pubs + Comms)</title></rect>' +
        (hd ? '<rect class="b2 grow" style="--i:' + i + '" x="' + x + '" y="' + (T + ph - hd).toFixed(1) + '" width="' + bw + '" height="' + hd.toFixed(1) + '" rx="15"><title>' + esc(r.label) + ' : ' + r.done + ' publication(s)</title></rect>' : '') +
        '<text class="val" x="' + cx.toFixed(1) + '" y="' + (T - 7) + '" text-anchor="middle">' + r.total + '</text>' +
        '<text class="axis" x="' + cx.toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle">' + esc(lab) + '</text>';
    }).join('');
    el.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" class="chart" role="img" aria-label="Groupes les plus actifs">' + bars + '</svg>';
  }

  var s = DATA.stats || { approuve: 0, en_attente: 0, rejete: 0 };
  var total = s.approuve + s.en_attente + s.rejete;
  var pct = total ? Math.round(100 * s.approuve / total) : 0;

  renderLineChart(document.getElementById('chart-line'), DATA.weekly);
  renderRing(document.getElementById('chart-ring'), pct, 'approuvés');
  renderPillBars(document.getElementById('chart-bars'), DATA.top);
  renderDonut(
    document.getElementById('chart-donut'),
    [
      ['Approuvés', s.approuve, 'sg-ok'],
      ['En attente', s.en_attente, 'sg-p'],
      ['Rejetés/Bloqués', s.rejete, 'sg-bad']
    ],
    total
  );
})();
