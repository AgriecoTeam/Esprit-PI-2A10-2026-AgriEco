<?php

/*
 * Login page.
 * Variables from AuthController::login(): $error (string), $mail (string), $csrfToken.
 */

require_once __DIR__ . '/partials/helpers.php';

$error = $error ?? '';
$mail = $mail ?? '';

ob_start();

?>
<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Log in to AgriEco</h1>
        <p class="text-center text-muted">Access your account to buy and sell directly, without intermediaries.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="index.php?action=login" id="loginForm" class="js-validate" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label for="mail">Email address</label>
                <input
                    type="email"
                    id="mail"
                    name="mail"
                    class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
                    data-label="Email"
                    data-validate="requis|email"
                    value="<?= e($mail) ?>"
                    maxlength="150"
                    autocomplete="email"
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
                    data-label="Password"
                    data-validate="requis"
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>

        <p class="auth-footer">
            New to AgriEco?
            <a href="index.php?action=register">Create an account</a>
        </p>
    </div>
</section>
<?php

$content = ob_get_clean();
$title = 'Login';
$extraScripts = ['assets/js/validation.js'];

require __DIR__ . '/layout.php';
