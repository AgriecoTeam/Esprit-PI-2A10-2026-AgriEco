<?php
if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$featured = $featured ?? [];
$sections = $sections ?? [];
$filters = $filters ?? ['search' => '', 'chip' => 'all', 'governorate' => ''];
$governorates = $governorates ?? [];
$isLoggedIn = $authController->isAuthenticated();
$isFarmer = $isLoggedIn && $authController->hasRole('agriculteur');

$chips = [
    'all' => 'All',
    'today' => 'Today',
    'week' => 'This week',
    'free' => 'Free only',
];

$buildChipUrl = static function (string $chipKey) use ($filters): string {
    $params = ['action' => 'events', 'chip' => $chipKey];
    if ($filters['search'] !== '') {
        $params['search'] = $filters['search'];
    }
    if ($filters['governorate'] !== '') {
        $params['governorate'] = $filters['governorate'];
    }
    return BASE_URL . '/index.php?' . http_build_query($params);
};

$hasActiveFilters = $filters['search'] !== '' || $filters['chip'] !== 'all' || $filters['governorate'] !== '';
?>
<section class="ev-hero-banner">
    <div
        class="ev-hero-bg"
        style="background-image: url('<?= $esc(BASE_URL . '/assets/images/hero-events.webp') ?>');"
        data-parallax="0.14"
        aria-hidden="true"
    ></div>
    <div class="ev-hero-scrim" aria-hidden="true"></div>
    <div class="container ev-hero-inner">
        <div class="page-header mb-0">
            <div>
                <h1>Agricultural Events</h1>
                <p class="text-muted">Discover fairs, workshops, seed exchanges and farm open days near you.</p>
            </div>
            <div class="flex">
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_archive">Past events</a>
                <?php if ($isLoggedIn): ?>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=my_registrations">My registrations</a>
                <?php endif; ?>
                <?php if ($isFarmer): ?>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=my_events">My events</a>
                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=events_create">+ Publish event</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<div class="container page-wrap">
    <section class="card ev-filter-bar mb-3" aria-label="Search and filter events">
        <form method="get" action="<?= BASE_URL ?>/index.php" class="ev-filter-form" novalidate>
            <input type="hidden" name="action" value="events">
            <input type="hidden" name="chip" value="<?= $esc($filters['chip']) ?>">

            <div class="ev-filter-inputs">
                <div class="ev-search-field ae-search-wrap">
                    <span class="ae-search-ic" aria-hidden="true"><?= ae_icon('search', 17) ?></span>
                    <label class="visually-hidden" for="ev-search">Search events</label>
                    <input
                        type="search"
                        id="ev-search"
                        name="search"
                        class="form-control ae-search-input"
                        placeholder="Search by title, location or organizer..."
                        value="<?= $esc($filters['search']) ?>"
                    >
                </div>

                <div class="ev-gov-field">
                    <label class="visually-hidden" for="ev-governorate">Governorate</label>
                    <select id="ev-governorate" name="governorate" class="form-control">
                        <option value="">All governorates</option>
                        <?php foreach ($governorates as $gov): ?>
                            <option value="<?= $esc($gov) ?>"<?= $filters['governorate'] === $gov ? ' selected' : '' ?>>
                                <?= $esc($gov) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Search</button>
                <?php if ($hasActiveFilters): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=events">Reset</a>
                <?php endif; ?>
            </div>

            <div class="ev-chips" data-chip-bar role="group" aria-label="Quick filters">
                <span class="ae-chip-pill" aria-hidden="true"></span>
                <?php foreach ($chips as $key => $label): ?>
                    <a
                        class="ev-chip<?= $filters['chip'] === $key ? ' active' : '' ?>"
                        href="<?= $esc($buildChipUrl($key)) ?>"
                    >
                        <?= $esc($label) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </form>
    </section>

    <div class="ev-results-wrap ae-filter-results">
    <?php if (empty($featured) && empty($sections)): ?>
        <section class="card text-center ev-empty-state ae-empty-state" data-reveal="fade">
            <div class="ae-empty-icon" aria-hidden="true"><?= ae_icon('calendar-x', 32) ?></div>
            <h2>No events match these filters</h2>
            <p class="text-muted">
                <?= $hasActiveFilters
                    ? 'Try clearing your search or switching filters to see more agricultural events.'
                    : 'No approved upcoming events are scheduled right now. Check back soon or browse past events.' ?>
            </p>
            <div class="ae-empty-actions">
                <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=events">Clear filters</a>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=events_archive">Browse past events</a>
            </div>
        </section>
    <?php else: ?>
        <?php if (!empty($featured)): ?>
            <section class="ev-row-section mb-3" aria-label="Featured events">
                <div class="flex flex-between mb-2">
                    <h2 class="mb-0 ev-featured-heading">
                        <span class="ev-featured-bar" aria-hidden="true"></span>
                        <span>Featured</span>
                    </h2>
                    <div class="ev-row-controls">
                        <button type="button" class="btn btn-outline btn-sm ev-scroll-btn" data-scroll-dir="-1" data-scroll-target="row-featured" aria-label="Scroll Featured left">&larr;</button>
                        <button type="button" class="btn btn-outline btn-sm ev-scroll-btn" data-scroll-dir="1" data-scroll-target="row-featured" aria-label="Scroll Featured right">&rarr;</button>
                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events&amp;view=all">See all</a>
                    </div>
                </div>
                <div id="row-featured" class="ev-scroll-row">
                    <?php foreach ($featured as $event): ?>
                        <?php require __DIR__ . '/_card.php'; ?>
                    <?php endforeach; ?>
                </div>
                <div class="ev-carousel-dots" id="ev-featured-dots" aria-label="Featured events pagination"></div>
            </section>
        <?php endif; ?>

        <?php foreach ($sections as $section): ?>
            <?php
            $category = $section['category'];
            $catEvents = $section['events'];
            $rowId = 'row-cat-' . (int) $category->getId();
            $seeAllParams = [
                'action' => 'events',
                'view' => 'all',
                'category_id' => (int) $category->getId(),
            ];
            if ($filters['search'] !== '') {
                $seeAllParams['search'] = $filters['search'];
            }
            if ($filters['chip'] !== 'all') {
                $seeAllParams['chip'] = $filters['chip'];
            }
            if ($filters['governorate'] !== '') {
                $seeAllParams['governorate'] = $filters['governorate'];
            }
            ?>
            <section class="ev-row-section mb-3" data-reveal="rise" aria-label="<?= $esc($category->getName()) ?>">
                <div class="flex flex-between mb-2">
                    <h2 class="mb-0 ev-section-heading">
                        <?= ae_event_category_icon($category->getSlug(), $category->getIcon(), 20, 'ev-heading-ic') ?>
                        <span><?= $esc($category->getName()) ?></span>
                    </h2>
                    <div class="ev-row-controls">
                        <button type="button" class="btn btn-outline btn-sm ev-scroll-btn" data-scroll-dir="-1" data-scroll-target="<?= $esc($rowId) ?>" aria-label="Scroll <?= $esc($category->getName()) ?> left">&larr;</button>
                        <button type="button" class="btn btn-outline btn-sm ev-scroll-btn" data-scroll-dir="1" data-scroll-target="<?= $esc($rowId) ?>" aria-label="Scroll <?= $esc($category->getName()) ?> right">&rarr;</button>
                        <a class="btn btn-outline btn-sm" href="<?= $esc(BASE_URL . '/index.php?' . http_build_query($seeAllParams)) ?>">See all</a>
                    </div>
                </div>
                <div id="<?= $esc($rowId) ?>" class="ev-scroll-row">
                    <?php foreach ($catEvents as $event): ?>
                        <?php require __DIR__ . '/_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</div>
