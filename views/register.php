<?php

/*
 * Registration page.
 * Variables from AuthController::register(): $error, $success (strings),
 * $old (name, fam_name, phone_num, address, mail, user_type), $csrfToken.
 */

require_once __DIR__ . '/partials/helpers.php';

$error = $error ?? '';
$success = $success ?? '';
$old = $old ?? [];

/* Account types a visitor may choose (admin accounts are created from the back office only). */
$roleOptions = [
    'client'      => 'Client',
    'farmer'      => 'Farmer',
    'association' => 'Association',
];

$selectedRole = (string) ($old['user_type'] ?? $old['role'] ?? '');
if (!array_key_exists($selectedRole, $roleOptions)) {
    $selectedRole = 'client';
}

ob_start();

?>
<section class="auth-wrapper">
    <div class="card auth-card">
        <h1>Join AgriEco</h1>
        <p class="text-center text-muted">Du champ au client, sans intermédiaire.</p>

        <?php if ($success !== ''): ?>

            <div class="alert alert-success" role="status">
                <?= e($success) ?>
            </div>

            <a class="btn btn-primary btn-block" href="index.php?action=login">Log in to your account</a>

        <?php else: ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="index.php?action=register" id="registerForm" class="js-validate" novalidate>
                <?= csrfField() ?>

                <div class="form-row">
                    <div class="form-group">
                        <label for="name">First name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control"
                            data-label="First name"
                            data-validate="requis|lettres|longueur:2:100"
                            value="<?= e($old['name'] ?? '') ?>"
                            maxlength="100"
                            autocomplete="given-name"
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <label for="fam_name">Family name</label>
                        <input
                            type="text"
                            id="fam_name"
                            name="fam_name"
                            class="form-control"
                            data-label="Family name"
                            data-validate="requis|lettres|longueur:2:100"
                            value="<?= e($old['fam_name'] ?? '') ?>"
                            maxlength="100"
                            autocomplete="family-name"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="mail">Email address</label>
                    <input
                        type="email"
                        id="mail"
                        name="mail"
                        class="form-control"
                        data-label="Email"
                        data-validate="requis|email"
                        value="<?= e($old['mail'] ?? '') ?>"
                        maxlength="150"
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label for="phone_num">Phone number</label>
                    <input
                        type="tel"
                        id="phone_num"
                        name="phone_num"
                        class="form-control"
                        data-label="Phone number"
                        data-validate="requis|telephone"
                        value="<?= e($old['phone_num'] ?? '') ?>"
                        maxlength="20"
                        autocomplete="tel"
                    >
                </div>

                <div class="form-group">
                    <label for="address">Address (optional)</label>
                    <input
                        type="text"
                        id="address"
                        name="address"
                        class="form-control"
                        value="<?= e($old['address'] ?? '') ?>"
                        maxlength="255"
                        autocomplete="street-address"
                    >
                </div>

                <fieldset class="form-group" style="border:0;padding:0;margin:0 0 1.2rem;">
                    <legend class="form-label">I am registering as</legend>
                    <div class="choice-group">
                        <?php foreach ($roleOptions as $value => $label): ?>
                            <div class="choice">
                                <input
                                    type="radio"
                                    id="role-<?= e($value) ?>"
                                    name="role"
                                    value="<?= e($value) ?>"
                                    <?= $selectedRole === $value ? 'checked' : '' ?>
                                >
                                <label for="role-<?= e($value) ?>"><?= e($label) ?></label>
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
                            class="form-control"
                            data-label="Password"
                            data-validate="requis|motDePasse"
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            class="form-control"
                            data-label="Confirm password"
                            data-validate="requis|identique:password"
                            data-message="Passwords do not match."
                            autocomplete="new-password"
                        >
                    </div>
                </div>
                <p class="form-hint" style="margin-bottom:1.2rem;">At least 8 characters, with an uppercase letter, a lowercase letter and a digit.</p>

                <button type="submit" class="btn btn-primary btn-block">Create my account</button>
            </form>

            <p class="auth-footer">
                Already have an account?
                <a href="index.php?action=login">Log in</a>
            </p>

        <?php endif; ?>
    </div>
</section>
<?php

$content = ob_get_clean();
$title = 'Register';
$extraScripts = ['assets/js/validation.js'];

require __DIR__ . '/layout.php';
