<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$isEdit = (bool) ($isEdit ?? false);
$userId = isset($userId) ? (int) $userId : 0;
$roles = $roles ?? ['agriculteur', 'client', 'association', 'admin'];
$errors = $errors ?? [];
$old = $old ?? ['username' => '', 'email' => '', 'role' => 'client', 'can_write' => '1'];
$isLastAdmin = (bool) ($isLastAdmin ?? false);
$formAction = $isEdit
    ? BASE_URL . '/index.php?action=users_update&id=' . $userId
    : BASE_URL . '/index.php?action=users_store';
$invalid = static fn(string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$ariaInvalid = static fn(string $field): string => isset($errors[$field]) ? 'aria-invalid="true"' : '';
?>
<div class="page-header">
    <div>
        <h1><?= $isEdit ? 'Edit User' : 'Add User' ?></h1>
        <p class="text-muted">
            <?= $isEdit ? 'Update account details, role and access status.' : 'Create a new AgriEco user account.' ?>
        </p>
    </div>
    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=users">Back to Users</a>
</div>

<article class="card" style="max-width:680px;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li><?= $esc($message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($isEdit && $isLastAdmin): ?>
        <div class="alert alert-warning" role="status">
            This account is the last administrator and cannot be demoted to another role.
        </div>
    <?php endif; ?>

    <form method="post" action="<?= $esc($formAction) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $esc($userId) ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                class="form-control<?= $invalid('username') ?>"
                value="<?= $esc($old['username'] ?? '') ?>"
                data-required="1"
                data-minlen="3"
                data-maxlen="50"
                data-pattern="[A-Za-z0-9_.\-]+"
                data-label="Username"
                <?= $ariaInvalid('username') ?>
                autofocus
            >
            <p class="form-hint">3 to 50 characters: letters, numbers, dots, hyphens and underscores.</p>
            <div class="field-error" aria-live="polite"><?= $esc($errors['username'] ?? '') ?></div>
        </div>

        <div class="form-group">
            <label for="email">Email address</label>
            <input
                type="text"
                inputmode="email"
                id="email"
                name="email"
                class="form-control<?= $invalid('email') ?>"
                value="<?= $esc($old['email'] ?? '') ?>"
                data-required="1"
                data-type="email"
                data-maxlen="150"
                data-label="Email address"
                <?= $ariaInvalid('email') ?>
            >
            <div class="field-error" aria-live="polite"><?= $esc($errors['email'] ?? '') ?></div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="role">Role</label>
                <select
                    id="role"
                    name="role"
                    class="form-control<?= $invalid('role') ?>"
                    data-required="1"
                    data-label="Role"
                    <?= $ariaInvalid('role') ?>
                >
                    <?php foreach ($roles as $roleOption): ?>
                        <option
                            value="<?= $esc($roleOption) ?>"
                            <?= ($old['role'] ?? '') === $roleOption ? ' selected' : '' ?>
                            <?= ($isEdit && $isLastAdmin && $roleOption !== 'admin') ? ' disabled' : '' ?>
                        >
                            <?= $esc($roleOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="field-error" aria-live="polite"><?= $esc($errors['role'] ?? '') ?></div>
            </div>

            <div class="form-group">
                <label for="can_write">Status</label>
                <select
                    id="can_write"
                    name="can_write"
                    class="form-control<?= $invalid('can_write') ?>"
                    data-required="1"
                    data-label="Status"
                    <?= $ariaInvalid('can_write') ?>
                >
                    <option value="1"<?= (string) ($old['can_write'] ?? '1') === '1' ? ' selected' : '' ?>>Read &amp; Write</option>
                    <option value="0"<?= (string) ($old['can_write'] ?? '1') === '0' ? ' selected' : '' ?>>Read Only</option>
                </select>
                <div class="field-error" aria-live="polite"><?= $esc($errors['can_write'] ?? '') ?></div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password"><?= $isEdit ? 'New password (optional)' : 'Password' ?></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control<?= $invalid('password') ?>"
                    data-minlen="8"
                    data-password-strength="1"
                    data-label="Password"
                    autocomplete="new-password"
                    <?= $ariaInvalid('password') ?>
                    <?= $isEdit ? '' : 'data-required="1"' ?>
                >
                <div class="field-error" aria-live="polite"><?= $esc($errors['password'] ?? '') ?></div>
            </div>

            <div class="form-group">
                <label for="password_confirm"><?= $isEdit ? 'Confirm new password' : 'Confirm password' ?></label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    class="form-control<?= $invalid('password_confirm') ?>"
                    data-minlen="8"
                    data-label="Confirm password"
                    autocomplete="new-password"
                    <?= $ariaInvalid('password_confirm') ?>
                    <?= $isEdit ? '' : 'data-required="1"' ?>
                >
                <div class="field-error" aria-live="polite"><?= $esc($errors['password_confirm'] ?? '') ?></div>
            </div>
        </div>
        <p class="form-hint mb-3">
            <?= $isEdit
                ? 'Leave both password fields blank to keep the current password. Otherwise at least 8 characters with uppercase, lowercase and digit.'
                : 'At least 8 characters, with an uppercase letter, a lowercase letter and a digit.' ?>
        </p>

        <div class="flex">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create User' ?></button>
            <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=users">Cancel</a>
        </div>
    </form>
</article>
