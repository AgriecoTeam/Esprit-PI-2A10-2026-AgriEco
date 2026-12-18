(function () {
    'use strict';

    document.querySelectorAll('.ev-scroll-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var targetId = btn.getAttribute('data-scroll-target');
            var dir = parseInt(btn.getAttribute('data-scroll-dir') || '1', 10);
            var container = targetId ? document.getElementById(targetId) : null;
            if (!container) {
                return;
            }
            var step = Math.max(280, Math.floor(container.clientWidth * 0.75));
            container.scrollBy({ left: dir * step, behavior: 'smooth' });
        });
    });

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
