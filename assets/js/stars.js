/* AgriEco galaxy: twinkling stars + shooting stars (down-left, ~40-58deg).
   Self-contained: injects its own fixed canvas behind the page content. */
(() => {
    'use strict';

    if (document.getElementById('ae-stars')) return;

    const canvas = document.createElement('canvas');
    canvas.id = 'ae-stars';
    canvas.setAttribute('aria-hidden', 'true');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;z-index:-1;pointer-events:none';
    document.body.prepend(canvas);

    const ctx = canvas.getContext('2d');
    const motionOk = matchMedia('(prefers-reduced-motion: no-preference)');

    // Tweak here
    const STAR_DENSITY = 7000;          // px² per star (lower = more stars)
    const MAX_STARS = 280;
    const MAX_COMETS = 3;               // simultaneous shooting stars
    const COMET_EVERY = [0.8, 2.6];     // seconds between shooting stars
    const COMET_ANGLE = [40, 58];       // degrees below horizontal, heading left
    const COMET_SPEED = [520, 980];     // px/s
    const COMET_TAIL = [110, 230];      // px

    const TINTS = ['255,255,255', '255,255,255', '255,255,255', '232,243,236', '149,213,178', '240,194,122'];
    const rand = (a, b) => a + Math.random() * (b - a);
    const pick = (list) => list[Math.floor(Math.random() * list.length)];

    let W = 0, H = 0, raf = 0, last = 0, untilComet = rand(0.4, 1.2);
    const stars = [];
    let comets = [];

    const makeStar = () => ({
        x: Math.random(), y: Math.random(),
        r: rand(0.4, 1.25), a: rand(0.25, 0.85),
        speed: rand(0.6, 2.4), phase: rand(0, 6.28), tint: pick(TINTS)
    });

    const spawnComet = () => {
        const angle = rand(...COMET_ANGLE) * Math.PI / 180;
        const speed = rand(...COMET_SPEED);
        const fromTop = Math.random() < 0.65;
        comets.push({
            x: fromTop ? rand(W * 0.25, W * 1.1) : W + 40,
            y: fromTop ? -40 : rand(0, H * 0.45),
            ux: -Math.cos(angle), uy: Math.sin(angle), speed,
            tail: rand(...COMET_TAIL), life: 0, ttl: rand(0.9, 1.6),
            tint: Math.random() < 0.25 ? '240,194,122' : '255,255,255'
        });
    };

    const step = (dt) => {
        untilComet -= dt;
        if (untilComet <= 0 && comets.length < MAX_COMETS) {
            spawnComet();
            untilComet = rand(...COMET_EVERY);
        }
        comets = comets.filter((c) => {
            c.life += dt;
            c.x += c.ux * c.speed * dt;
            c.y += c.uy * c.speed * dt;
            return c.life < c.ttl && c.y < H + 60 && c.x > -60;
        });
    };

    const draw = (t, animated) => {
        ctx.clearRect(0, 0, W, H);

        for (const s of stars) {
            const twinkle = animated ? 0.6 + 0.4 * Math.sin(t * s.speed + s.phase) : 1;
            ctx.fillStyle = 'rgba(' + s.tint + ',' + (s.a * twinkle).toFixed(3) + ')';
            ctx.beginPath();
            ctx.arc(s.x * W, s.y * H, s.r, 0, 6.2832);
            ctx.fill();
        }

        ctx.lineCap = 'round';
        ctx.lineWidth = 1.5;
        for (const c of comets) {
            const alpha = Math.sin(Math.PI * (c.life / c.ttl));
            const tx = c.x - c.ux * c.tail, ty = c.y - c.uy * c.tail;
            const grad = ctx.createLinearGradient(tx, ty, c.x, c.y);
            grad.addColorStop(0, 'rgba(' + c.tint + ',0)');
            grad.addColorStop(1, 'rgba(' + c.tint + ',' + (alpha * 0.9).toFixed(3) + ')');
            ctx.strokeStyle = grad;
            ctx.beginPath();
            ctx.moveTo(tx, ty);
            ctx.lineTo(c.x, c.y);
            ctx.stroke();

            ctx.fillStyle = 'rgba(' + c.tint + ',' + (alpha * 0.18).toFixed(3) + ')';
            ctx.beginPath();
            ctx.arc(c.x, c.y, 4, 0, 6.2832);
            ctx.fill();
            ctx.fillStyle = 'rgba(255,255,255,' + alpha.toFixed(3) + ')';
            ctx.beginPath();
            ctx.arc(c.x, c.y, 1.5, 0, 6.2832);
            ctx.fill();
        }
    };

    const frame = (now) => {
        const dt = Math.min((now - last) / 1000, 0.05);
        last = now;
        step(dt);
        draw(now / 1000, true);
        raf = requestAnimationFrame(frame);
    };

    const stop = () => { cancelAnimationFrame(raf); raf = 0; };

    const sync = () => {
        stop();
        comets = [];
        if (motionOk.matches && !document.hidden) {
            last = performance.now();
            raf = requestAnimationFrame(frame);
        } else {
            draw(0, false); // reduced motion / hidden tab: calm static sky
        }
    };

    const resize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        W = window.innerWidth;
        H = window.innerHeight;
        canvas.width = Math.round(W * dpr);
        canvas.height = Math.round(H * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const count = Math.min(MAX_STARS, Math.round((W * H) / STAR_DENSITY));
        while (stars.length < count) stars.push(makeStar());
        stars.length = count;
        if (!raf) draw(0, false);
    };

    let resizeTimer = 0;
    addEventListener('resize', () => {
        cancelAnimationFrame(resizeTimer);
        resizeTimer = requestAnimationFrame(resize);
    });
    document.addEventListener('visibilitychange', sync);
    motionOk.addEventListener('change', sync);

    resize();
    sync();
})();
