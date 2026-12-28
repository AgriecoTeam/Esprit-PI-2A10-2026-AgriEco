<?php
if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$eventId = (int) $event->getId();
$startTs = strtotime($event->getStartDatetime());
$dateLabel = $startTs !== false ? date('D, d M Y · H:i', $startTs) : $event->getStartDatetime();
$dayNum = $startTs !== false ? date('d', $startTs) : '--';
$monthAbbr = $startTs !== false ? strtoupper(date('M', $startTs)) : '';
$seatsLeft = $event->getSeatsLeft();
$isPast = $event->isPast();
$detailUrl = BASE_URL . '/index.php?action=events_show&id=' . $eventId;
?>
<article class="card card-hover ev-card ae-clickable-card<?= $event->isFeatured() && !$isPast ? ' is-featured' : '' ?>">
    <div class="ev-card-media-link">
        <?php if ($event->getImagePath()): ?>
            <img
                class="ev-card-img"
                src="<?= $esc(BASE_URL . '/' . ltrim($event->getImagePath(), '/')) ?>"
                alt="<?= $esc($event->getTitle()) ?>"
                loading="lazy"
            >
        <?php else: ?>
            <img
                class="ev-card-img ev-card-placeholder-img"
                src="<?= $esc(BASE_URL . '/assets/images/event-placeholder.webp') ?>"
                alt="<?= $esc($event->getTitle()) ?>"
                loading="lazy"
            >
        <?php endif; ?>
        <div class="ev-date-badge" aria-hidden="true">
            <strong><?= $esc($dayNum) ?></strong>
            <span><?= $esc($monthAbbr) ?></span>
        </div>
        <?php if ($event->isFeatured() && !$isPast): ?>
            <span class="badge ev-badge-featured">Featured</span>
        <?php elseif ($isPast): ?>
            <span class="badge ev-badge-past">Past</span>
        <?php endif; ?>
    </div>

    <div class="ev-card-body">
        <div class="ev-card-top">
            <span class="ev-cat-tag">
                <?= ae_event_category_icon($event->getCategorySlug(), $event->getCategoryIcon(), 14) ?>
                <span><?= $esc($event->getCategoryName()) ?></span>
            </span>
            <?php if ($event->isFree()): ?>
                <span class="badge badge-write">Free</span>
            <?php else: ?>
                <span class="badge ev-badge-paid"><?= $esc(number_format((float) $event->getPrice(), 2)) ?> DT</span>
            <?php endif; ?>
        </div>

        <h3 class="ev-card-title">
            <a class="ae-stretched-link" href="<?= $esc($detailUrl) ?>">
                <?= $esc($event->getTitle()) ?>
            </a>
        </h3>

        <p class="ev-card-meta">By <strong><?= $esc($event->getOrganizerName()) ?></strong></p>
        <p class="ev-card-meta ev-meta-row"><?= ae_icon('calendar', 14) ?> <span><?= $esc($dateLabel) ?></span></p>
        <p class="ev-card-meta ev-meta-row"><?= ae_icon('map-pin', 14) ?> <span><?= $esc($event->getGovernorate()) ?></span></p>

        <div class="ev-card-footer">
            <?php if ($isPast): ?>
                <span class="text-muted ev-seats-text">Event ended</span>
            <?php elseif ($seatsLeft === null): ?>
                <span class="text-muted ev-seats-text">Unlimited spots · <?= $esc($event->getRegisteredCount()) ?> joined</span>
            <?php elseif ($seatsLeft === 0): ?>
                <span class="badge badge-readonly">Event full</span>
            <?php else: ?>
                <span class="text-muted ev-seats-text"><?= $esc($seatsLeft) ?> seat<?= $seatsLeft === 1 ? '' : 's' ?> left</span>
            <?php endif; ?>
            <a class="btn btn-primary btn-sm ev-card-details-btn" href="<?= $esc($detailUrl) ?>">View details</a>
        </div>
    </div>
</article>
