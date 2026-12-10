

document.addEventListener('DOMContentLoaded', function () {

    function today() {
        const date = new Date();

        return date.getFullYear() + '-' +
            String(date.getMonth() + 1).padStart(2, '0') + '-' +
            String(date.getDate()).padStart(2, '0');
    }

    function validDate(value) {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

        if (!match) {
            return false;
        }

        const date = new Date(
            Number(match[1]),
            Number(match[2]) - 1,
            Number(match[3])
        );

        return date.getFullYear() === Number(match[1]) &&
            date.getMonth() === Number(match[2]) - 1 &&
            date.getDate() === Number(match[3]);
    }

    function numberValue(value) {
        const number = value.replace(',', '.');

        return number !== '' && !isNaN(number)
            ? Number(number)
            : NaN;
    }

    function testRule(field, rule, form) {
        const parts = rule.split(':');
        const name = parts[0];
        const label = field.dataset.label || field.name;
        const value = field.type === 'password'
            ? field.value
            : field.value.trim();

        if (name === 'requis') {
            if (field.type === 'file') {
                return field.files.length === 0
                    ? label + ' is required.'
                    : '';
            }

            return value === '' ? label + ' is required.' : '';
        }

        if (name === 'identique') {
            const other = form.querySelector(
                '[name="' + parts[1] + '"]'
            );

            return other && value !== other.value
                ? (field.dataset.message || 'The values do not match.')
                : '';
        }

        if (name === 'fichier') {
            if (field.files.length === 0) {
                return '';
            }

            const file = field.files[0];
            const maxSize = Number(parts[1] || 2);

            if (file.size > maxSize * 1024 * 1024) {
                return label + ' must not exceed ' + maxSize + ' MB.';
            }

            if (!['application/pdf', 'image/jpeg', 'image/png'].includes(file.type)) {
                return label + ' must be a PDF, JPG or PNG file.';
            }

            return '';
        }

        if (value === '') {
            return '';
        }

        switch (name) {
            case 'longueur': {
                const min = Number(parts[1]);
                const max = Number(parts[2]);

                return value.length < min || value.length > max
                    ? label + ' must contain between ' + min + ' and ' + max + ' characters.'
                    : '';
            }

            case 'email':
                return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)
                    ? ''
                    : 'Enter a valid email address.';

            case 'lettres':
                return /^[A-Za-zÀ-ÿ '-]+$/.test(value)
                    ? ''
                    : label + ' must contain only letters.';

            case 'identifiant':
                return /^[A-Za-z0-9_.-]+$/.test(value)
                    ? ''
                    : label + ' contains invalid characters.';

            case 'telephone':
                return /^(\+216|00216)?[2-9][0-9]{7}$/.test(value.replace(/ /g, ''))
                    ? ''
                    : label + ' must contain a valid Tunisian phone number.';

            case 'nombrePositif':
                return numberValue(value) > 0
                    ? ''
                    : label + ' must be greater than 0.';

            case 'nombrePositifOuNul':
                return numberValue(value) >= 0
                    ? ''
                    : label + ' must be 0 or greater.';

            case 'entierPositif':
                return /^\d+$/.test(value) && Number(value) > 0
                    ? ''
                    : label + ' must be a positive integer.';

            case 'date':
                return validDate(value)
                    ? ''
                    : label + ' must be a valid date (YYYY-MM-DD).';

            case 'dateNonPassee':
                return validDate(value) && value >= today()
                    ? ''
                    : label + ' cannot be in the past.';

            case 'motDePasse':
                return value.length >= 8 &&
                    /[A-Z]/.test(value) &&
                    /[a-z]/.test(value) &&
                    /[0-9]/.test(value)
                    ? ''
                    : 'Password must contain at least 8 characters, one uppercase letter, one lowercase letter and one number.';

            case 'dansListe':
                return parts[1].split(',').includes(value)
                    ? ''
                    : label + ' is not an allowed value.';

            default:
                return '';
        }
    }

    function showError(field, message) {
        let error = field.parentNode.querySelector(
            '.field-error[data-for="' + field.name + '"]'
        );

        if (!error) {
            error = document.createElement('small');
            error.className = 'field-error';
            error.dataset.for = field.name;

            field.insertAdjacentElement('afterend', error);
        }

        error.textContent = message;
        field.classList.toggle('is-invalid', message !== '');
    }

    function validateField(field, form) {
        const rules = field.dataset.validate.split('|');

        for (const rule of rules) {
            const message = testRule(field, rule, form);

            if (message) {
                showError(field, message);
                return false;
            }
        }

        showError(field, '');
        return true;
    }

    document.querySelectorAll('form.js-validate').forEach(function (form) {

        form.noValidate = true;

        form.addEventListener('submit', function (event) {
            let valid = true;
            let firstInvalid = null;

            form.querySelectorAll('[data-validate]').forEach(function (field) {
                if (!validateField(field, form)) {
                    valid = false;

                    if (!firstInvalid) {
                        firstInvalid = field;
                    }
                }
            });

            if (!valid) {
                event.preventDefault();
                firstInvalid.focus();
                return;
            }

            if (form.dataset.confirm) {
                if (!confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            }
        });

        form.querySelectorAll('[data-validate]').forEach(function (field) {
            field.addEventListener('input', function () {
                if (field.classList.contains('is-invalid')) {
                    validateField(field, form);
                }
            });

            field.addEventListener('change', function () {
                if (field.classList.contains('is-invalid')) {
                    validateField(field, form);
                }
            });
        });
    });
});

