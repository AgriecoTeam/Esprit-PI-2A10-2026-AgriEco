<?php
if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$eventId = (int) $event->getId();
$isLoggedIn = $authController->isAuthenticated();
$viewerId = (int) ($_SESSION['user_id'] ?? 0);
$isOrganizer = $isLoggedIn && $viewerId === $event->getOrganizerId();
$isAdmin = $isLoggedIn && $authController->hasRole('admin');
$canWrite = (bool) ($canWrite ?? false);
$participationStatus = $participationStatus ?? null;
$isPast = $event->isPast();
$isFull = $event->isFull();
$seatsLeft = $event->getSeatsLeft();
$status = $event->getStatus();

$startTs = strtotime($event->getStartDatetime());
$endTs = strtotime($event->getEndDatetime());
$startLabel = $startTs !== false ? date('D, d M Y · H:i', $startTs) : $event->getStartDatetime();
$endLabel = $endTs !== false ? date('D, d M Y · H:i', $endTs) : $event->getEndDatetime();
?>
<div class="container page-wrap">
    <nav class="ev-breadcrumb mb-2" aria-label="Breadcrumb">
        <a href="<?= BASE_URL ?>/index.php?action=home">Home</a>
        <span aria-hidden="true">&rsaquo;</span>
        <a href="<?= BASE_URL ?>/index.php?action=events">Events</a>
        <span aria-hidden="true">&rsaquo;</span>
        <a href="<?= BASE_URL ?>/index.php?action=events&amp;view=all&amp;category_id=<?= $esc($event->getCategoryId()) ?>">
            <?= $esc($event->getCategoryName()) ?>
        </a>
        <span aria-hidden="true">&rsaquo;</span>
        <span aria-current="page"><?= $esc($event->getTitle()) ?></span>
    </nav>

    <?php if ($status === 'pending'): ?>
        <div class="alert alert-warning" role="status">
            This event is currently <strong>pending administrator approval</strong> and is not visible in the public feed yet.
        </div>
    <?php elseif ($status === 'rejected'): ?>
        <div class="alert alert-error" role="alert">
            <strong>Rejected:</strong> <?= $esc($event->getRejectionReason() ?? 'No reason provided.') ?>
        </div>
    <?php elseif ($status === 'cancelled'): ?>
        <div class="alert alert-error" role="alert">
            This event has been <strong>cancelled</strong> by the organizer.
        </div>
    <?php elseif ($isPast): ?>
        <div class="alert alert-info" role="status">
            This event has ended. Registration is closed.
        </div>
    <?php endif; ?>

    <article class="card ev-detail-card">
        <div class="ev-detail-header">
            <div class="flex mb-2">
                <span class="ev-cat-tag"><?= ae_event_category_icon($event->getCategorySlug(), $event->getCategoryIcon(), 15) ?> <span><?= $esc($event->getCategoryName()) ?></span></span>
                <?php if ($event->isFeatured()): ?>
                    <span class="badge ev-badge-featured">Featured</span>
                <?php endif; ?>
                <?php if ($event->isFree()): ?>
                    <span class="badge badge-write">Free</span>
                <?php else: ?>
                    <span class="badge ev-badge-paid"><?= $esc(number_format((float) $event->getPrice(), 2)) ?> DT</span>
                <?php endif; ?>
            </div>

            <h1 class="mb-1"><?= $esc($event->getTitle()) ?></h1>
            <p class="text-muted mb-2">By <strong><?= $esc($event->getOrganizerName()) ?></strong></p>
        </div>

        <div class="ev-detail-grid">
            <div class="ev-detail-main">
                <div class="ev-detail-media mb-3">
                    <?php if ($event->getImagePath()): ?>
                        <img
                            class="ev-detail-img"
                            src="<?= $esc(BASE_URL . '/' . ltrim($event->getImagePath(), '/')) ?>"
                            alt="<?= $esc($event->getTitle()) ?>"
                        >
                    <?php else: ?>
                        <img
                            class="ev-detail-img"
                            src="<?= $esc(BASE_URL . '/assets/images/event-placeholder.webp') ?>"
                            alt="<?= $esc($event->getTitle()) ?>"
                        >
                    <?php endif; ?>
                </div>

                <h2>About this event</h2>
                <div class="ev-description">
                    <?= nl2br($esc($event->getDescription())) ?>
                </div>
            </div>

            <aside class="ev-detail-sidebar">
                <div class="card ev-info-box">
                    <dl class="meta-list mb-3">
                        <dt>Starts</dt>
                        <dd><?= $esc($startLabel) ?></dd>

                        <dt>Ends</dt>
                        <dd><?= $esc($endLabel) ?></dd>

                        <dt>Governorate</dt>
                        <dd><?= $esc($event->getGovernorate()) ?></dd>

                        <dt>Address</dt>
                        <dd><?= $esc($event->getAddress()) ?></dd>

                        <?php if ($event->getContactPhone()): ?>
                            <dt>Contact</dt>
                            <dd><?= $esc($event->getContactPhone()) ?></dd>
                        <?php endif; ?>

                        <dt>Price</dt>
                        <dd>
                            <?php if ($event->isFree()): ?>
                                <span class="badge badge-write">Free</span>
                            <?php else: ?>
                                <strong><?= $esc(number_format((float) $event->getPrice(), 2)) ?> DT</strong>
                            <?php endif; ?>
                        </dd>

                        <dt>Participants</dt>
                        <dd><?= $esc($event->getRegisteredCount()) ?> registered</dd>

                        <dt>Capacity</dt>
                        <dd>
                            <?php if ($seatsLeft === null): ?>
                                Unlimited
                            <?php elseif ($seatsLeft === 0): ?>
                                <span class="badge badge-readonly">Event full</span>
                            <?php else: ?>
                                <?= $esc($seatsLeft) ?> of <?= $esc($event->getCapacity()) ?> seats left
                            <?php endif; ?>
                        </dd>
                    </dl>

                    <?php if (!$event->isFree()): ?>
                        <p class="alert alert-info mb-3" style="margin-top:0;font-size:0.9rem;">
                            Payment is handled directly with the organizer. Joining reserves your spot.
                        </p>
                    <?php endif; ?>

                    <div class="ev-cta-stack">
                        <?php if ($isOrganizer): ?>
                            <button type="button" class="btn btn-outline btn-block" disabled>You are the organizer</button>
                            <a class="btn btn-secondary btn-block" href="<?= BASE_URL ?>/index.php?action=events_edit&amp;id=<?= $esc($eventId) ?>">Edit Event</a>
                            <a class="btn btn-outline btn-block" href="<?= BASE_URL ?>/index.php?action=my_events&amp;participants=<?= $esc($eventId) ?>">View Participants</a>
                        <?php elseif ($status === 'cancelled'): ?>
                            <button type="button" class="btn btn-outline btn-block" disabled>Event cancelled</button>
                        <?php elseif ($status !== 'approved'): ?>
                            <button type="button" class="btn btn-outline btn-block" disabled>Not open for registration</button>
                        <?php elseif ($isPast): ?>
                            <button type="button" class="btn btn-outline btn-block" disabled>Registration closed</button>
                        <?php elseif (!$isLoggedIn): ?>
                            <a class="btn btn-primary btn-block" href="<?= BASE_URL ?>/index.php?action=login&amp;next_event=<?= $esc($eventId) ?>">Log in to join</a>
                        <?php elseif ($participationStatus === 'registered'): ?>
                            <span class="badge badge-write ev-registered-pill">You're registered</span>
                            <?php if ($canWrite): ?>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=events_leave" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="event_id" value="<?= $esc($eventId) ?>">
                                    <button type="submit" class="btn btn-danger btn-block">Cancel registration</button>
                                </form>
                            <?php endif; ?>
                        <?php elseif (!$canWrite): ?>
                            <button type="button" class="btn btn-outline btn-block" disabled>Read-only account cannot join</button>
                        <?php elseif ($isFull): ?>
                            <button type="button" class="btn btn-outline btn-block" disabled>Event full</button>
                        <?php else: ?>
                            <form method="post" action="<?= BASE_URL ?>/index.php?action=events_join" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                <input type="hidden" name="event_id" value="<?= $esc($eventId) ?>">
                                <button type="submit" class="btn btn-primary btn-block">Join Event</button>
                            </form>
                        <?php endif; ?>

                        <button
                            type="button"
                            class="btn btn-outline btn-block ev-copy-link-btn"
                            data-copy-status-target="copy-link-status"
                        >
                            Copy event link
                        </button>
                        <p id="copy-link-status" class="form-hint text-center mb-0" aria-live="polite"></p>

                        <?php if ($isAdmin): ?>
                            <a class="btn btn-secondary btn-block mt-1" href="<?= BASE_URL ?>/index.php?action=admin_events_review&amp;id=<?= $esc($eventId) ?>">
                                Open in Admin Review
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>
    </article>
</div>
