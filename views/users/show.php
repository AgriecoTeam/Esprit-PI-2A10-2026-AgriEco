<?php

/*
 * Back office: user details.
 * Variables from index.php (action=admin_users_show): $showUser (UserModel), $canDelete (bool), $deleteBlockReason (string).
 */

require_once __DIR__ . '/../partials/helpers.php';

$userId = (int) $showUser->getId();
$userRole = $showUser->getRole();
$address = trim((string) $showUser->getAddress());
$canDelete = (bool) ($canDelete ?? false);
$deleteBlockReason = (string) ($deleteBlockReason ?? '');
$currentAdminId = (int) ($_SESSION['user_id'] ?? 0);

ob_start();

?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">User Details</h1>
        <p class="text-muted mb-0">Account #<?= e($userId) ?> — <?= e($showUser->getUsername()) ?></p>
    </div>
    <a class="btn btn-outline" href="index.php?action=admin_users">Back to Users</a>
</div>

<article class="card" style="max-width:680px;">
    <div class="card-header">
        <h2 class="card-title">
            <?= e($showUser->getUsername()) ?>
            <?php if ($userId === $currentAdminId): ?>
                <span class="text-muted">(you)</span>
            <?php endif; ?>
        </h2>
        <?= roleBadge($userRole) ?>
    </div>

    <dl class="meta-list">
        <dt>ID</dt>
        <dd><?= e($userId) ?></dd>

        <dt>First name</dt>
        <dd><?= e($showUser->getName()) ?></dd>

        <dt>Family name</dt>
        <dd><?= e($showUser->getFamName()) ?></dd>

        <dt>Email</dt>
        <dd><?= e($showUser->getMail()) ?></dd>

        <dt>Phone</dt>
        <dd><?= e($showUser->getPhoneNum()) ?></dd>

        <dt>Address</dt>
        <dd><?= $address !== '' ? e($address) : '<span class="text-muted">Not provided</span>' ?></dd>

        <dt>Role</dt>
        <dd><?= roleBadge($userRole) ?></dd>

        <dt>Created at</dt>
        <dd><?= e(formatDate($showUser->getCreatedAt(), true)) ?></dd>
    </dl>

    <?php if (!$canDelete && $deleteBlockReason !== ''): ?>
        <div class="alert alert-info mt-3 mb-0" role="status">
            <?= e($deleteBlockReason) ?>
        </div>
    <?php endif; ?>

    <div class="flex mt-3">
        <a class="btn btn-secondary" href="index.php?action=editUser&amp;id=<?= e($userId) ?>">Edit User</a>

        <?php if ($canDelete): ?>
            <a class="btn btn-danger" href="index.php?action=admin_users_delete&amp;id=<?= e($userId) ?>">Delete User</a>
        <?php endif; ?>
    </div>
</article>
<?php

$content = ob_get_clean();
$title = 'User Details';
$activePage = 'users';

require __DIR__ . '/../layout_admin.php';
