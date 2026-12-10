<?php

/*
 * Back office: users list with search, role filter and pagination.
 * Variables from index.php (action=admin_users):
 *   $users (UserModel[] for the current page), $totalUsers, $filteredTotal, $roleCounts,
 *   $search, $roleFilter, $page, $perPage, $totalPages, $csrfToken.
 */

require_once __DIR__ . '/../partials/helpers.php';

$users = $users ?? [];
$totalUsers = (int) ($totalUsers ?? 0);
$filteredTotal = (int) ($filteredTotal ?? count($users));
$roleCounts = $roleCounts ?? [];
$roles = ['farmer', 'client', 'association', 'admin'];
$search = (string) ($search ?? '');
$roleFilter = (string) ($roleFilter ?? '');
$page = max(1, (int) ($page ?? 1));
$perPage = max(1, (int) ($perPage ?? 10));
$totalPages = max(1, (int) ($totalPages ?? 1));
$adminCount = (int) ($roleCounts['admin'] ?? 0);
$currentAdminId = (int) ($_SESSION['user_id'] ?? 0);

$buildQuery = static function (array $overrides = []) use ($search, $roleFilter, $page): string {
    $params = array_merge([
        'action' => 'admin_users',
        'search' => $search,
        'role'   => $roleFilter,
        'page'   => $page,
    ], $overrides);

    if (($params['search'] ?? '') === '') {
        unset($params['search']);
    }
    if (($params['role'] ?? '') === '') {
        unset($params['role']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    return 'index.php?' . http_build_query($params);
};

$startItem = $filteredTotal > 0 ? (($page - 1) * $perPage) + 1 : 0;
$endItem = $filteredTotal > 0 ? min($filteredTotal, $page * $perPage) : 0;

ob_start();

?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">Users</h1>
        <p class="text-muted mb-0">Manage platform accounts and roles.</p>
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
            <span class="stat-value"><?= e($roleCounts[$roleOption] ?? 0) ?></span>
        </article>
    <?php endforeach; ?>
</section>

<section class="card mb-3" aria-label="Search and filter users">
    <form class="inline-form" method="get" action="index.php" style="justify-content:space-between;">
        <input type="hidden" name="action" value="admin_users">

        <div class="inline-form" style="flex:1;min-width:260px;">
            <label class="visually-hidden" for="users-search">Search by name, email or phone</label>
            <input
                type="search"
                id="users-search"
                name="search"
                class="form-control form-control-sm"
                placeholder="Search name, email or phone..."
                value="<?= e($search) ?>"
                style="max-width:300px;"
            >

            <label class="visually-hidden" for="users-role-filter">Filter by role</label>
            <select id="users-role-filter" name="role" class="form-control form-control-sm" style="max-width:190px;">
                <option value="">All roles</option>
                <?php foreach ($roles as $roleOption): ?>
                    <option value="<?= e($roleOption) ?>"<?= $roleFilter === $roleOption ? ' selected' : '' ?>><?= e(roleLabel($roleOption)) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn btn-primary btn-sm">Filter</button>

            <?php if ($search !== '' || $roleFilter !== ''): ?>
                <a class="btn btn-outline btn-sm" href="index.php?action=admin_users">Reset</a>
            <?php endif; ?>
        </div>

        <span class="text-muted" style="font-size:0.9rem;">
            Showing <?= e($startItem) ?>–<?= e($endItem) ?> of <?= e($filteredTotal) ?>
        </span>
    </form>
</section>

<section aria-label="Users list">
    <div class="table-wrapper">
        <table class="table">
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
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No users match your criteria.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $listedUser): ?>
                        <?php
                        $rowId = (int) $listedUser->getId();
                        $rowRole = $listedUser->getRole();
                        $isSelf = $rowId === $currentAdminId;
                        $isLastAdmin = $rowRole === 'admin' && $adminCount <= 1;
                        ?>
                        <tr>
                            <td><?= e($rowId) ?></td>
                            <td>
                                <a href="index.php?action=admin_users_show&amp;id=<?= e($rowId) ?>">
                                    <strong><?= e($listedUser->getUsername()) ?></strong>
                                </a>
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
                                    <a class="btn btn-outline btn-sm" href="index.php?action=admin_users_show&amp;id=<?= e($rowId) ?>">View</a>
                                    <a class="btn btn-secondary btn-sm" href="index.php?action=editUser&amp;id=<?= e($rowId) ?>">Edit</a>
                                    <?php if (!$isSelf && !$isLastAdmin): ?>
                                        <a class="btn btn-danger btn-sm" href="index.php?action=admin_users_delete&amp;id=<?= e($rowId) ?>">Delete</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($totalPages > 1): ?>
    <nav class="flex flex-between mt-3" aria-label="Users pagination">
        <span class="text-muted">Page <?= e($page) ?> of <?= e($totalPages) ?></span>

        <div class="inline-form">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline btn-sm" href="<?= e($buildQuery(['page' => $page - 1])) ?>">Previous</a>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="btn btn-primary btn-sm" aria-current="page"><?= e($p) ?></span>
                <?php else: ?>
                    <a class="btn btn-outline btn-sm" href="<?= e($buildQuery(['page' => $p])) ?>"><?= e($p) ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a class="btn btn-outline btn-sm" href="<?= e($buildQuery(['page' => $page + 1])) ?>">Next</a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
<?php

$content = ob_get_clean();
$title = 'Users';
$activePage = 'users';

require __DIR__ . '/../layout_admin.php';
