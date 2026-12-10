<?php

/*
 * Back office: delete confirmation page.
 * Variables from index.php (action=admin_users_delete):
 *   $targetUser (UserModel), $canDelete (bool), $deleteBlockReason (string), $csrfToken.
 * The form posts to the existing "deleteUser" action.
 */

require_once __DIR__ . '/../partials/helpers.php';

$userId = (int) $targetUser->getId();
$userRole = $targetUser->getRole();
$canDelete = (bool) ($canDelete ?? false);
$deleteBlockReason = (string) ($deleteBlockReason ?? '');
$csrfToken = $csrfToken ?? getCsrfToken();

ob_start();

?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">Confirm Deletion</h1>
        <p class="text-muted mb-0">Review the account before permanently deleting it.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=admin_users">Back to Users</a>
</div>

<article class="card" style="max-width:620px;border-top-color:var(--danger);">
    <?php if (!$canDelete): ?>
        <div class="alert alert-error" role="alert" style="margin-top:0;">
            <?= e($deleteBlockReason !== '' ? $deleteBlockReason : 'This user cannot be deleted.') ?>
        </div>
    <?php else: ?>
        <div class="alert alert-warning" role="alert" style="margin-top:0;">
            Are you sure you want to permanently delete user <strong><?= e($targetUser->getUsername()) ?></strong>?
            This action cannot be undone.
        </div>
    <?php endif; ?>

    <dl class="meta-list">
        <dt>ID</dt>
        <dd><?= e($userId) ?></dd>

        <dt>Name</dt>
        <dd><?= e($targetUser->getUsername()) ?></dd>

        <dt>Email</dt>
        <dd><?= e($targetUser->getMail()) ?></dd>

        <dt>Role</dt>
        <dd><?= roleBadge($userRole) ?></dd>
    </dl>

    <div class="flex mt-3">
        <?php if ($canDelete): ?>
            <form class="inline-form" method="post" action="index.php?action=deleteUser">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($userId) ?>">
                <button type="submit" class="btn btn-danger">Confirm Delete</button>
            </form>
        <?php endif; ?>

        <a class="btn btn-outline" href="index.php?action=admin_users">Cancel</a>
    </div>
</article>
<?php

$content = ob_get_clean();
$title = 'Delete User';
$activePage = 'users';

require __DIR__ . '/../layout_admin.php';
