// Graphiques SVG basés sur chart.zip (Nébula Care)
const esc = s => String(s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

function renderRing(el, pct, label) {
  if (!el) return;
  el.innerHTML = `<svg viewBox="0 0 36 36" class="ringsvg">
    <circle class="rt" cx="18" cy="18" r="15.9155"/>
    <circle class="rf" cx="18" cy="18" r="15.9155" stroke-dasharray="${pct} 100" transform="rotate(-90 18 18)"/>
    <text x="18" y="${label ? 18 : 20.4}" text-anchor="middle" class="rn">${pct}%</text>
    ${label ? `<text x="18" y="23" text-anchor="middle" class="rl">${esc(label)}</text>` : ''}
  </svg>`;
}

function renderDonut(el, parts, center) {
  if (!el) return;
  const tot = Math.max(1, parts.reduce((s, [, v]) => s + v, 0));
  let acc = 0;
  const segs = parts.map(([l, v, c]) => {
    const p = +(v / tot * 100).toFixed(2);
    const out = `<circle cx="21" cy="21" r="15.9155" class="seg ${c}" stroke-dasharray="${p} ${(100 - p).toFixed(2)}" stroke-dashoffset="${(-acc).toFixed(2)}" transform="rotate(-90 21 21)"><title>${esc(l)} : ${v}</title></circle>`;
    acc += p;
    return out;
  }).join('');
  el.innerHTML = `<svg viewBox="0 0 42 42" class="donut"><circle cx="21" cy="21" r="15.9155" class="seg0"/>${segs}<text x="21" y="22.6" text-anchor="middle" class="dn">${esc(center)}</text></svg>`;
}

function renderLineChart(el, rows, opts = {}) {
  if (!el || !rows || !rows.length) return;
  const W = 640, H = 250, L = 38, T = 14, B = 26, pw = W - L - 12, ph = H - T - B, n = rows.length;
  const maxVal = Math.max(1, ...rows.map(r => Math.max(r.total || 0, r.done || 0)));
  const decimal = !!opts.decimal;
  const top = decimal
    ? Math.max(2, Math.ceil(maxVal * 2) / 2)
    : Math.max(4, Math.ceil(maxVal / 4) * 4);
  const x = i => L + (n > 1 ? i * pw / (n - 1) : pw / 2);
  const y = v => T + ph - (v / top) * ph;
  const path = k => rows.slice(1).reduce((d, r, idx) => {
    const i = idx + 1, m = ((x(i - 1) + x(i)) / 2).toFixed(1);
    return `${d} C${m} ${y(rows[i - 1][k]).toFixed(1)} ${m} ${y(r[k]).toFixed(1)} ${x(i).toFixed(1)} ${y(r[k]).toFixed(1)}`;
  }, `M${x(0).toFixed(1)} ${y(rows[0][k]).toFixed(1)}`);

  const fmtAxis = g => decimal ? g.toFixed(1) : Math.round(g);
  const grid = [0, top / 2, top].map(g =>
    `<line class="grid" x1="${L}" x2="${W - 12}" y1="${y(g)}" y2="${y(g)}"/><text class="axis" x="${L - 8}" y="${y(g) + 4}" text-anchor="end">${fmtAxis(g)}</text>`
  ).join('');
  const area = `<path d="${path('done')} L${x(n - 1).toFixed(1)} ${T + ph} L${x(0).toFixed(1)} ${T + ph} Z" fill="url(#ga)"/>`;
  const l1Label = opts.l1Label || 'Total';
  const l2Label = opts.l2Label || 'Dans la cible';
  const pts = rows.map((r, i) => `
    <text class="axis" x="${x(i).toFixed(1)}" y="${H - 6}" text-anchor="middle">${esc(r.label)}</text>
    <circle class="pt p1" cx="${x(i).toFixed(1)}" cy="${y(r.total).toFixed(1)}" r="4"><title>${esc(r.label)} · ${esc(l1Label)} : ${r.total}</title></circle>
    <circle class="pt p2" cx="${x(i).toFixed(1)}" cy="${y(r.done).toFixed(1)}" r="4"><title>${esc(r.label)} · ${esc(l2Label)} : ${r.done}</title></circle>
  `).join('');

  el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" class="chart" role="img" aria-label="${esc(opts.ariaLabel || 'Graphique tendance')}">${grid}${area}<path class="ln l1" d="${path('total')}"/><path class="ln l2" d="${path('done')}"/>${pts}</svg>`;
}

function renderPillBars(el, rows, opts = {}) {
  if (!el || !rows || !rows.length) return;
  const W = 440, H = 240, T = 22, B = 30, ph = H - T - B, slot = W / Math.max(1, rows.length), bw = 30;
  const max = Math.max(1, ...rows.map(r => r.total));
  const bars = rows.map((r, i) => {
    const cx = slot * i + slot / 2, x = (cx - bw / 2).toFixed(1);
    const ht = Math.max(6, r.total / max * ph), hd = r.done ? Math.max(6, r.done / max * ph) : 0;
    const lab = r.label.slice(0, 10);
    return `<rect class="trk" x="${x}" y="${T}" width="${bw}" height="${ph}" rx="15"/>
      <rect class="b1 grow" style="--i:${i}" x="${x}" y="${(T + ph - ht).toFixed(1)}" width="${bw}" height="${ht.toFixed(1)}" rx="15"><title>${esc(r.label)} : ${r.total} total</title></rect>
      ${hd ? `<rect class="b2 grow" style="--i:${i}" x="${x}" y="${(T + ph - hd).toFixed(1)}" width="${bw}" height="${hd.toFixed(1)}" rx="15"><title>${esc(r.label)} : ${r.done} dans la cible</title></rect>` : ''}
      <text class="val" x="${cx.toFixed(1)}" y="${T - 7}" text-anchor="middle">${r.total}</text>
      <text class="axis" x="${cx.toFixed(1)}" y="${H - 8}" text-anchor="middle">${esc(lab)}</text>`;
  }).join('');
  el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" class="chart" role="img" aria-label="${esc(opts.ariaLabel || 'Répartition par moment')}">${bars}</svg>`;
}
