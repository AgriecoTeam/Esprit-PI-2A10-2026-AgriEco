<?php

/*
 * Back office: dashboard + user management.
 * Variables from index.php (action=admin):
 *   $user, $allUsers (UserModel[]), $totalUsers, $totalAdmins, $totalRegular, $csrfToken.
 */

require_once __DIR__ . '/partials/helpers.php';

$allUsers = $allUsers ?? [];
$totalUsers = $totalUsers ?? count($allUsers);
$currentAdminId = (int) ($_SESSION['user_id'] ?? 0);

/* Accounts per role, computed from the list the controller already provides. */
$roles = ['farmer', 'client', 'association', 'admin'];
$roleCounts = array_fill_keys($roles, 0);

foreach ($allUsers as $listedUser) {
    if (isset($roleCounts[$listedUser->getRole()])) {
        $roleCounts[$listedUser->getRole()]++;
    }
}

$adminCount = $roleCounts['admin'];

ob_start();

?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">User Management</h1>
        <p class="text-muted mb-0">Review accounts, roles and permissions.</p>
    </div>
    <a class="btn btn-primary" href="index.php?action=addUser">+ Add User</a>
</div>

<section class="card mb-3" aria-label="Total accounts">
    <div class="stat-card">
        <span class="stat-label">Total accounts</span>
        <span class="stat-value"><?= e($totalUsers) ?></span>
    </div>
</section>

<section class="grid grid-4 mb-3" aria-label="Accounts by role">
    <?php foreach ($roles as $roleOption): ?>
        <article class="card stat-card">
            <span class="stat-label"><?= roleBadge($roleOption) ?></span>
            <span class="stat-value"><?= e($roleCounts[$roleOption]) ?></span>
        </article>
    <?php endforeach; ?>
</section>

<?php /* Search / filter bar: hidden until assets/js/users-table.js loads (progressive enhancement). */ ?>
<section class="card mb-3" id="users-filter" aria-label="Search and filter users" hidden>
    <div class="inline-form" style="justify-content:space-between;">
        <div class="inline-form" style="flex:1;min-width:260px;">
            <label class="visually-hidden" for="users-search">Search by name, email or phone</label>
            <input
                type="search"
                id="users-search"
                class="form-control form-control-sm"
                placeholder="Search name, email or phone..."
                style="max-width:300px;"
            >

            <label class="visually-hidden" for="users-role-filter">Filter by role</label>
            <select id="users-role-filter" class="form-control form-control-sm" style="max-width:190px;">
                <option value="">All roles</option>
                <?php foreach ($roles as $roleOption): ?>
                    <option value="<?= e($roleOption) ?>"><?= e(roleLabel($roleOption)) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="button" id="users-reset" class="btn btn-outline btn-sm" hidden>Reset</button>
        </div>

        <span class="text-muted" id="users-count" style="font-size:0.9rem;" aria-live="polite"></span>
    </div>
</section>

<section aria-label="Users list">
    <div class="table-wrapper">
        <table class="table" id="users-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Phone</th>
                    <th scope="col">Role</th>
                    <th scope="col">Created</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($allUsers)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No users found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($allUsers as $listedUser): ?>
                        <?php
                        $rowId = (int) $listedUser->getId();
                        $rowRole = $listedUser->getRole();
                        $isSelf = $rowId === $currentAdminId;
                        $isLastAdmin = $rowRole === 'admin' && $adminCount <= 1;
                        $searchText = mb_strtolower(
                            $listedUser->getUsername() . ' ' . $listedUser->getMail() . ' ' . $listedUser->getPhoneNum(),
                            'UTF-8'
                        );
                        ?>
                        <tr data-user-row data-role="<?= e($rowRole) ?>" data-search="<?= e($searchText) ?>">
                            <td><?= e($rowId) ?></td>
                            <td>
                                <strong><?= e($listedUser->getUsername()) ?></strong>
                                <?php if ($isSelf): ?>
                                    <span class="text-muted">(you)</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($listedUser->getMail()) ?></td>
                            <td><?= e($listedUser->getPhoneNum()) ?></td>
                            <td><?= roleBadge($rowRole) ?></td>
                            <td><?= e(formatDate($listedUser->getCreatedAt())) ?></td>
                            <td>
                                <div class="inline-form">
                                    <a class="btn btn-secondary btn-sm" href="index.php?action=editUser&amp;id=<?= e($rowId) ?>">Edit</a>
                                    <?php if (!$isSelf && !$isLastAdmin): ?>
                                        <a class="btn btn-danger btn-sm" href="#delete-<?= e($rowId) ?>">Delete</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr id="users-no-match" hidden>
                        <td colspan="7" class="text-center text-muted">No users match your criteria.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php
/*
 * Delete confirmation: one CSS-only dialog per deletable user (opened through :target).
 * It needs no JavaScript, so it works under the "script-src 'self'" Content-Security-Policy.
 */
?>
<?php foreach ($allUsers as $listedUser): ?>
    <?php
    $rowId = (int) $listedUser->getId();
    $rowRole = $listedUser->getRole();

    if ($rowId === $currentAdminId || ($rowRole === 'admin' && $adminCount <= 1)) {
        continue;
    }
    ?>
    <div class="modal" id="delete-<?= e($rowId) ?>" role="dialog" aria-modal="true" aria-labelledby="delete-title-<?= e($rowId) ?>">
        <a class="modal-backdrop" href="#close" aria-label="Close dialog"></a>

        <article class="card modal-card">
            <h2 id="delete-title-<?= e($rowId) ?>">Confirm deletion</h2>

            <div class="alert alert-warning" role="alert">
                Are you sure you want to permanently delete <strong><?= e($listedUser->getUsername()) ?></strong>?
                This action cannot be undone.
            </div>

            <dl class="meta-list">
                <dt>ID</dt>
                <dd><?= e($rowId) ?></dd>

                <dt>Name</dt>
                <dd><?= e($listedUser->getUsername()) ?></dd>

                <dt>Email</dt>
                <dd><?= e($listedUser->getMail()) ?></dd>

                <dt>Role</dt>
                <dd><?= roleBadge($rowRole) ?></dd>
            </dl>

            <div class="flex mt-3">
                <form class="inline-form" method="post" action="index.php?action=deleteUser">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken ?? getCsrfToken()) ?>">
                    <input type="hidden" name="id" value="<?= e($rowId) ?>">
                    <button type="submit" class="btn btn-danger">Confirm delete</button>
                </form>

                <a class="btn btn-outline" href="#close">Cancel</a>
            </div>
        </article>
    </div>
<?php endforeach; ?>

<style>
[hidden] {
    display: none !important;
}

.modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1000;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.modal:target {
    display: flex;
}

.modal-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(20, 30, 24, 0.55);
    backdrop-filter: blur(4px);
}

.modal-card {
    position: relative;
    width: 100%;
    max-width: 560px;
    max-height: 90vh;
    overflow-y: auto;
    border-top-color: var(--danger);
    box-shadow: var(--shadow-lg);
}
</style>
<?php

$content = ob_get_clean();
$title = 'User Management';
$activePage = 'dashboard';
$extraScripts = ['assets/js/users-table.js'];

require __DIR__ . '/layout_admin.php';
