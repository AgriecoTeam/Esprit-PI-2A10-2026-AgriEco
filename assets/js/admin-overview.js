(() => {
  'use strict';
  const $ = s => document.querySelector(s);
  const dataEl = $('#bo-overview');
  if (!dataEl) return;
  const D = JSON.parse(dataEl.textContent);
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const nf = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });
  const dt = n => nf.format(Math.round(n)) + ' DT';

  const months = D.months.map(ym => {
    const [y, m] = ym.split('-').map(Number);
    return new Date(y, m - 1, 1).toLocaleDateString('en-GB', { month: 'short' });
  });
  const N = months.length;
  const X0 = 52, X1 = 690, Y0 = 14, Y1 = 206;
  const px = i => X0 + i * (X1 - X0) / (N - 1);

  function niceMax(v) {
    if (v <= 0) return 10;
    const p = Math.pow(10, Math.floor(Math.log10(v))), f = v / p;
    return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10) * p;
  }
  const tick = v => v >= 1000 ? (Math.round(v / 100) / 10) + 'k' : String(Math.round(v * 10) / 10);
  function smooth(p) {
    let d = `M${p[0][0]},${p[0][1]}`;
    for (let i = 1; i < p.length; i++) {
      const mx = (p[i - 1][0] + p[i][0]) / 2;
      d += ` C${mx},${p[i - 1][1]} ${mx},${p[i][1]} ${p[i][0]},${p[i][1]}`;
    }
    return d;
  }

  const ALL = D.filters[0];
  let key = ALL, metric = 'commission';
  const MAX = {
    commission: niceMax(Math.max(...D.series[ALL].commission, D.target)),
    tickets: niceMax(Math.max(...D.series[ALL].tickets)),
  };

  function draw() {
    const v = D.series[key][metric], max = MAX[metric], money = metric === 'commission';
    const py = n => Y1 - n / max * (Y1 - Y0);
    const pts = v.map((n, i) => [px(i), py(n)]), line = smooth(pts), last = pts[pts.length - 1];
    let g = '';
    [0, .25, .5, .75, 1].forEach(t => { g += `<text x="0" y="${py(max * t) + 4}">${tick(max * t)}</text>`; });
    months.forEach((m, i) => { g += `<text x="${px(i)}" y="232" text-anchor="middle">${esc(m)}</text>`; });
    const goal = (money && key === ALL)
      ? `<line x1="${X0}" x2="${X1}" y1="${py(D.target)}" y2="${py(D.target)}" stroke="#f0c27a" stroke-dasharray="4 4" opacity=".7"/>
         <text x="${X1}" y="${py(D.target) - 6}" text-anchor="end" style="fill:#f0c27a">Goal ${dt(D.target)}</text>` : '';
    $('#chart').innerHTML = `
      <defs><linearGradient id="boArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#52b788" stop-opacity=".35"/><stop offset="1" stop-color="#52b788" stop-opacity="0"/></linearGradient></defs>
      ${g}${goal}
      <path d="${line} L${X1},${Y1} L${X0},${Y1}Z" fill="url(#boArea)"/>
      <path class="draw" pathLength="1" d="${line}" fill="none" stroke="#52b788" stroke-width="2.5" stroke-linecap="round"/>
      <circle cx="${last[0]}" cy="${last[1]}" r="5" fill="#52b788"/>`;

    const cur = v[N - 1], prev = v[N - 2], sum = v.reduce((a, b) => a + b, 0);
    const d = prev > 0 ? (cur - prev) / prev * 100 : null;
    const el = $('#delta');
    el.textContent = d === null ? '' : (d >= 0 ? '+' : '') + Math.round(d) + '%';
    el.className = 'delta' + (d !== null && d >= 0 ? ' up' : '');
    $('#total').textContent = money ? dt(cur) : nf.format(cur);
    $('#sum').textContent = (money ? dt(sum) : nf.format(sum) + ' tickets') + ' over ' + N + ' months · ' + key;
    $('#eyebrow').textContent = money ? 'COMMISSION THIS MONTH' : 'TICKETS SOLD THIS MONTH';
  }

  D.filters.forEach((k, i) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'chip' + (i ? '' : ' on');
    b.textContent = k;
    b.addEventListener('click', () => {
      document.querySelectorAll('#chips .chip').forEach(c => c.classList.remove('on'));
      b.classList.add('on');
      key = k;
      draw();
    });
    $('#chips').appendChild(b);
  });

  document.querySelectorAll('#metric button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#metric button').forEach(x => x.classList.remove('on'));
    b.classList.add('on');
    metric = b.dataset.metric;
    draw();
  }));
  draw();

  const G = D.gauge, shown = Math.round(G.pct), arc = Math.min(100, G.pct) + ' 100';
  const fill = $('#fill'), pct = $('#pct');
  if (reduce) {
    fill.setAttribute('stroke-dasharray', arc);
    pct.textContent = shown + '%';
  } else {
    requestAnimationFrame(() => requestAnimationFrame(() => fill.setAttribute('stroke-dasharray', arc)));
    if (shown > 0) {
      let n = 0;
      const step = Math.max(1, Math.round(shown / 90));
      const t = setInterval(() => {
        n = Math.min(shown, n + step);
        pct.textContent = n + '%';
        if (n >= shown) clearInterval(t);
      }, 14);
    }
  }

  $('#kpis').innerHTML = D.kpis.map(k => {
    const mx = Math.max(...k.spark, 1);
    const p = k.spark.map((n, i) => [i * 300 / (k.spark.length - 1), 44 - n / mx * 40]);
    const bad = k.delta !== null && (k.invert ? k.delta > 0 : k.delta < 0);
    const label = k.delta === null ? '' : (k.delta >= 0 ? '+' : '') + Math.round(k.delta) + '%';
    return `<article class="card">
      <div class="kpi-h"><span class="kpi-i"><svg class="i" style="width:17px;height:17px"><use href="#${esc(k.icon)}"/></svg></span>${esc(k.title)}<span class="delta ${bad ? '' : 'up'}">${esc(label)}</span></div>
      <div class="kpi-v">${esc(k.display)}</div>
      <svg class="spark" viewBox="0 0 300 48" preserveAspectRatio="none"><path d="${smooth(p)}" fill="none" stroke="${bad ? '#ff9bb0' : '#52b788'}" stroke-width="2" vector-effect="non-scaling-stroke"/></svg>
    </article>`;
  }).join('');
})();
