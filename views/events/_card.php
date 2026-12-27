<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$eventId = (int) $event->getId();
$startTs = strtotime($event->getStartDatetime());
$dateLabel = $startTs !== false ? date('D, d M Y · H:i', $startTs) : $event->getStartDatetime();
$seatsLeft = $event->getSeatsLeft();
$isPast = $event->isPast();
?>
<article class="card card-hover ev-card<?= $event->isFeatured() && !$isPast ? ' is-featured' : '' ?>">
    <a class="ev-card-media-link" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($eventId) ?>">
        <?php if ($event->getImagePath()): ?>
            <img
                class="ev-card-img"
                src="<?= $esc(BASE_URL . '/' . ltrim($event->getImagePath(), '/')) ?>"
                alt="<?= $esc($event->getTitle()) ?>"
                loading="lazy"
            >
        <?php else: ?>
            <div class="ev-card-placeholder" aria-hidden="true">
                <span class="ev-card-emoji"><?= $esc($event->getCategoryIcon()) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($event->isFeatured() && !$isPast): ?>
            <span class="badge ev-badge-featured">Featured</span>
        <?php elseif ($isPast): ?>
            <span class="badge ev-badge-past">Past</span>
        <?php endif; ?>
    </a>

    <div class="ev-card-body">
        <div class="ev-card-top">
            <span class="ev-cat-tag"><?= $esc($event->getCategoryIcon()) ?> <?= $esc($event->getCategoryName()) ?></span>
            <?php if ($event->isFree()): ?>
                <span class="badge badge-write">Free</span>
            <?php else: ?>
                <span class="badge ev-badge-paid"><?= $esc(number_format((float) $event->getPrice(), 2)) ?> DT</span>
            <?php endif; ?>
        </div>

        <h3 class="ev-card-title">
            <a href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($eventId) ?>">
                <?= $esc($event->getTitle()) ?>
            </a>
        </h3>

        <p class="ev-card-meta">By <strong><?= $esc($event->getOrganizerName()) ?></strong></p>
        <p class="ev-card-meta">📅 <?= $esc($dateLabel) ?></p>
        <p class="ev-card-meta">📍 <?= $esc($event->getGovernorate()) ?></p>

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
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($eventId) ?>">Details</a>
        </div>
    </div>
</article>
