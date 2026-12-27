(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const app = $('#app');
  const view = $('#bo-view');
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Live clock, hero date, greeting */
  function tick() {
    const d = new Date(), h = d.getHours();
    const longDate = d.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' });
    const clock = $('#clock');
    if (clock) clock.innerHTML = longDate + ' &nbsp;<b>' + d.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) + '</b>';
    const date = $('#bo-date');
    if (date) date.textContent = longDate.toUpperCase();
    const hello = $('#bo-hello');
    if (hello) hello.textContent = (h < 12 ? 'Good morning' : h < 18 ? 'Good afternoon' : 'Good evening') + ', ' + (hello.dataset.name || '');
  }
  tick();
  setInterval(tick, 30000);

  /* Cursor glow on every .card */
  document.addEventListener('pointermove', e => {
    const c = e.target.closest ? e.target.closest('.card') : null;
    if (!c) return;
    const r = c.getBoundingClientRect();
    c.style.setProperty('--mx', (e.clientX - r.left) + 'px');
    c.style.setProperty('--my', (e.clientY - r.top) + 'px');
  });

  /* Sidebar collapse (state restored by assets/js/admin-init.js) */
  const btn = $('#collapse');
  if (btn && app) {
    btn.setAttribute('aria-expanded', String(!app.classList.contains('collapsed')));
    btn.addEventListener('click', () => {
      const c = app.classList.toggle('collapsed');
      btn.setAttribute('aria-expanded', String(!c));
      try { localStorage.setItem('bo-collapsed', c ? '1' : '0'); } catch (e) { /* storage blocked */ }
    });
  }

  /* Ctrl/Cmd + K focuses the search pill */
  const q = $('#bo-q');
  document.addEventListener('keydown', e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (q) { q.focus(); q.select(); }
    }
  });
  const sb = $('#bo-focus-search');
  if (sb && q) sb.addEventListener('click', () => q.focus());

  /* Page transition: current view fades out (bo-out), next page animates in (enter) */
  if (view) setTimeout(() => view.classList.remove('enter'), 1400);
  document.addEventListener('click', e => {
    const a = e.target.closest ? e.target.closest('a.nav[href]') : null;
    if (!a || !view || reduce || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || a.classList.contains('on')) return;
    e.preventDefault();
    view.classList.remove('enter');
    view.classList.add('leaving');
    setTimeout(() => { window.location.href = a.href; }, 170);
  });
  window.addEventListener('pageshow', e => { if (e.persisted && view) view.classList.remove('leaving'); });
})();
