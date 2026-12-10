<?php

/*
 * Shared add / edit user form (back office).
 * Expected from the including view: $isEdit (bool), $error (string), $old (array),
 * $csrfToken, and $editUser (UserModel) when $isEdit is true.
 */

require_once __DIR__ . '/helpers.php';

$isEdit = (bool) ($isEdit ?? false);
$error = (string) ($error ?? '');
$old = is_array($old ?? null) ? $old : [];
$csrfToken = $csrfToken ?? getCsrfToken();

if ($isEdit) {
    $userId = (int) $editUser->getId();
    $defaults = [
        'name'      => $editUser->getName(),
        'fam_name'  => $editUser->getFamName(),
        'phone_num' => $editUser->getPhoneNum(),
        'address'   => (string) $editUser->getAddress(),
        'mail'      => $editUser->getMail(),
        'role'      => $editUser->getRole(),
    ];
    $formAction = 'index.php?action=editUser&id=' . $userId;
} else {
    $userId = 0;
    $defaults = [
        'name' => '', 'fam_name' => '', 'phone_num' => '',
        'address' => '', 'mail' => '', 'role' => 'client',
    ];
    $formAction = 'index.php?action=addUser';
}

/* Submitted values win over stored values (so nothing is lost after a validation error). */
$val = static fn(string $key): string => (string) ($old[$key] ?? $defaults[$key] ?? '');

$roleOptions = ['farmer', 'client', 'association', 'admin'];
$selectedRole = $val('role');

?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0"><?= $isEdit ? 'Edit User' : 'Add User' ?></h1>
        <p class="text-muted mb-0">
            <?php if ($isEdit): ?>
                Account #<?= e($userId) ?> — member since <?= e(formatDate($editUser->getCreatedAt())) ?>
            <?php else: ?>
                Create a new AgriEco user account.
            <?php endif; ?>
        </p>
    </div>
    <a class="btn btn-outline" href="index.php?action=admin">Back to Users</a>
</div>

<article class="card" style="max-width:680px;">
    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert" style="margin-top:0;">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($formAction) ?>" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= e($userId) ?>">
        <?php endif; ?>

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
                    value="<?= e($val('name')) ?>"
                    maxlength="100"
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
                    value="<?= e($val('fam_name')) ?>"
                    maxlength="100"
                >
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="mail">Email address</label>
                <input
                    type="email"
                    id="mail"
                    name="mail"
                    class="form-control"
                    data-label="Email"
                    data-validate="requis|email"
                    value="<?= e($val('mail')) ?>"
                    maxlength="150"
                    autocomplete="off"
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
                    value="<?= e($val('phone_num')) ?>"
                    maxlength="20"
                >
            </div>
        </div>

        <div class="form-group">
            <label for="address">Address (optional)</label>
            <input
                type="text"
                id="address"
                name="address"
                class="form-control"
                value="<?= e($val('address')) ?>"
                maxlength="255"
            >
        </div>

        <div class="form-group">
            <label for="role">Role</label>
            <select
                id="role"
                name="role"
                class="form-control"
                data-label="Role"
                data-validate="requis|dansListe:admin,farmer,client,association"
            >
                <?php foreach ($roleOptions as $roleOption): ?>
                    <option value="<?= e($roleOption) ?>"<?= $selectedRole === $roleOption ? ' selected' : '' ?>>
                        <?= e(roleLabel($roleOption)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password"><?= $isEdit ? 'New password (optional)' : 'Password' ?></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    data-label="Password"
                    data-validate="<?= $isEdit ? 'motDePasse' : 'requis|motDePasse' ?>"
                    autocomplete="new-password"
                >
            </div>

            <div class="form-group">
                <label for="confirm_password"><?= $isEdit ? 'Confirm new password' : 'Confirm password' ?></label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    class="form-control"
                    data-label="Confirm password"
                    data-validate="<?= $isEdit ? 'identique:password' : 'requis|identique:password' ?>"
                    data-message="Passwords do not match."
                    autocomplete="new-password"
                >
            </div>
        </div>
        <p class="form-hint" style="margin-bottom:1.5rem;">
            <?= $isEdit
                ? 'Leave both password fields blank to keep the current password. Otherwise use at least 8 characters with an uppercase letter, a lowercase letter and a digit.'
                : 'At least 8 characters, with an uppercase letter, a lowercase letter and a digit.' ?>
        </p>

        <div class="flex">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save changes' : 'Create user' ?></button>
            <a class="btn btn-outline" href="index.php?action=admin">Cancel</a>
        </div>
    </form>
</article>
