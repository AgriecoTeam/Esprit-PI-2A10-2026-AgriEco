(() => {
  'use strict';
  const $ = s => document.querySelector(s);
  const root = $('#bo-cal');
  if (!root) return;
  const url = root.dataset.url;
  const PENDING = 'pending';
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const pad = n => String(n).padStart(2, '0');
  const key = d => d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  const same = (a, b) => a.toDateString() === b.toDateString();

  const now = new Date();
  let cy = now.getFullYear(), cm = now.getMonth(), seq = 0;

  async function load() {
    const my = ++seq;
    $('#calsub').textContent = 'Loading events…';
    try {
      const res = await fetch(`${url}&year=${cy}&month=${cm + 1}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      if (!res.ok) throw new Error(String(res.status));
      const data = await res.json();
      if (my === seq) render(data);
    } catch (e) {
      if (my === seq) $('#calsub').textContent = 'Could not load events. Please retry.';
    }
  }

  function render(D) {
    const kinds = Object.fromEntries(D.kinds.map(k => [String(k.id), k]));
    const kind = id => kinds[String(id)] || { name: 'Other', color: '#8fa89a' };

    $('#legend').innerHTML = D.kinds.map(k => `<span class="tag" style="--c:${esc(k.color)}"><i></i>${esc(k.name)}</span>`).join('');

    const first = new Date(cy, cm, 1);
    const off = (first.getDay() + 6) % 7;
    const dim = new Date(cy, cm + 1, 0).getDate();
    const total = Math.ceil((off + dim) / 7) * 7;
    let html = '';
    for (let i = 0; i < total; i++) {
      const d = new Date(cy, cm, 1 - off + i);
      const inM = d.getMonth() === cm;
      const ev = D.events[key(d)] || [];
      html += `<div class="day${inM ? '' : ' out'}${same(d, now) ? ' today' : ''}" style="--i:${i}"><span class="n">${d.getDate()}</span>` +
        ev.slice(0, 3).map(e => `<span class="ev${e.status === PENDING ? ' pending' : ''}" style="--c:${esc(kind(e.cat).color)};--i:${i}" title="${esc(e.title)} · ${esc(e.gov)}"><em>${esc(e.time)}</em>${esc(e.title)}</span>`).join('') +
        (ev.length > 3 ? `<div class="more">+${ev.length - 3} more</div>` : '') + '</div>';
    }
    $('#days').innerHTML = html;
    $('#mt').textContent = first.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
    $('#calsub').textContent = D.month_count + (D.month_count === 1 ? ' event' : ' events') + ' this month';
    $('#todayDate').textContent = now.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

    $('#todayList').innerHTML = D.today.length
      ? D.today.map(e => `<div class="row" style="--c:${esc(kind(e.cat).color)}"><span class="dot"></span><div><b>${esc(e.title)}</b><small>${esc(e.time)} · ${esc(kind(e.cat).name)}${e.gov ? ' · ' + esc(e.gov) : ''}</small></div></div>`).join('')
      : '<p class="muted">Nothing scheduled today.</p>';

    const counts = D.kinds.map(k => D.week[String(k.id)] || 0);
    const max = Math.max(...counts, 1);
    $('#bars').innerHTML = D.kinds.map((k, i) =>
      `<div class="bar" style="--c:${esc(k.color)}"><span>${esc(k.name)}</span><div><i style="width:0" data-w="${Math.round(counts[i] / max * 100)}%"></i></div><b>${counts[i]}</b></div>`).join('');
    requestAnimationFrame(() => requestAnimationFrame(() =>
      document.querySelectorAll('#bars i').forEach(i => { i.style.width = i.dataset.w; })));
  }

  $('#prev').addEventListener('click', () => { cm--; if (cm < 0) { cm = 11; cy--; } load(); });
  $('#next').addEventListener('click', () => { cm++; if (cm > 11) { cm = 0; cy++; } load(); });
  $('#todayBtn').addEventListener('click', () => { cy = now.getFullYear(); cm = now.getMonth(); load(); });
  load();
})();
