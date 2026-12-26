<?php
$errors = $errors ?? [];
$old = $old ?? ['email' => ''];
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$hasEmailError = isset($errors['email']);
$hasPasswordError = isset($errors['password']);
?>
<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Log in to AgriEco</h1>
        <p class="text-center text-muted">Access your account to buy and sell directly, without intermediaries.</p>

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

        <form id="loginForm" method="post" action="<?= BASE_URL ?>/index.php?action=login" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="email">Email address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control<?= $hasEmailError ? ' is-invalid' : '' ?>"
                    value="<?= $esc($old['email'] ?? '') ?>"
                    maxlength="150"
                    autocomplete="email"
                    <?= $hasEmailError ? 'aria-invalid="true"' : '' ?>
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control<?= $hasPasswordError ? ' is-invalid' : '' ?>"
                    autocomplete="current-password"
                    <?= $hasPasswordError ? 'aria-invalid="true"' : '' ?>
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>

        <p class="auth-footer">
            New to AgriEco?
            <a href="<?= BASE_URL ?>/index.php?action=register">Create an account</a>
        </p>
    </div>
</section>

<div
    id="loginEmptyPopup"
    role="dialog"
    aria-modal="true"
    aria-labelledby="loginEmptyPopupTitle"
    style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:9999; align-items:center; justify-content:center; padding:1rem;"
>
    <div
        class="card"
        style="max-width:400px; width:100%; background:#fff; border-radius:10px; padding:1.5rem; box-shadow:0 10px 30px rgba(0,0,0,0.2);"
    >
        <h2 id="loginEmptyPopupTitle" style="margin-top:0; margin-bottom:0.5rem; font-size:1.2rem;">Missing Required Field</h2>
        <p id="loginEmptyPopupMessage" style="margin-top:0; margin-bottom:1.25rem;"></p>
        <div style="display:flex; justify-content:flex-end;">
            <button type="button" id="loginEmptyPopupClose" class="btn btn-primary">OK</button>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('loginForm');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const popup = document.getElementById('loginEmptyPopup');
    const popupMessage = document.getElementById('loginEmptyPopupMessage');
    const closeBtn = document.getElementById('loginEmptyPopupClose');

    if (!form || !emailInput || !passwordInput || !popup || !popupMessage || !closeBtn) {
        return;
    }

    let focusTarget = null;

    const showPopup = (message, targetInput) => {
        popupMessage.textContent = message;
        focusTarget = targetInput || null;
        popup.style.display = 'flex';
        closeBtn.focus();
    };

    const hidePopup = () => {
        popup.style.display = 'none';
        if (focusTarget) {
            focusTarget.focus();
            focusTarget = null;
        }
    };

    [emailInput, passwordInput].forEach((input) => {
        input.addEventListener('input', () => {
            if (input.value.trim() !== '') {
                input.classList.remove('is-invalid');
                input.removeAttribute('aria-invalid');
            }
        });
    });

    form.addEventListener('submit', (event) => {
        const missing = [];

        if (emailInput.value.trim() === '') {
            emailInput.classList.add('is-invalid');
            emailInput.setAttribute('aria-invalid', 'true');
            missing.push({ label: 'Email address', input: emailInput });
        }

        if (passwordInput.value.trim() === '') {
            passwordInput.classList.add('is-invalid');
            passwordInput.setAttribute('aria-invalid', 'true');
            missing.push({ label: 'Password', input: passwordInput });
        }

        if (missing.length > 0) {
            event.preventDefault();
            const names = missing.map((item) => item.label).join(' and ');
            showPopup(`Please fill in ${names} before logging in.`, missing[0].input);
        }
    });

    closeBtn.addEventListener('click', hidePopup);

    popup.addEventListener('click', (event) => {
        if (event.target === popup) {
            hidePopup();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && popup.style.display === 'flex') {
            hidePopup();
        }
    });
})();
</script>