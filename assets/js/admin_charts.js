document.addEventListener('DOMContentLoaded', function () {
  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
    });
  };

  function readData(el) {
    return {
      labels: JSON.parse(el.dataset.labels || '[]'),
      values: JSON.parse(el.dataset.values || '[]')
    };
  }

  // ---- Anneau de progression (Ring) ----
  var ringEl = document.getElementById('chart-ring');
  if (ringEl) {
    var pct = Math.max(0, Math.min(100, Number(ringEl.dataset.pct || 0)));
    var label = ringEl.dataset.label || '';
    ringEl.innerHTML =
      '<svg viewBox="0 0 36 36" class="ringsvg">' +
        '<circle class="rt" cx="18" cy="18" r="15.9155"/>' +
        '<circle class="rf" cx="18" cy="18" r="15.9155" stroke-dasharray="' + pct + ' 100" transform="rotate(-90 18 18)"/>' +
        '<text x="18" y="' + (label ? 18 : 20.4) + '" text-anchor="middle" class="rn">' + pct + '%</text>' +
        (label ? '<text x="18" y="23" text-anchor="middle" class="rl">' + esc(label) + '</text>' : '') +
      '</svg>';
  }

  // ---- Donut (Antécédents par type) ----
  var donutEl = document.getElementById('chart-donut');
  if (donutEl) {
    var dDonut = readData(donutEl);
    var classes = JSON.parse(donutEl.dataset.classes || '[]');
    var total = dDonut.values.reduce(function (s, v) { return s + Number(v); }, 0);
    var denom = Math.max(1, total);
    var acc = 0;
    var segs = dDonut.labels.map(function (lbl, idx) {
      var val = Number(dDonut.values[idx] || 0);
      var p = +(val / denom * 100).toFixed(2);
      var cls = classes[idx] || 'sg-p';
      var out =
        '<circle cx="21" cy="21" r="15.9155" class="seg ' + esc(cls) + '" ' +
          'stroke-dasharray="' + p + ' ' + (100 - p).toFixed(2) + '" ' +
          'stroke-dashoffset="' + (-acc).toFixed(2) + '" transform="rotate(-90 21 21)">' +
          '<title>' + esc(lbl) + ' : ' + val + '</title>' +
        '</circle>';
      acc += p;
      return out;
    }).join('');
    donutEl.innerHTML =
      '<svg viewBox="0 0 42 42" class="donut" role="img" aria-label="Antécédents par type">' +
        '<circle cx="21" cy="21" r="15.9155" class="seg0"/>' +
        segs +
        '<text x="21" y="22.6" text-anchor="middle" class="dn">' + total + '</text>' +
      '</svg>';
  }

  // ---- Courbe de Bézier avec aire (Nouveaux dossiers sur 6 mois) ----
  var lineEl = document.getElementById('chart-line');
  if (lineEl) {
    var dLine = readData(lineEl);
    var rows = dLine.labels.map(function (lbl, i) {
      return { label: lbl, val: Number(dLine.values[i] || 0) };
    });
    if (rows.length > 0) {
      var W = 640, H = 240, L = 34, T = 16, B = 28, pw = W - L - 14, ph = H - T - B, n = rows.length;
      var maxVal = Math.max.apply(null, rows.map(function (r) { return r.val; }).concat([1]));
      var top = Math.max(4, Math.ceil(maxVal / 4) * 4);
      var x = function (i) { return L + (n > 1 ? i * pw / (n - 1) : pw / 2); };
      var y = function (v) { return T + ph - (v / top) * ph; };

      var path = 'M' + x(0).toFixed(1) + ' ' + y(rows[0].val).toFixed(1);
      for (var i = 1; i < n; i++) {
        var m = ((x(i - 1) + x(i)) / 2).toFixed(1);
        path += ' C' + m + ' ' + y(rows[i - 1].val).toFixed(1) + ' ' + m + ' ' + y(rows[i].val).toFixed(1) + ' ' + x(i).toFixed(1) + ' ' + y(rows[i].val).toFixed(1);
      }

      var grid = [0, top / 2, top].map(function (g) {
        return '<line class="grid" x1="' + L + '" x2="' + (W - 14) + '" y1="' + y(g) + '" y2="' + y(g) + '"/>' +
               '<text class="axis" x="' + (L - 8) + '" y="' + (y(g) + 4) + '" text-anchor="end">' + Math.round(g) + '</text>';
      }).join('');

      var area = n > 1
        ? '<path d="' + path + ' L' + x(n - 1).toFixed(1) + ' ' + (T + ph) + ' L' + x(0).toFixed(1) + ' ' + (T + ph) + ' Z" fill="url(#ga)"/>'
        : '';

      var pts = rows.map(function (r, idx) {
        return '<text class="axis" x="' + x(idx).toFixed(1) + '" y="' + (H - 6) + '" text-anchor="middle">' + esc(r.label) + '</text>' +
               '<circle class="pt p2" cx="' + x(idx).toFixed(1) + '" cy="' + y(r.val).toFixed(1) + '" r="4.2">' +
                 '<title>' + esc(r.label) + ' : ' + r.val + '</title>' +
               '</circle>';
      }).join('');

      lineEl.innerHTML =
        '<svg viewBox="0 0 ' + W + ' ' + H + '" class="chart" role="img" aria-label="Nouveaux dossiers médicaux">' +
          grid + area + '<path class="ln l2" d="' + path + '"/>' + pts +
        '</svg>';
    }
  }

  // ---- Barres pilules animées (Groupes sanguins) ----
  var barsEl = document.getElementById('chart-bars');
  if (barsEl) {
    var dBars = readData(barsEl);
    var bRows = dBars.labels.map(function (lbl, i) {
      return { label: lbl, total: Number(dBars.values[i] || 0) };
    });
    if (bRows.length > 0) {
      var BW = 460, BH = 230, BT = 24, BB = 30, bph = BH - BT - BB;
      var slot = BW / Math.max(1, bRows.length);
      var bw = Math.min(30, Math.max(18, slot * 0.52));
      var maxB = Math.max.apply(null, bRows.map(function (r) { return r.total; }).concat([1]));
      var bars = bRows.map(function (r, idx) {
        var cx = slot * idx + slot / 2;
        var bx = (cx - bw / 2).toFixed(1);
        var ht = r.total > 0 ? Math.max(8, r.total / maxB * bph) : 0;
        var rx = (bw / 2).toFixed(1);
        return '<rect class="trk" x="' + bx + '" y="' + BT + '" width="' + bw + '" height="' + bph + '" rx="' + rx + '"/>' +
               (ht ? '<rect class="b2 grow" style="--i:' + idx + '" x="' + bx + '" y="' + (BT + bph - ht).toFixed(1) + '" width="' + bw + '" height="' + ht.toFixed(1) + '" rx="' + rx + '"><title>' + esc(r.label) + ' : ' + r.total + '</title></rect>' : '') +
               '<text class="val" x="' + cx.toFixed(1) + '" y="' + (BT - 7) + '" text-anchor="middle">' + r.total + '</text>' +
               '<text class="axis" x="' + cx.toFixed(1) + '" y="' + (BH - 8) + '" text-anchor="middle">' + esc(r.label.slice(0, 6)) + '</text>';
      }).join('');
      barsEl.innerHTML = '<svg viewBox="0 0 ' + BW + ' ' + BH + '" class="chart" role="img" aria-label="Groupes sanguins">' + bars + '</svg>';
    }
  }
});
