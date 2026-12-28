(() => {
    'use strict';

    const dock = document.getElementById('ae-dock');
    if (!dock) return;

    const byId = (id) => document.getElementById(id);
    const items = [...dock.querySelectorAll('.ae-dock-item')];
    const tip = byId('ae-dock-tip');
    const toggleBtn = byId('ae-dock-toggle');
    const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

    const KEY = 'ae_dock_expanded';
    const MAX_SCALE = 1.54;
    const SIGMA = 105 * 0.48;
    let frame = 0;

    const isOpen = () => dock.classList.contains('is-expanded');

    const resetHover = () => {
        cancelAnimationFrame(frame);
        items.forEach((el) => el.style.setProperty('--s', '1'));
        tip.classList.remove('is-visible');
    };

    const setExpanded = (open, persist = true) => {
        dock.classList.toggle('is-expanded', open);
        toggleBtn.setAttribute('aria-expanded', String(open));
        resetHover();
        if (persist) {
            try { sessionStorage.setItem(KEY, open ? '1' : '0'); } catch (_) {}
        }
    };

    const goToSearch = () => {
        const input = document.querySelector('main input[type="search"], main input[name="search"]');
        if (!input) {
            location.href = dock.dataset.eventsUrl;
            return;
        }
        input.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
        setTimeout(() => input.focus({ preventScroll: true }), 180);
    };

    const showTip = (el, centerY) => {
        tip.replaceChildren(el.dataset.label);
        if (el.dataset.kbd) {
            const kbd = document.createElement('kbd');
            kbd.textContent = el.dataset.kbd;
            tip.append(kbd);
        }
        const rect = dock.getBoundingClientRect();
        tip.style.top = ((centerY - rect.top) / (rect.height / dock.offsetHeight || 1)) + 'px';
        tip.classList.add('is-visible');
    };

    // Restore the saved state, then enable transitions on the next frames.
    try { if (sessionStorage.getItem(KEY) === '1') setExpanded(true, false); } catch (_) {}
    requestAnimationFrame(() => requestAnimationFrame(() => dock.classList.add('is-ready')));

    toggleBtn.addEventListener('click', () => setExpanded(!isOpen()));
    byId('ae-dock-collapse').addEventListener('click', () => setExpanded(false));
    byId('ae-dock-search').addEventListener('click', goToSearch);
    byId('ae-rail-refresh').addEventListener('click', () => location.reload());

    const shareBtn = byId('ae-rail-share');
    shareBtn.addEventListener('click', () => {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(location.href).then(() => {
            shareBtn.title = 'Link copied';
            setTimeout(() => { shareBtn.title = 'Copy page link'; }, 1600);
        }).catch(() => {});
    });

    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey) || typeof e.key !== 'string') return;
        const key = e.key.toLowerCase();
        if (key === 'b') {
            e.preventDefault();
            setExpanded(!isOpen());
        } else if (key === 'k') {
            e.preventDefault();
            goToSearch();
        }
    });

    // Collapsed only: macOS-style magnification + floating label.
    dock.addEventListener('pointermove', (e) => {
        if (isOpen() || e.pointerType === 'touch') return;
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            let nearest = null;
            let nearestDist = Infinity;
            const sigma = SIGMA * (dock.getBoundingClientRect().height / dock.offsetHeight || 1);
            items.forEach((el) => {
                const r = el.getBoundingClientRect();
                const centerY = r.top + r.height / 2;
                const dist = Math.abs(e.clientY - centerY);
                if (!reduceMotion) {
                    const weight = Math.exp(-(dist * dist) / (2 * sigma * sigma));
                    el.style.setProperty('--s', (1 + (MAX_SCALE - 1) * weight).toFixed(3));
                }
                if (dist < nearestDist) {
                    nearestDist = dist;
                    nearest = { el, centerY };
                }
            });
            if (nearest && nearestDist < 48 && nearest.el.dataset.label) {
                showTip(nearest.el, nearest.centerY);
            } else {
                tip.classList.remove('is-visible');
            }
        });
    });
    dock.addEventListener('pointerleave', resetHover);
})();
