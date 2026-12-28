<?php
if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$events = $events ?? [];
$categories = $categories ?? [];
$governorates = $governorates ?? [];
$filters = $filters ?? ['search' => '', 'chip' => 'all', 'governorate' => ''];
$categoryId = (int) ($categoryId ?? 0);
$archive = (bool) ($archive ?? false);
$page = max(1, (int) ($page ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$total = (int) ($total ?? count($events));

$baseAction = $archive ? 'events_archive' : 'events';
$chips = [
    'all' => 'All',
    'today' => 'Today',
    'week' => 'This week',
    'free' => 'Free only',
];

$buildUrl = static function (array $overrides = []) use ($baseAction, $archive, $filters, $categoryId, $page): string {
    $params = array_merge([
        'action' => $baseAction,
        'view' => $archive ? '' : 'all',
        'search' => $filters['search'],
        'chip' => $filters['chip'],
        'governorate' => $filters['governorate'],
        'category_id' => $categoryId,
        'page' => $page,
    ], $overrides);

    if (($params['view'] ?? '') === '') {
        unset($params['view']);
    }
    if (($params['search'] ?? '') === '') {
        unset($params['search']);
    }
    if (($params['chip'] ?? 'all') === 'all') {
        unset($params['chip']);
    }
    if (($params['governorate'] ?? '') === '') {
        unset($params['governorate']);
    }
    if ((int) ($params['category_id'] ?? 0) <= 0) {
        unset($params['category_id']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }

    return BASE_URL . '/index.php?' . http_build_query($params);
};
?>
<div class="container page-wrap">
    <div class="page-header">
        <div>
            <h1><?= $archive ? 'Past Events Archive' : 'Browse Events' ?></h1>
            <p class="text-muted">
                <?= $archive
                    ? 'Completed agricultural events. Registration is closed for past events.'
                    : $esc($total) . ' upcoming event' . ($total === 1 ? '' : 's') . ' found.' ?>
            </p>
        </div>
        <div class="flex">
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events">Back to Feed</a>
            <?php if ($archive): ?>
                <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=events&amp;view=all">Upcoming events</a>
            <?php else: ?>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_archive">Past events</a>
            <?php endif; ?>
        </div>
    </div>

    <section class="card ev-filter-bar mb-3" aria-label="Filter events">
        <form method="get" action="<?= BASE_URL ?>/index.php" class="ev-filter-form" novalidate>
            <input type="hidden" name="action" value="<?= $esc($baseAction) ?>">
            <?php if (!$archive): ?>
                <input type="hidden" name="view" value="all">
            <?php endif; ?>
            <input type="hidden" name="chip" value="<?= $esc($filters['chip']) ?>">

            <div class="ev-filter-inputs">
                <div class="ev-search-field ae-search-wrap">
                    <span class="ae-search-ic" aria-hidden="true"><?= ae_icon('search', 17) ?></span>
                    <label class="visually-hidden" for="ev-list-search">Search events</label>
                    <input
                        type="search"
                        id="ev-list-search"
                        name="search"
                        class="form-control ae-search-input"
                        placeholder="Search by title, location or organizer..."
                        value="<?= $esc($filters['search']) ?>"
                    >
                </div>

                <div>
                    <label class="visually-hidden" for="ev-list-category">Category</label>
                    <select id="ev-list-category" name="category_id" class="form-control">
                        <option value="0">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $esc($cat->getId()) ?>"<?= $categoryId === (int) $cat->getId() ? ' selected' : '' ?>>
                                <?= $esc($cat->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="visually-hidden" for="ev-list-gov">Governorate</label>
                    <select id="ev-list-gov" name="governorate" class="form-control">
                        <option value="">All governorates</option>
                        <?php foreach ($governorates as $gov): ?>
                            <option value="<?= $esc($gov) ?>"<?= $filters['governorate'] === $gov ? ' selected' : '' ?>>
                                <?= $esc($gov) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Filter</button>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=<?= $esc($baseAction) ?><?= $archive ? '' : '&amp;view=all' ?>">Reset</a>
            </div>

            <?php if (!$archive): ?>
                <div class="ev-chips" data-chip-bar role="group" aria-label="Quick filters">
                    <span class="ae-chip-pill" aria-hidden="true"></span>
                    <?php foreach ($chips as $key => $label): ?>
                        <a
                            class="ev-chip<?= $filters['chip'] === $key ? ' active' : '' ?>"
                            href="<?= $esc($buildUrl(['chip' => $key, 'page' => 1])) ?>"
                        >
                            <?= $esc($label) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </form>
    </section>

    <div class="ev-results-wrap ae-filter-results">
    <?php if (empty($events)): ?>
        <section class="card text-center ev-empty-state ae-empty-state" data-reveal="fade">
            <div class="ae-empty-icon" aria-hidden="true"><?= ae_icon('calendar-x', 32) ?></div>
            <h2>No events match these filters</h2>
            <p class="text-muted">Try adjusting your category, location or search keywords.</p>
            <div class="ae-empty-actions">
                <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=<?= $esc($baseAction) ?><?= $archive ? '' : '&amp;view=all' ?>">Clear filters</a>
            </div>
        </section>
    <?php else: ?>
        <div class="grid grid-3 ae-stagger">
            <?php foreach ($events as $event): ?>
                <?php require __DIR__ . '/_card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="flex flex-between mt-3" aria-label="Events pagination">
                <span class="text-muted">Page <?= $esc($page) ?> of <?= $esc($totalPages) ?></span>
                <div class="inline-form">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-outline btn-sm" href="<?= $esc($buildUrl(['page' => $page - 1])) ?>">Previous</a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <span class="btn btn-primary btn-sm" aria-current="page"><?= $esc($p) ?></span>
                        <?php else: ?>
                            <a class="btn btn-outline btn-sm" href="<?= $esc($buildUrl(['page' => $p])) ?>"><?= $esc($p) ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-outline btn-sm" href="<?= $esc($buildUrl(['page' => $page + 1])) ?>">Next</a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
    </div>
</div>
