<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$tab = $tab ?? 'queue';
$stats = $stats ?? ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'participants' => 0];
$events = $events ?? [];
$categories = $categories ?? [];
$statuses = $statuses ?? ['pending', 'approved', 'rejected', 'cancelled'];
$search = (string) ($search ?? '');
$statusFilter = (string) ($statusFilter ?? '');
$categoryId = (int) ($categoryId ?? 0);
$dateFilter = (string) ($dateFilter ?? '');
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$canWrite = (bool) ($canWrite ?? false);

$statusClasses = [
    'pending' => 'ev-status-pending',
    'approved' => 'badge-write',
    'rejected' => 'badge-readonly',
    'cancelled' => 'ev-status-cancelled',
];

$buildAdminUrl = static function (array $overrides = []) use ($tab, $search, $statusFilter, $categoryId, $dateFilter, $page): string {
    $params = array_merge([
        'action' => 'admin_events',
        'tab' => $tab,
        'search' => $search,
        'status' => $statusFilter,
        'category_id' => $categoryId,
        'date' => $dateFilter,
        'page' => $page,
    ], $overrides);

    if (($params['search'] ?? '') === '') {
        unset($params['search']);
    }
    if (($params['status'] ?? '') === '') {
        unset($params['status']);
    }
    if ((int) ($params['category_id'] ?? 0) <= 0) {
        unset($params['category_id']);
    }
    if (($params['date'] ?? '') === '') {
        unset($params['date']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    return BASE_URL . '/index.php?' . http_build_query($params);
};
?>
<div class="page-header">
    <div>
        <h1>Events Moderation</h1>
        <p class="text-muted">Review farmer submissions, feature highlights and manage event categories.</p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events">View Public Feed</a>
</div>

<section class="grid grid-4 mb-3 ae-stagger" aria-label="Event statistics">
    <article class="card stat-card">
        <span class="stat-label">Total Events</span>
        <span class="stat-value"><?= $esc($stats['total']) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Pending Review</span>
        <span class="stat-value"><?= $esc($stats['pending']) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Approved</span>
        <span class="stat-value"><?= $esc($stats['approved']) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Rejected / Participants</span>
        <span class="stat-value"><?= $esc($stats['rejected']) ?> <span class="text-muted" style="font-size:1.1rem;">/ <?= $esc($stats['participants']) ?></span></span>
    </article>
</section>

<nav class="flex mb-3" aria-label="Events back office sections">
    <a class="btn btn-sm <?= $tab === 'queue' ? 'btn-primary' : 'btn-outline' ?>" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=queue">
        Moderation Queue (<?= $esc($stats['pending']) ?>)
    </a>
    <a class="btn btn-sm <?= $tab === 'all' ? 'btn-primary' : 'btn-outline' ?>" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=all">
        All Events
    </a>
    <a class="btn btn-sm btn-outline" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=categories">
        Categories
    </a>
</nav>

<?php if ($tab === 'all'): ?>
    <section class="card mb-3" aria-label="Filter events">
        <form class="inline-form" method="get" action="<?= BASE_URL ?>/index.php" novalidate>
            <input type="hidden" name="action" value="admin_events">
            <input type="hidden" name="tab" value="all">

            <label class="visually-hidden" for="adm-ev-search">Search</label>
            <input
                type="search"
                id="adm-ev-search"
                name="search"
                class="form-control form-control-sm"
                placeholder="Title, governorate or organizer..."
                value="<?= $esc($search) ?>"
                style="max-width:240px;"
            >

            <label class="visually-hidden" for="adm-ev-status">Status</label>
            <select id="adm-ev-status" name="status" class="form-control form-control-sm" style="max-width:150px;">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= $esc($st) ?>"<?= $statusFilter === $st ? ' selected' : '' ?>><?= $esc(ucfirst($st)) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="visually-hidden" for="adm-ev-cat">Category</label>
            <select id="adm-ev-cat" name="category_id" class="form-control form-control-sm" style="max-width:190px;">
                <option value="0">All categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $esc($cat->getId()) ?>"<?= $categoryId === (int) $cat->getId() ? ' selected' : '' ?>>
                        <?= $esc($cat->getName()) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="visually-hidden" for="adm-ev-date">Date</label>
            <select id="adm-ev-date" name="date" class="form-control form-control-sm" style="max-width:150px;">
                <option value="">All dates</option>
                <option value="upcoming"<?= $dateFilter === 'upcoming' ? ' selected' : '' ?>>Upcoming</option>
                <option value="past"<?= $dateFilter === 'past' ? ' selected' : '' ?>>Past</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=all">Reset</a>
        </form>
    </section>
<?php endif; ?>

<section aria-label="Events table">
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Title</th>
                    <th scope="col">Organizer</th>
                    <th scope="col">Category</th>
                    <th scope="col">Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Featured</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">No events found in this view.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <?php
                        $evId = (int) $ev->getId();
                        $evStatus = $ev->getStatus();
                        $statusClass = $statusClasses[$evStatus] ?? 'ev-status-cancelled';
                        $startTs = strtotime($ev->getStartDatetime());
                        $dateText = $startTs !== false ? date('d M Y, H:i', $startTs) : $ev->getStartDatetime();
                        ?>
                        <tr>
                            <td><?= $esc($evId) ?></td>
                            <td>
                                <a href="<?= BASE_URL ?>/index.php?action=admin_events_review&amp;id=<?= $esc($evId) ?>">
                                    <strong><?= $esc($ev->getTitle()) ?></strong>
                                </a>
                                <div class="text-muted" style="font-size:0.84rem;">
                                    📍 <?= $esc($ev->getGovernorate()) ?> ·
                                    <?= $ev->isFree() ? 'Free' : $esc(number_format((float) $ev->getPrice(), 2)) . ' DT' ?>
                                </div>
                            </td>
                            <td><?= $esc($ev->getOrganizerName()) ?></td>
                            <td><?= $esc($ev->getCategoryIcon() . ' ' . $ev->getCategoryName()) ?></td>
                            <td class="ae-cell-nowrap"><?= $esc($dateText) ?></td>
                            <td class="ae-cell-nowrap"><span class="badge <?= $esc($statusClass) ?>"><?= $esc(ucfirst($evStatus)) ?></span></td>
                            <td class="ae-cell-nowrap">
                                <?php if ($canWrite): ?>
                                    <form class="ae-inline-form-single" method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_feature" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="event_id" value="<?= $esc($evId) ?>">
                                        <input type="hidden" name="tab" value="<?= $esc($tab) ?>">
                                        <button type="submit" class="btn btn-sm <?= $ev->isFeatured() ? 'btn-secondary' : 'btn-outline' ?>">
                                            <?= $ev->isFeatured() ? '★ Featured' : '☆ Feature' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <?= $ev->isFeatured() ? '★ Yes' : 'No' ?>
                                <?php endif; ?>
                            </td>
                            <td class="ae-cell-nowrap">
                                <div class="ae-actions-row">
                                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events_review&amp;id=<?= $esc($evId) ?>">Review</a>
                                    <?php if ($canWrite): ?>
                                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events_edit&amp;id=<?= $esc($evId) ?>">Edit</a>
                                        <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_delete" class="ae-inline-form-single" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                            <input type="hidden" name="event_id" value="<?= $esc($evId) ?>">
                                            <button
                                                type="submit"
                                                class="btn btn-text-danger btn-sm"
                                                data-delete-trigger
                                                data-entity="event"
                                                data-action="<?= BASE_URL ?>/index.php?action=admin_events_delete"
                                                data-id-field="event_id"
                                                data-id="<?= $esc($evId) ?>"
                                                data-name="<?= $esc($ev->getTitle()) ?>"
                                                data-category="<?= $esc($ev->getCategoryName()) ?>"
                                                data-date="<?= $esc($dateText) ?>"
                                                data-status="<?= $esc(ucfirst($evStatus)) ?>"
                                                data-status-class="<?= $esc($statusClass) ?>"
                                                data-csrf="<?= $esc($csrfToken ?? '') ?>"
                                                data-extras="<?= $esc(json_encode(['tab' => $tab, 'search' => $search, 'status' => $statusFilter, 'category_id' => $categoryId ?: '', 'date' => $dateFilter, 'page' => $page > 1 ? $page : ''], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP)) ?>"
                                            >Delete</button>
                                        </form>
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
    <nav class="flex flex-between mt-3" aria-label="Admin events pagination">
        <span class="text-muted">Page <?= $esc($page) ?> of <?= $esc($totalPages) ?></span>
        <div class="inline-form">
            <?php if ($page > 1): ?>
                <a class="btn btn-outline btn-sm" href="<?= $esc($buildAdminUrl(['page' => $page - 1])) ?>">Previous</a>
            <?php endif; ?>
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === $page): ?>
                    <span class="btn btn-primary btn-sm" aria-current="page"><?= $esc($p) ?></span>
                <?php else: ?>
                    <a class="btn btn-outline btn-sm" href="<?= $esc($buildAdminUrl(['page' => $p])) ?>"><?= $esc($p) ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?>
                <a class="btn btn-outline btn-sm" href="<?= $esc($buildAdminUrl(['page' => $page + 1])) ?>">Next</a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
