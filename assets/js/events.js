(function () {
    'use strict';

    var motion = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;

    document.querySelectorAll('.ev-scroll-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var box = document.getElementById(btn.getAttribute('data-scroll-target') || '');
            if (!box) {
                return;
            }
            var dir = parseInt(btn.getAttribute('data-scroll-dir') || '1', 10);
            if (box.aeLoop) {
                box.aeLoop.go(dir);
                return;
            }
            var delta = dir * Math.max(280, Math.floor(box.clientWidth * 0.75));
            if (!motion) {
                box.scrollLeft += delta;
                return;
            }
            cancelAnimationFrame(box.aeFrame);
            var from = box.scrollLeft, start = performance.now();
            var to = Math.max(0, Math.min(box.scrollWidth - box.clientWidth, from + delta));
            box.style.scrollSnapType = 'none';
            box.aeFrame = requestAnimationFrame(function tick(now) {
                var t = Math.max(0, Math.min(1, (now - start) / 650));
                box.scrollLeft = from + (to - from) * (1 - Math.pow(1 - t, 4));
                if (t < 1) {
                    box.aeFrame = requestAnimationFrame(tick);
                } else {
                    box.style.scrollSnapType = '';
                }
            });
        });
    });

    var active = null;
    var resetTilt = function () {
        if (active) {
            active.style.removeProperty('--rx');
            active.style.removeProperty('--ry');
            active = null;
        }
    };
    document.addEventListener('pointermove', function (e) {
        var card = e.target.closest ? e.target.closest('body.front-office .card') : null;
        if (card !== active) {
            resetTilt();
            active = card;
        }
        if (!card || e.pointerType === 'touch') {
            return;
        }
        var r = card.getBoundingClientRect();
        var x = e.clientX - r.left, y = e.clientY - r.top;
        card.style.setProperty('--mx', x + 'px');
        card.style.setProperty('--my', y + 'px');
        if (motion && card.classList.contains('ev-card')) {
            var clamp = function (v) { return Math.max(-2.5, Math.min(2.5, v)); };
            card.style.setProperty('--rx', clamp((0.5 - y / r.height) * 5) + 'deg');
            card.style.setProperty('--ry', clamp((x / r.width - 0.5) * 5) + 'deg');
        }
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', resetTilt);

    // Endless featured carousel: glides one card every few seconds (same glide as the arrows),
    // pauses on hover/focus/touch, and the centre card grows.
    var LOOP_SELECTOR = '#row-featured'; // use '.ev-scroll-row' to loop every row
    var LOOP_INTERVAL = 3500;            // ms between automatic slides

    function setupLoop(box) {
        var cards = Array.prototype.slice.call(box.children);
        if (cards.length < 2) {
            return;
        }
        var gap = cards[1].offsetLeft - (cards[0].offsetLeft + cards[0].offsetWidth);
        var tail = cards[cards.length - 1];
        var setW = tail.offsetLeft + tail.offsetWidth + gap - cards[0].offsetLeft;
        var pitch = cards[1].offsetLeft - cards[0].offsetLeft;
        if (setW <= 0 || pitch <= 0) {
            return;
        }

        var clone = function (card) {
            var c = card.cloneNode(true);
            c.setAttribute('aria-hidden', 'true');
            c.setAttribute('data-clone', '');
            c.querySelectorAll('a, button').forEach(function (el) { el.tabIndex = -1; });
            return c;
        };
        var copies = Math.max(1, Math.ceil(Math.max(box.clientWidth, window.screen.width) / setW));
        var before = document.createDocumentFragment();
        var after = document.createDocumentFragment();
        for (var i = 0; i < copies; i++) {
            cards.forEach(function (c) {
                before.appendChild(clone(c));
                after.appendChild(clone(c));
            });
        }
        box.classList.add('ev-loop');
        box.style.position = 'relative';
        box.insertBefore(before, box.firstChild);
        box.appendChild(after);

        var items = Array.prototype.slice.call(box.children);
        var lefts = items.map(function (el) { return el.offsetLeft; });
        var widths = items.map(function (el) { return el.offsetWidth; });
        var base = Math.round(cards[0].offsetLeft + cards[0].offsetWidth / 2 - box.clientWidth / 2);
        var pos = base, seen = 0, anim = null, hover = false, focused = false, visible = true;
        var nextAt = performance.now() + LOOP_INTERVAL;

        box.scrollLeft = base;
        seen = box.scrollLeft;

        var wrap = function () {
            var shift = pos >= base + setW ? -setW : (pos < base ? setW : 0);
            if (shift === 0) {
                return false;
            }
            pos += shift;
            if (anim) {
                anim.from += shift;
                anim.to += shift;
            }
            return true;
        };

        var paint = function () {
            var mid = pos + box.clientWidth / 2;
            var reach = box.clientWidth * 0.42;
            for (var k = 0; k < items.length; k++) {
                var f = Math.max(0, 1 - Math.abs(lefts[k] + widths[k] / 2 - mid) / reach);
                items[k].style.setProperty('--f', (f * f * (3 - 2 * f)).toFixed(3));
            }
        };

        var go = function (dir) {
            anim = { from: pos, to: pos + dir * pitch, start: performance.now() };
        };

        var tick = function (now) {
            requestAnimationFrame(tick);
            if (!visible) {
                return;
            }
            if (Math.abs(box.scrollLeft - seen) > 1.5) {          // the user scrolled natively
                pos = box.scrollLeft;
                anim = null;
                nextAt = now + 3000;
                if (wrap()) {
                    box.scrollLeft = pos;
                }
            } else {
                if (anim) {
                    var t = Math.max(0, Math.min(1, (now - anim.start) / 650));
                    pos = anim.from + (anim.to - anim.from) * (1 - Math.pow(1 - t, 4));
                    if (t === 1) {
                        anim = null;
                        nextAt = now + LOOP_INTERVAL;
                    }
                } else if (now >= nextAt) {
                    if (hover || focused) {
                        nextAt = now + 500;
                    } else {
                        go(1);
                    }
                }
                wrap();
                box.scrollLeft = pos;
            }
            seen = box.scrollLeft;
            paint();
        };

        box.addEventListener('pointerenter', function (e) { hover = e.pointerType === 'mouse'; });
        box.addEventListener('pointerleave', function () {
            hover = false;
            nextAt = performance.now() + 1500;
        });
        box.addEventListener('focusin', function () { focused = true; });
        box.addEventListener('focusout', function () { focused = false; });
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                visible = entries[0].isIntersecting;
            }).observe(box);
        }

        box.aeLoop = { go: go };
        requestAnimationFrame(tick);
    }

    if (motion) {
        document.querySelectorAll(LOOP_SELECTOR).forEach(setupLoop);
    }

    if (motion && 'IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.filter(function (en) { return en.isIntersecting; }).forEach(function (en, i) {
                var card = en.target;
                io.unobserve(card);
                card.style.setProperty('--i', i);
                card.classList.replace('ae-wait', 'ae-pop');
                card.addEventListener('animationend', function done(ev) {
                    if (ev.target === card) {
                        card.classList.remove('ae-pop');
                        card.removeEventListener('animationend', done);
                    }
                });
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('.ev-card:not([data-clone])').forEach(function (card) {
            card.classList.add('ae-wait');
            io.observe(card);
        });
    }

    var isFreeCheckbox = document.getElementById('ev-is-free');
    var priceGroup = document.getElementById('ev-price-group');
    var priceInput = document.getElementById('ev-price');

    if (isFreeCheckbox && priceGroup && priceInput) {
        var syncPriceField = function () {
            var free = isFreeCheckbox.checked;
            priceGroup.classList.toggle('ev-hidden', free);
            if (free) {
                priceInput.value = '';
                priceInput.classList.remove('is-invalid');
                priceInput.removeAttribute('aria-invalid');
                var priceErr = priceGroup.querySelector('.field-error');
                if (priceErr) {
                    priceErr.textContent = '';
                }
            }
        };
        isFreeCheckbox.addEventListener('change', syncPriceField);
        syncPriceField();
    }

    var imageInput = document.getElementById('ev-image');
    var previewBox = document.getElementById('ev-preview-box');
    var previewImg = document.getElementById('ev-image-preview');

    if (imageInput && previewBox && previewImg) {
        imageInput.addEventListener('change', function () {
            var file = imageInput.files && imageInput.files[0];
            if (!file) {
                return;
            }
            var allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (allowed.indexOf(file.type) === -1 || file.size > 2097152) {
                return;
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                if (ev.target && typeof ev.target.result === 'string') {
                    previewImg.src = ev.target.result;
                    previewBox.classList.remove('ev-hidden');
                }
            };
            reader.readAsDataURL(file);
        });
    }

    document.querySelectorAll('.ev-copy-link-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var statusId = btn.getAttribute('data-copy-status-target');
            var statusEl = statusId ? document.getElementById(statusId) : null;
            var url = window.location.href;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    if (statusEl) {
                        statusEl.textContent = 'Event link copied to clipboard.';
                    }
                }).catch(function () {
                    if (statusEl) {
                        statusEl.textContent = url;
                    }
                });
            } else if (statusEl) {
                statusEl.textContent = url;
            }
        });
    });
})();
