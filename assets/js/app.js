(function () {
    'use strict';

    /* Sticky navbar scroll shadow */
    var header = document.querySelector('.site-header');
    if (header) {
        var syncHeaderShadow = function () {
            header.classList.toggle('is-scrolled', window.scrollY > 8);
        };
        window.addEventListener('scroll', syncHeaderShadow, { passive: true });
        syncHeaderShadow();
    }

    /* Mobile navbar toggle */
    var navBurger = document.getElementById('ae-nav-burger');
    var navMenu = document.getElementById('ae-nav-menu');
    if (navBurger && navMenu) {
        navBurger.addEventListener('click', function () {
            var expanded = navBurger.getAttribute('aria-expanded') === 'true';
            navBurger.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            navMenu.classList.toggle('is-open', !expanded);
        });
    }

    /* Avatar dropdown */
    var avatarTrigger = document.getElementById('ae-avatar-trigger');
    var avatarMenu = document.getElementById('ae-avatar-menu');
    if (avatarTrigger && avatarMenu) {
        var closeDropdown = function (restoreFocus) {
            avatarTrigger.setAttribute('aria-expanded', 'false');
            avatarMenu.hidden = true;
            if (restoreFocus) {
                avatarTrigger.focus();
            }
        };

        avatarTrigger.addEventListener('click', function (ev) {
            ev.stopPropagation();
            var isOpen = avatarTrigger.getAttribute('aria-expanded') === 'true';
            avatarTrigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            avatarMenu.hidden = isOpen;
        });

        document.addEventListener('click', function (ev) {
            if (!avatarMenu.hidden && !avatarMenu.contains(ev.target) && !avatarTrigger.contains(ev.target)) {
                closeDropdown(false);
            }
        });

        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && !avatarMenu.hidden) {
                closeDropdown(true);
            }
        });
    }

    /* Accessible tabs with sliding indicator & URL hash persistence */
    document.querySelectorAll('[data-tabs]').forEach(function (tabRoot) {
        var tabList = tabRoot.querySelector('[role="tablist"]');
        if (!tabList) {
            return;
        }
        var tabs = Array.prototype.slice.call(tabList.querySelectorAll('[role="tab"]'));
        var indicator = tabList.querySelector('.tabs-indicator');

        var moveIndicator = function (activeTab) {
            if (!indicator || !activeTab) {
                return;
            }
            var listRect = tabList.getBoundingClientRect();
            var tabRect = activeTab.getBoundingClientRect();
            var offset = tabRect.left - listRect.left + tabList.scrollLeft;
            indicator.style.width = tabRect.width + 'px';
            indicator.style.transform = 'translateX(' + offset + 'px)';
        };

        var activateTab = function (targetTab, updateHash) {
            var targetId = targetTab.getAttribute('aria-controls');
            tabs.forEach(function (t) {
                var selected = t === targetTab;
                t.setAttribute('aria-selected', selected ? 'true' : 'false');
                t.setAttribute('tabindex', selected ? '0' : '-1');
                var panelId = t.getAttribute('aria-controls');
                var panel = panelId ? document.getElementById(panelId) : null;
                if (panel) {
                    panel.hidden = !selected;
                    if (selected) {
                        panel.classList.remove('is-active');
                        void panel.offsetWidth;
                        panel.classList.add('is-active');
                    }
                }
            });
            moveIndicator(targetTab);
            if (updateHash && targetId) {
                try {
                    history.replaceState(null, '', '#' + targetId);
                } catch (e) {
                    window.location.hash = targetId;
                }
            }
        };

        tabs.forEach(function (tab, idx) {
            tab.addEventListener('click', function () {
                activateTab(tab, true);
            });
            tab.addEventListener('keydown', function (ev) {
                var nextIdx = null;
                if (ev.key === 'ArrowRight') {
                    nextIdx = (idx + 1) % tabs.length;
                } else if (ev.key === 'ArrowLeft') {
                    nextIdx = (idx - 1 + tabs.length) % tabs.length;
                } else if (ev.key === 'Home') {
                    nextIdx = 0;
                } else if (ev.key === 'End') {
                    nextIdx = tabs.length - 1;
                }
                if (nextIdx !== null) {
                    ev.preventDefault();
                    tabs[nextIdx].focus();
                    activateTab(tabs[nextIdx], true);
                }
            });
        });

        var hash = window.location.hash ? window.location.hash.slice(1) : '';
        var initialTab = tabs.find(function (t) {
            return t.getAttribute('aria-controls') === hash;
        }) || tabs.find(function (t) {
            return t.getAttribute('aria-selected') === 'true';
        }) || tabs[0];

        if (initialTab) {
            activateTab(initialTab, false);
        }

        window.addEventListener('resize', function () {
            var current = tabs.find(function (t) {
                return t.getAttribute('aria-selected') === 'true';
            });
            if (current) {
                moveIndicator(current);
            }
        });
    });

    /* Toast notifications: auto-dismiss & close */
    document.querySelectorAll('.ae-toast').forEach(function (toast) {
        var dismiss = function () {
            if (toast.classList.contains('is-leaving')) {
                return;
            }
            toast.classList.add('is-leaving');
            window.setTimeout(function () {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 220);
        };

        var closeBtn = toast.querySelector('.ae-toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', dismiss);
        }

        window.setTimeout(dismiss, 4200);
    });

    /* Subtle scroll reveal once per element */
    var revealEls = document.querySelectorAll('[data-reveal]');
    if (revealEls.length > 0) {
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries, observer) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-revealed');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.08 });
            revealEls.forEach(function (el) {
                io.observe(el);
            });
        } else {
            revealEls.forEach(function (el) {
                el.classList.add('is-revealed');
            });
        }
    }

    /* In-page native <dialog> delete confirmation modal */
    var dialog = document.getElementById('ae-delete-modal');
    if (dialog && typeof dialog.showModal === 'function') {
        var modalForm = document.getElementById('ae-delete-modal-form');
        var modalWarning = document.getElementById('ae-delete-modal-warning');
        var modalMeta = document.getElementById('ae-delete-modal-meta');
        var modalIdInput = document.getElementById('ae-delete-modal-id');
        var modalCsrfInput = document.getElementById('ae-delete-modal-csrf');
        var modalExtraFields = document.getElementById('ae-delete-modal-extras');
        var modalCancelBtn = document.getElementById('ae-delete-modal-cancel');
        var modalCloseX = document.getElementById('ae-delete-modal-close-x');
        var modalConfirmBtn = document.getElementById('ae-delete-modal-confirm');
        var lastTrigger = null;

        var createBadgeSpan = function (text, badgeClass) {
            var span = document.createElement('span');
            span.className = 'badge ' + badgeClass;
            span.textContent = text;
            return span;
        };

        var addMetaRow = function (label, valueNode) {
            var dt = document.createElement('dt');
            dt.textContent = label;
            var dd = document.createElement('dd');
            if (typeof valueNode === 'string') {
                dd.textContent = valueNode;
            } else {
                dd.appendChild(valueNode);
            }
            modalMeta.appendChild(dt);
            modalMeta.appendChild(dd);
        };

        var openDeleteModal = function (trigger) {
            lastTrigger = trigger;
            var actionUrl = trigger.getAttribute('data-action') || '';
            var idField = trigger.getAttribute('data-id-field') || 'id';
            var itemId = trigger.getAttribute('data-id') || '';
            var itemName = trigger.getAttribute('data-name') || '';
            var itemEmail = trigger.getAttribute('data-email') || '';
            var itemRole = trigger.getAttribute('data-role') || '';
            var itemStatus = trigger.getAttribute('data-status') || '';
            var itemStatusClass = trigger.getAttribute('data-status-class') || 'badge-write';
            var itemCategory = trigger.getAttribute('data-category') || '';
            var itemDate = trigger.getAttribute('data-date') || '';
            var entityType = trigger.getAttribute('data-entity') || 'user';
            var csrf = trigger.getAttribute('data-csrf') || '';

            modalForm.setAttribute('action', actionUrl);
            modalIdInput.setAttribute('name', idField);
            modalIdInput.value = itemId;
            if (csrf) {
                modalCsrfInput.value = csrf;
            }

            if (entityType === 'user') {
                modalWarning.textContent = 'Are you sure you want to permanently delete user "' + itemName + '"? This action cannot be undone.';
            } else if (entityType === 'category') {
                modalWarning.textContent = 'Are you sure you want to permanently delete category "' + itemName + '"? This action cannot be undone.';
            } else if (entityType === 'farm') {
                modalWarning.textContent = 'Are you sure you want to permanently delete farm "' + itemName + '" and all its parcels? This action cannot be undone.';
            } else if (entityType === 'parcel') {
                modalWarning.textContent = 'Are you sure you want to permanently delete parcel "' + itemName + '"? This action cannot be undone.';
            } else if (entityType === 'post') {
                modalWarning.textContent = 'Are you sure you want to permanently delete this post? This action cannot be undone.';
            } else {
                modalWarning.textContent = 'Are you sure you want to permanently delete event "' + itemName + '"? This action cannot be undone.';
            }

            modalMeta.innerHTML = '';
            if (itemId) {
                addMetaRow('ID', '#' + itemId);
            }
            if (itemName) {
                addMetaRow(entityType === 'user' ? 'Username' : (entityType === 'post' ? 'Post' : 'Name'), itemName);
            }
            if (itemEmail) {
                addMetaRow('Email', itemEmail);
            }
            if (itemCategory) {
                addMetaRow('Category', itemCategory);
            }
            if (itemDate) {
                addMetaRow('Date', itemDate);
            }
            if (itemRole) {
                addMetaRow('Role', createBadgeSpan(itemRole, 'badge-role-' + itemRole));
            }
            if (itemStatus) {
                addMetaRow('Status', createBadgeSpan(itemStatus, itemStatusClass));
            }

            modalExtraFields.innerHTML = '';
            var extrasRaw = trigger.getAttribute('data-extras');
            if (extrasRaw) {
                try {
                    var extras = JSON.parse(extrasRaw);
                    Object.keys(extras).forEach(function (k) {
                        if (extras[k] !== '' && extras[k] !== null && extras[k] !== undefined) {
                            var inp = document.createElement('input');
                            inp.type = 'hidden';
                            inp.name = k;
                            inp.value = String(extras[k]);
                            modalExtraFields.appendChild(inp);
                        }
                    });
                } catch (e) {
                    /* ignore invalid JSON */
                }
            }

            modalConfirmBtn.disabled = false;
            modalConfirmBtn.classList.remove('is-loading');

            dialog.showModal();
            if (modalCancelBtn) {
                modalCancelBtn.focus();
            }
        };

        document.querySelectorAll('[data-delete-trigger]').forEach(function (trigger) {
            trigger.addEventListener('click', function (ev) {
                ev.preventDefault();
                openDeleteModal(trigger);
            });
        });

        if (modalCancelBtn) {
            modalCancelBtn.addEventListener('click', function () {
                dialog.close();
            });
        }

        if (modalCloseX) {
            modalCloseX.addEventListener('click', function () {
                dialog.close();
            });
        }

        dialog.addEventListener('click', function (ev) {
            if (ev.target === dialog) {
                dialog.close();
            }
        });

        dialog.addEventListener('close', function () {
            if (lastTrigger && typeof lastTrigger.focus === 'function') {
                lastTrigger.focus();
            }
            lastTrigger = null;
        });

        modalForm.addEventListener('submit', function () {
            modalConfirmBtn.disabled = true;
            modalConfirmBtn.classList.add('is-loading');
        });
    }

    /* Custom inline form validation (uses data-* attributes, ZERO native HTML5 validation) */
    var findErrorContainer = function (field) {
        var group = field.closest('.form-group, fieldset, .agri-field');
        return group ? group.querySelector('.field-error') : null;
    };

    var getFieldLabel = function (form, field) {
        if (field.getAttribute('data-label')) {
            return field.getAttribute('data-label');
        }
        if (field.id) {
            var lbl = form.querySelector('label[for="' + field.id + '"]');
            if (lbl) {
                return lbl.textContent.replace(/\(.*?\)/g, '').trim();
            }
        }
        return field.getAttribute('placeholder') || 'This field';
    };

    var setInlineError = function (field, message) {
        var errEl = findErrorContainer(field);
        if (errEl) {
            errEl.textContent = message;
        }
        if (message !== '') {
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
        } else {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        }
    };

    var validateField = function (form, field) {
        if (field.disabled || field.type === 'hidden' || field.type === 'submit' || field.type === 'button') {
            return true;
        }

        var hiddenGroup = field.closest('.ev-hidden');
        if (hiddenGroup) {
            setInlineError(field, '');
            return true;
        }

        if (field.type === 'radio') {
            var radios = form.querySelectorAll('input[type="radio"][name="' + field.name + '"]');
            var needsRadio = false;
            var anyChecked = false;
            radios.forEach(function (r) {
                if (r.getAttribute('data-required') === '1' || r.hasAttribute('required')) {
                    needsRadio = true;
                }
                if (r.checked) {
                    anyChecked = true;
                }
            });
            var errBox = findErrorContainer(field);
            if (needsRadio && !anyChecked) {
                if (errBox) {
                    errBox.textContent = 'Please select an option.';
                }
                return false;
            }
            if (errBox) {
                errBox.textContent = '';
            }
            return true;
        }

        if (field.type === 'file') {
            if (field.files && field.files.length > 0) {
                var file = field.files[0];
                var ext = file.name.split('.').pop().toLowerCase();
                var allowPdf = field.getAttribute('data-allow-pdf') === '1';
                var okExts = allowPdf ? ['jpg', 'jpeg', 'png', 'webp', 'pdf'] : ['jpg', 'jpeg', 'png', 'webp'];
                var okMimes = allowPdf
                    ? ['image/jpeg', 'image/png', 'image/webp', 'application/pdf']
                    : ['image/jpeg', 'image/png', 'image/webp'];
                var maxBytes = parseInt(field.getAttribute('data-max-bytes') || '2097152', 10);
                if (okExts.indexOf(ext) === -1 || (file.type && okMimes.indexOf(file.type) === -1)) {
                    setInlineError(field, allowPdf
                        ? 'Only JPG, JPEG, PNG, WebP and PDF files are allowed.'
                        : 'Only JPG, JPEG, PNG and WebP images are allowed.');
                    return false;
                }
                if (file.size > maxBytes) {
                    setInlineError(field, 'File must be ' + Math.round(maxBytes / 1048576) + ' MB or smaller.');
                    return false;
                }
            }
            setInlineError(field, '');
            return true;
        }

        var isPassword = field.type === 'password';
        var raw = isPassword ? field.value : field.value.trim();
        var label = getFieldLabel(form, field);
        var isRequired = field.getAttribute('data-required') === '1' || field.hasAttribute('required');
        var dataType = field.getAttribute('data-type') || field.type;

        if (field.id === 'ev-price') {
            var freeBox = form.querySelector('#ev-is-free');
            isRequired = freeBox ? !freeBox.checked : false;
        }

        if (isRequired && raw === '') {
            setInlineError(field, label + ' is required.');
            return false;
        }

        if (raw !== '') {
            if (dataType === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(raw)) {
                setInlineError(field, 'Email address is invalid.');
                return false;
            }

            if (dataType === 'tel' && (!/^[0-9+\-\s().]{6,30}$/.test(raw) || !/\d/.test(raw))) {
                setInlineError(field, 'Phone number format is invalid (6 to 30 characters).');
                return false;
            }

            var minLenAttr = field.getAttribute('data-minlen') ?? field.getAttribute('minlength');
            if (minLenAttr !== null) {
                var minLen = parseInt(minLenAttr, 10);
                if (!isNaN(minLen) && raw.length < minLen) {
                    setInlineError(field, label + ' must be at least ' + minLen + ' characters.');
                    return false;
                }
            }

            var maxLenAttr = field.getAttribute('data-maxlen') ?? field.getAttribute('maxlength');
            if (maxLenAttr !== null) {
                var maxLen = parseInt(maxLenAttr, 10);
                if (!isNaN(maxLen) && raw.length > maxLen) {
                    setInlineError(field, label + ' must be at most ' + maxLen + ' characters.');
                    return false;
                }
            }

            var patAttr = field.getAttribute('data-pattern') ?? field.getAttribute('pattern');
            if (patAttr) {
                var patRe = new RegExp('^(?:' + patAttr + ')$');
                if (!patRe.test(raw)) {
                    setInlineError(field, label + ' contains invalid characters.');
                    return false;
                }
            }

            if (dataType === 'number') {
                if (!/^-?\d+(\.\d+)?$/.test(raw)) {
                    setInlineError(field, label + ' must be a valid number.');
                    return false;
                }
                var numVal = parseFloat(raw);
                var minAttr = field.getAttribute('data-min') ?? field.getAttribute('min');
                if (minAttr !== null && numVal < parseFloat(minAttr)) {
                    setInlineError(field, label + ' must be at least ' + minAttr + '.');
                    return false;
                }
                var maxAttr = field.getAttribute('data-max') ?? field.getAttribute('max');
                if (maxAttr !== null && numVal > parseFloat(maxAttr)) {
                    setInlineError(field, label + ' must be at most ' + maxAttr + '.');
                    return false;
                }
                var stepAttr = field.getAttribute('data-step') ?? field.getAttribute('step');
                if (stepAttr === '1' && !/^-?\d+$/.test(raw)) {
                    setInlineError(field, label + ' must be a whole number.');
                    return false;
                }
            }

            if (field.id === 'ev-phone' && (!/^[0-9+\-\s().]{6,30}$/.test(raw) || !/\d/.test(raw))) {
                setInlineError(field, 'Contact phone format is invalid (6 to 30 characters).');
                return false;
            }

            if (field.id === 'ev-start' && field.getAttribute('data-future-required') === '1') {
                var startParsed = new Date(raw);
                if (!isNaN(startParsed.getTime()) && startParsed.getTime() <= Date.now()) {
                    setInlineError(field, 'Start date and time must be in the future.');
                    return false;
                }
            }

            if (field.id === 'ev-end') {
                var startEl = form.querySelector('#ev-start');
                if (startEl && startEl.value && raw < startEl.value) {
                    setInlineError(field, 'End date and time must be on or after the start date.');
                    return false;
                }
            }

            if ((field.id === 'password' && field.getAttribute('autocomplete') === 'new-password') || field.getAttribute('data-password-strength') === '1') {
                if (!/[A-Z]/.test(raw) || !/[a-z]/.test(raw) || !/[0-9]/.test(raw)) {
                    setInlineError(field, 'Password must contain an uppercase letter, a lowercase letter and a digit.');
                    return false;
                }
            }

            if (field.id === 'password_confirm') {
                var pwdEl = form.querySelector('#password');
                if (pwdEl && pwdEl.value !== raw) {
                    setInlineError(field, 'Passwords do not match.');
                    return false;
                }
            }
        }

        if (field.id === 'password_confirm') {
            var pwdMain = form.querySelector('#password');
            if (pwdMain && pwdMain.value !== '' && raw === '') {
                setInlineError(field, 'Password confirmation is required.');
                return false;
            }
        }

        setInlineError(field, '');
        return true;
    };

    document.querySelectorAll('form').forEach(function (form) {
        form.setAttribute('novalidate', '');
        var fields = Array.prototype.slice.call(form.querySelectorAll('input, select, textarea'));
        var hasValidatedFields = fields.some(function (f) {
            return findErrorContainer(f) !== null;
        });

        if (!hasValidatedFields) {
            return;
        }

        fields.forEach(function (field) {
            field.addEventListener('blur', function () {
                if (findErrorContainer(field)) {
                    validateField(form, field);
                }
            });
            field.addEventListener('input', function () {
                if (field.classList.contains('is-invalid') && findErrorContainer(field)) {
                    validateField(form, field);
                }
            });
            field.addEventListener('change', function () {
                if (findErrorContainer(field)) {
                    validateField(form, field);
                }
            });
        });

        form.addEventListener('submit', function (ev) {
            var firstInvalid = null;
            var seenRadios = {};

            fields.forEach(function (field) {
                if (!findErrorContainer(field)) {
                    return;
                }
                if (field.type === 'radio') {
                    if (seenRadios[field.name]) {
                        return;
                    }
                    seenRadios[field.name] = true;
                }
                if (!validateField(form, field) && !firstInvalid) {
                    firstInvalid = field;
                }
            });

            if (firstInvalid) {
                ev.preventDefault();
                firstInvalid.focus();
            }
        });
    });
})();
