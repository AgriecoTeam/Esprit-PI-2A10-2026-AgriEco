(function () {
    'use strict';

    const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const USERNAME_RE = /^[A-Za-z0-9_.\-]+$/;

    function showToast(message) {
        let toast = document.getElementById('agrieco-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'agrieco-toast';
            toast.className = 'agri-toast';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('visible');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(function () {
            toast.classList.remove('visible');
        }, 3200);
    }

    function clearFormErrors(form) {
        form.querySelectorAll('.js-field-error').forEach(function (el) {
            el.remove();
        });
        form.querySelectorAll('.is-invalid').forEach(function (el) {
            el.classList.remove('is-invalid');
            el.removeAttribute('aria-invalid');
        });
    }

    function clearFieldError(field) {
        if (!field) return;
        field.classList.remove('is-invalid');
        field.removeAttribute('aria-invalid');
        const group = field.closest('.form-group');
        if (group) {
            group.querySelectorAll('.js-field-error').forEach(function (el) {
                el.remove();
            });
        }
    }

    function setFieldError(field, message) {
        if (!field) return;
        field.classList.add('is-invalid');
        field.setAttribute('aria-invalid', 'true');

        const group = field.closest('.form-group');
        if (group) {
            const p = document.createElement('p');
            p.className = 'field-error js-field-error';
            p.textContent = message;
            group.appendChild(p);
        } else {
            showToast(message);
        }
    }

    function val(field) {
        return field ? String(field.value || '').trim() : '';
    }

    function rawVal(field) {
        return field ? String(field.value || '') : '';
    }

    function validateUsername(username) {
        if (username === '') {
            return 'Username is required.';
        }
        if (username.length < 3 || username.length > 50) {
            return 'Username must be between 3 and 50 characters.';
        }
        if (!USERNAME_RE.test(username)) {
            return 'Username may only contain letters, numbers, dots, hyphens, and underscores.';
        }
        return '';
    }

    function validateEmail(email) {
        if (email === '') {
            return 'Email address is required.';
        }
        if (email.length > 150 || !EMAIL_RE.test(email)) {
            return 'Please enter a valid email address (max 150 characters).';
        }
        return '';
    }

    function validatePasswordStrength(password) {
        if (password.length < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (!/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password)) {
            return 'Password must include an uppercase letter, a lowercase letter, and a digit.';
        }
        return '';
    }

    function checkField(errors, field, message) {
        if (message !== '') {
            errors.push({ field: field, message: message });
        }
    }

    const VALIDATORS = {
        login: function (form) {
            const errors = [];
            const email = form.querySelector('[name="email"]');
            const password = form.querySelector('[name="password"]');

            checkField(errors, email, validateEmail(val(email)));
            if (rawVal(password) === '') {
                checkField(errors, password, 'Password is required.');
            }
            return errors;
        },

        register: function (form) {
            const errors = [];
            const username = form.querySelector('[name="username"]');
            const email = form.querySelector('[name="email"]');
            const roleChecked = form.querySelector('[name="role"]:checked');
            const roleFirst = form.querySelector('[name="role"]');
            const password = form.querySelector('[name="password"]');
            const confirm = form.querySelector('[name="password_confirm"]');

            checkField(errors, username, validateUsername(val(username)));
            checkField(errors, email, validateEmail(val(email)));
            if (!roleChecked) {
                checkField(errors, roleFirst, 'Please select a role.');
            }

            const pwd = rawVal(password);
            if (pwd === '') {
                checkField(errors, password, 'Password is required.');
            } else {
                checkField(errors, password, validatePasswordStrength(pwd));
            }

            const conf = rawVal(confirm);
            if (conf === '') {
                checkField(errors, confirm, 'Please confirm your password.');
            } else if (pwd !== conf) {
                checkField(errors, confirm, 'Passwords do not match.');
            }
            return errors;
        },

        update_profile: function (form) {
            const errors = [];
            const username = form.querySelector('[name="username"]');
            const email = form.querySelector('[name="email"]');
            const password = form.querySelector('[name="password"]');

            checkField(errors, username, validateUsername(val(username)));
            checkField(errors, email, validateEmail(val(email)));

            const pwd = rawVal(password);
            if (pwd !== '') {
                checkField(errors, password, validatePasswordStrength(pwd));
            }
            return errors;
        },

        user_create: function (form) {
            return VALIDATORS.user_form(form, false);
        },

        user_edit: function (form) {
            return VALIDATORS.user_form(form, true);
        },

        user_form: function (form, isEdit) {
            const errors = [];
            const username = form.querySelector('[name="username"]');
            const email = form.querySelector('[name="email"]');
            const role = form.querySelector('[name="role"]');
            const canWrite = form.querySelector('[name="can_write"]');
            const password = form.querySelector('[name="password"]');
            const confirm = form.querySelector('[name="password_confirm"]');

            checkField(errors, username, validateUsername(val(username)));
            checkField(errors, email, validateEmail(val(email)));
            if (val(role) === '') {
                checkField(errors, role, 'Role is required.');
            }
            if (val(canWrite) === '') {
                checkField(errors, canWrite, 'Status is required.');
            }

            const pwd = rawVal(password);
            const conf = rawVal(confirm);
            if (!isEdit || pwd !== '' || conf !== '') {
                if (pwd === '') {
                    checkField(errors, password, 'Password is required.');
                } else {
                    checkField(errors, password, validatePasswordStrength(pwd));
                }
                if (conf === '') {
                    checkField(errors, confirm, 'Please confirm the password.');
                } else if (pwd !== conf) {
                    checkField(errors, confirm, 'Passwords do not match.');
                }
            }
            return errors;
        },

        group_create: function (form) {
            const errors = [];
            const name = form.querySelector('[name="name"]');
            const description = form.querySelector('[name="description"]');
            const nameVal = val(name);
            const descVal = val(description);

            if (nameVal === '') {
                checkField(errors, name, 'Group name is required.');
            } else if (nameVal.length < 3 || nameVal.length > 120) {
                checkField(errors, name, 'Group name must be between 3 and 120 characters.');
            }

            if (descVal === '') {
                checkField(errors, description, 'Description is required.');
            } else if (descVal.length > 2000) {
                checkField(errors, description, 'Description cannot exceed 2000 characters.');
            }
            return errors;
        },

        group_invite: function (form) {
            const errors = [];
            const select = form.querySelector('[name="invited_user_id"]');
            if (val(select) === '') {
                checkField(errors, select, 'Please choose a user to invite.');
            }
            return errors;
        },

        post_create: function (form) {
            const errors = [];
            const content = form.querySelector('[name="content"]');
            const media = form.querySelector('[name="media"]');
            const gif = form.querySelector('[name="selected_gif"]');
            const text = val(content);
            const hasMedia = media && media.files && media.files.length > 0;
            const hasGif = val(gif) !== '';

            if (text.length > 5000) {
                checkField(errors, content, 'Post content cannot exceed 5000 characters.');
            } else if (text === '' && !hasMedia && !hasGif) {
                checkField(errors, content, 'Please write something or attach an image/GIF.');
            }
            return errors;
        },

        profile_edit: function (form) {
            const errors = [];
            const fullName = form.querySelector('[name="full_name"]');
            const location = form.querySelector('[name="location"]');
            const bio = form.querySelector('[name="bio"]');

            if (val(fullName).length > 120) {
                checkField(errors, fullName, 'Display name cannot exceed 120 characters.');
            }
            if (val(location).length > 120) {
                checkField(errors, location, 'Location cannot exceed 120 characters.');
            }
            if (val(bio).length > 500) {
                checkField(errors, bio, 'Bio cannot exceed 500 characters.');
            }
            return errors;
        },

        comment: function (form) {
            const errors = [];
            const content = form.querySelector('[name="content"]');
            const text = val(content);
            if (text === '') {
                checkField(errors, content, 'Comment cannot be empty.');
            } else if (text.length > 2000) {
                checkField(errors, content, 'Comment cannot exceed 2000 characters.');
            }
            return errors;
        },

        chat_start: function (form) {
            const errors = [];
            const select = form.querySelector('[name="user_id"]');
            if (val(select) === '') {
                checkField(errors, select, 'Please select a user to chat with.');
            }
            return errors;
        },

        chat_send: function (form) {
            const errors = [];
            const content = form.querySelector('[name="content"]');
            const text = val(content);
            if (text === '') {
                checkField(errors, content, 'Message cannot be empty.');
            } else if (text.length > 2000) {
                checkField(errors, content, 'Message cannot exceed 2000 characters.');
            }
            return errors;
        },

        messenger_send: function (form) {
            const errors = [];
            const input = form.querySelector('#messenger-input');
            const text = val(input);
            if (text === '') {
                checkField(errors, input, 'Message cannot be empty.');
            } else if (text.length > 2000) {
                checkField(errors, input, 'Message cannot exceed 2000 characters.');
            }
            return errors;
        },

        report_submit: function (form) {
            const errors = [];
            const subject = form.querySelector('[name="subject"]');
            const description = form.querySelector('[name="description"]');
            const subj = val(subject);
            const desc = val(description);

            if (subj === '') {
                checkField(errors, subject, 'Subject is required.');
            } else if (subj.length > 150) {
                checkField(errors, subject, 'Subject cannot exceed 150 characters.');
            }

            if (desc === '') {
                checkField(errors, description, 'Description is required.');
            } else if (desc.length > 3000) {
                checkField(errors, description, 'Description cannot exceed 3000 characters.');
            }
            return errors;
        },

        moderation_word: function (form) {
            const errors = [];
            const word = form.querySelector('[name="word"]');
            const w = val(word);
            if (w === '') {
                checkField(errors, word, 'Please enter a word.');
            } else if (w.length < 2) {
                checkField(errors, word, 'Word must be at least 2 characters.');
            }
            return errors;
        },

        category_create: function (form) {
            const errors = [];
            const name = form.querySelector('[name="name"]');
            const desc = form.querySelector('[name="description"]');
            const n = val(name);
            if (n === '') {
                checkField(errors, name, 'Category name is required.');
            } else if (n.length < 2 || n.length > 100) {
                checkField(errors, name, 'Category name must be between 2 and 100 characters.');
            }
            if (val(desc).length > 500) {
                checkField(errors, desc, 'Description cannot exceed 500 characters.');
            }
            return errors;
        },

        product_form: function (form) {
            const errors = [];
            const label = form.querySelector('[name="label"]');
            const category = form.querySelector('[name="category_id"]');
            const price = form.querySelector('[name="price"]');
            const quantity = form.querySelector('[name="quantity"]');

            const l = val(label);
            if (l === '') {
                checkField(errors, label, 'Product label is required.');
            } else if (l.length < 2 || l.length > 150) {
                checkField(errors, label, 'Product label must be between 2 and 150 characters.');
            }
            if (val(category) === '') {
                checkField(errors, category, 'Please select a category.');
            }
            const pRaw = val(price).replace(',', '.');
            const pNum = Number(pRaw);
            if (pRaw === '' || Number.isNaN(pNum) || pNum < 0) {
                checkField(errors, price, 'Please enter a valid non-negative price.');
            }
            const qRaw = val(quantity);
            const qNum = Number(qRaw);
            if (qRaw === '' || !/^\d+$/.test(qRaw) || Number.isNaN(qNum) || qNum < 0) {
                checkField(errors, quantity, 'Stock quantity must be a whole number (0 or more).');
            }
            return errors;
        },

        quantity_action: function (form) {
            const errors = [];
            const qty = form.querySelector('[name="quantity"]');
            const qRaw = val(qty);
            const max = qty ? parseInt(qty.getAttribute('data-max') || '0', 10) : 0;
            if (!/^\d+$/.test(qRaw) || parseInt(qRaw, 10) < 1) {
                checkField(errors, qty, 'Quantity must be a positive whole number.');
            } else if (max > 0 && parseInt(qRaw, 10) > max) {
                checkField(errors, qty, 'Quantity cannot exceed available stock (' + max + ').');
            }
            return errors;
        },

        event_category: function (form) {
            const errors = [];
            const name = form.querySelector('[name="name"]');
            const icon = form.querySelector('[name="icon"]');
            const desc = form.querySelector('[name="description"]');
            const n = val(name);
            if (n.length < 2 || n.length > 100) {
                checkField(errors, name, 'Category name must be between 2 and 100 characters.');
            }
            const ic = val(icon);
            if (ic === '' || ic.length > 16) {
                checkField(errors, icon, 'Please provide an icon (max 16 characters).');
            }
            if (val(desc).length > 500) {
                checkField(errors, desc, 'Description cannot exceed 500 characters.');
            }
            return errors;
        },

        event_reject: function (form) {
            const errors = [];
            const reason = form.querySelector('[name="rejection_reason"]');
            if (val(reason).length < 5) {
                checkField(errors, reason, 'Rejection reason must be at least 5 characters.');
            }
            return errors;
        },

        event_form: function (form) {
            const errors = [];
            const title = form.querySelector('[name="title"]');
            const category = form.querySelector('[name="category_id"]');
            const gov = form.querySelector('[name="governorate"]');
            const address = form.querySelector('[name="address"]');
            const start = form.querySelector('[name="start_datetime"]');
            const end = form.querySelector('[name="end_datetime"]');
            const isFree = form.querySelector('#ev-is-free');
            const price = form.querySelector('[name="price"]');
            const capacity = form.querySelector('[name="capacity"]');
            const phone = form.querySelector('[name="contact_phone"]');
            const desc = form.querySelector('[name="description"]');

            const t = val(title);
            if (t.length < 3 || t.length > 120) {
                checkField(errors, title, 'Title must be between 3 and 120 characters.');
            }
            if (val(category) === '') {
                checkField(errors, category, 'Please select a category.');
            }
            if (val(gov) === '') {
                checkField(errors, gov, 'Please select a governorate.');
            }
            const addr = val(address);
            if (addr === '' || addr.length > 255) {
                checkField(errors, address, 'Venue / address is required (max 255 characters).');
            }
            const sVal = val(start).replace(' ', 'T');
            const eVal = val(end).replace(' ', 'T');
            const sDate = sVal ? new Date(sVal) : null;
            const eDate = eVal ? new Date(eVal) : null;
            if (!sVal || !sDate || Number.isNaN(sDate.getTime())) {
                checkField(errors, start, 'Enter a valid start date and time (YYYY-MM-DD HH:MM).');
            } else if (start && start.getAttribute('data-future-required') === '1' && sDate.getTime() < Date.now()) {
                checkField(errors, start, 'Start date must be in the future.');
            }
            if (!eVal || !eDate || Number.isNaN(eDate.getTime())) {
                checkField(errors, end, 'Enter a valid end date and time (YYYY-MM-DD HH:MM).');
            } else if (sDate && !Number.isNaN(sDate.getTime()) && eDate <= sDate) {
                checkField(errors, end, 'End date must be after the start date.');
            }
            if (!isFree || !isFree.checked) {
                const pRaw = val(price).replace(',', '.');
                const pNum = Number(pRaw);
                if (pRaw === '' || Number.isNaN(pNum) || pNum < 0.5) {
                    checkField(errors, price, 'Paid events must have a price of at least 0.50 DT.');
                }
            }
            const capRaw = val(capacity);
            if (capRaw !== '' && (!/^\d+$/.test(capRaw) || parseInt(capRaw, 10) < 1 || parseInt(capRaw, 10) > 1000000)) {
                checkField(errors, capacity, 'Capacity must be a whole number between 1 and 1,000,000.');
            }
            const ph = val(phone);
            if (ph !== '' && (ph.length > 30 || !/^[0-9+\-\s().]+$/.test(ph))) {
                checkField(errors, phone, 'Enter a valid phone number (max 30 characters).');
            }
            if (val(desc).length < 30) {
                checkField(errors, desc, 'Description must be at least 30 characters.');
            }
            return errors;
        }
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const type = form.getAttribute('data-validate-form');
        if (!type || typeof VALIDATORS[type] !== 'function') return;

        clearFormErrors(form);
        const errors = VALIDATORS[type](form);
        if (errors.length === 0) return;

        e.preventDefault();
        e.stopImmediatePropagation();

        errors.forEach(function (err) {
            setFieldError(err.field, err.message);
        });
        if (errors[0].field && typeof errors[0].field.focus === 'function') {
            errors[0].field.focus();
        }
    }, true);

    document.addEventListener('input', function (e) {
        const target = e.target;
        if (target && target.classList && target.classList.contains('is-invalid')) {
            clearFieldError(target);
        }
    });

    document.addEventListener('change', function (e) {
        const target = e.target;
        if (target && target.classList && target.classList.contains('is-invalid')) {
            clearFieldError(target);
        }
    });
})();
