<?php
$errors = $errors ?? [];
$old = $old ?? ['username' => '', 'email' => '', 'role' => 'client'];
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$roleOptions = [
    'client' => 'Client',
    'agriculteur' => 'Farmer',
    'association' => 'Association',
];
$selectedRole = array_key_exists((string) ($old['role'] ?? ''), $roleOptions) ? $old['role'] : 'client';
$invalid = static fn(string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$ariaInvalid = static fn(string $field): string => isset($errors[$field]) ? 'aria-invalid="true"' : '';
?>
<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Join AgriEco</h1>
        <p class="text-center text-muted">Du champ au client, sans intermédiaire.</p>

        <?php if (!empty($_GET['registered'])): ?>
            <div class="alert alert-success" role="status">
                Your account has been created successfully. You can now log in.
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $message): ?>
                        <li><?= $esc($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form id="registerForm" method="post" action="<?= BASE_URL ?>/index.php?action=register" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control<?= $invalid('username') ?>"
                    value="<?= $esc($old['username'] ?? '') ?>"
                    minlength="3"
                    maxlength="50"
                    pattern="[A-Za-z0-9_.\-]+"
                    autocomplete="username"
                    <?= $ariaInvalid('username') ?>
                    autofocus
                >
                <p class="form-hint">3 to 50 characters: letters, numbers, dots, hyphens and underscores.</p>
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control<?= $invalid('email') ?>"
                    value="<?= $esc($old['email'] ?? '') ?>"
                    maxlength="150"
                    autocomplete="email"
                    <?= $ariaInvalid('email') ?>
                >
            </div>

            <fieldset class="form-group" style="border:0;padding:0;margin:0 0 1.2rem;">
                <legend class="form-label">I am registering as</legend>
                <div class="choice-group">
                    <?php foreach ($roleOptions as $value => $label): ?>
                        <div class="choice">
                            <input
                                type="radio"
                                id="role-<?= $esc($value) ?>"
                                name="role"
                                value="<?= $esc($value) ?>"
                                <?= $selectedRole === $value ? 'checked' : '' ?>
                            >
                            <label for="role-<?= $esc($value) ?>"><?= $esc($label) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control<?= $invalid('password') ?>"
                        minlength="8"
                        autocomplete="new-password"
                        <?= $ariaInvalid('password') ?>
                    >
                </div>

                <div class="form-group">
                    <label for="password_confirm">Confirm password</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        class="form-control<?= $invalid('password_confirm') ?>"
                        minlength="8"
                        autocomplete="new-password"
                        <?= $ariaInvalid('password_confirm') ?>
                    >
                </div>
            </div>
            <p class="form-hint mb-2">At least 8 characters, with an uppercase letter, a lowercase letter and a digit.</p>

            <button type="submit" class="btn btn-primary btn-block">Create my account</button>
        </form>

        <p class="auth-footer">
            Already have an account?
            <a href="<?= BASE_URL ?>/index.php?action=login">Log in</a>
        </p>
    </div>
</section>

<div
    id="registerPopup"
    role="dialog"
    aria-modal="true"
    aria-labelledby="registerPopupTitle"
    style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center; padding:1rem;"
>
    <div
        class="card"
        style="max-width:440px; width:100%; background:#fff; border-radius:10px; padding:1.5rem; box-shadow:0 10px 30px rgba(0,0,0,0.2);"
    >
        <h2 id="registerPopupTitle" style="margin-top:0; margin-bottom:0.5rem; font-size:1.2rem;">Missing or Invalid Field</h2>
        <ul id="registerPopupList" style="margin:0 0 1.25rem 1.25rem; padding:0;"></ul>
        <div style="display:flex; justify-content:flex-end;">
            <button type="button" id="registerPopupClose" class="btn btn-primary">OK</button>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('registerForm');
    const username = document.getElementById('username');
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const passwordConfirm = document.getElementById('password_confirm');
    const roleRadios = form ? Array.from(form.querySelectorAll('input[name="role"]')) : [];

    const popup = document.getElementById('registerPopup');
    const popupList = document.getElementById('registerPopupList');
    const closeBtn = document.getElementById('registerPopupClose');

    if (!form || !username || !email || !password || !passwordConfirm || !popup || !popupList || !closeBtn) {
        return;
    }

    let focusTarget = null;

    const openPopup = (items, firstEl) => {
        popupList.innerHTML = '';
        items.forEach((msg) => {
            const li = document.createElement('li');
            li.textContent = msg;
            popupList.appendChild(li);
        });
        focusTarget = firstEl || null;
        popup.style.display = 'flex';
        closeBtn.focus();
    };

    const closePopup = () => {
        popup.style.display = 'none';
        if (focusTarget) {
            focusTarget.focus();
            focusTarget = null;
        }
    };

    [username, email, password, passwordConfirm].forEach((el) => {
        el.addEventListener('input', () => {
            el.classList.remove('is-invalid');
            el.removeAttribute('aria-invalid');
        });
    });

    form.addEventListener('submit', (event) => {
        const issues = [];
        let firstInvalid = null;

        const markInvalid = (el, msg) => {
            if (el) {
                el.classList.add('is-invalid');
                el.setAttribute('aria-invalid', 'true');
            }
            issues.push(msg);
            if (!firstInvalid && el) firstInvalid = el;
        };

        const uVal = username.value.trim();
        if (uVal === '') {
            markInvalid(username, 'Username cannot be empty.');
        } else if (!/^[A-Za-z0-9_.\-]{3,50}$/.test(uVal)) {
            markInvalid(username, 'Username must be 3 to 50 characters (letters, numbers, dots, hyphens, underscores).');
        }

        const eVal = email.value.trim();
        if (eVal === '') {
            markInvalid(email, 'Email address cannot be empty.');
        } else if (eVal.length > 150 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(eVal)) {
            markInvalid(email, 'Please enter a valid email address.');
        }

        const selectedRole = roleRadios.find((r) => r.checked);
        if (!selectedRole) {
            markInvalid(roleRadios[0] || null, 'Please select a role.');
        }

        const pVal = password.value;
        if (pVal.trim() === '') {
            markInvalid(password, 'Password cannot be empty.');
        } else if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(pVal)) {
            markInvalid(password, 'Password must be at least 8 characters with an uppercase letter, a lowercase letter, and a digit.');
        }

        const cVal = passwordConfirm.value;
        if (cVal.trim() === '') {
            markInvalid(passwordConfirm, 'Confirm password cannot be empty.');
        } else if (cVal !== pVal) {
            markInvalid(passwordConfirm, 'Passwords do not match.');
        }

        if (issues.length > 0) {
            event.preventDefault();
            openPopup(issues, firstInvalid);
        }
    });

    closeBtn.addEventListener('click', closePopup);
    popup.addEventListener('click', (e) => {
        if (e.target === popup) closePopup();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && popup.style.display === 'flex') closePopup();
    });
})();
</script>