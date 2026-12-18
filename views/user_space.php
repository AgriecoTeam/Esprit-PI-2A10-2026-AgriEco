<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$profileRole = $user->getRole();
$profileCanWrite = isset($canWrite) ? (bool) $canWrite : $user->getCanWrite();
$registrations = $registrations ?? ['upcoming' => [], 'past' => []];
$upcomingRegs = $registrations['upcoming'] ?? [];
$pastRegs = $registrations['past'] ?? [];
$upcomingEvents = $upcomingEvents ?? [];
$myEvents = $myEvents ?? [];
$adminOverview = $adminOverview ?? null;

$nextEventLabel = 'None scheduled';
if (!empty($upcomingRegs)) {
    $firstStart = strtotime($upcomingRegs[0]['event']->getStartDatetime());
    if ($firstStart !== false) {
        $todayMidnight = strtotime(date('Y-m-d'));
        $eventMidnight = strtotime(date('Y-m-d', $firstStart));
        $diffDays = (int) round(($eventMidnight - $todayMidnight) / 86400);
        if ($diffDays <= 0) {
            $nextEventLabel = 'Today';
        } elseif ($diffDays === 1) {
            $nextEventLabel = 'Tomorrow';
        } else {
            $nextEventLabel = 'in ' . $diffDays . ' days';
        }
    }
}

$farmerPending = 0;
$farmerParticipants = 0;
foreach ($myEvents as $ev) {
    if ($ev->getStatus() === 'pending') {
        $farmerPending++;
    }
    $farmerParticipants += $ev->getRegisteredCount();
}

$ecoLegend = [
    ['class' => 'eco-a', 'label' => 'Éco A', 'text' => 'Outstanding environmental performance.'],
    ['class' => 'eco-b', 'label' => 'Éco B', 'text' => 'Very good environmental performance.'],
    ['class' => 'eco-c', 'label' => 'Éco C', 'text' => 'Average environmental performance.'],
    ['class' => 'eco-d', 'label' => 'Éco D', 'text' => 'Below average environmental performance.'],
    ['class' => 'eco-e', 'label' => 'Éco E', 'text' => 'Poor environmental performance.'],
];

$statusClasses = [
    'pending' => 'ev-status-pending',
    'approved' => 'badge-write',
    'rejected' => 'badge-readonly',
    'cancelled' => 'ev-status-cancelled',
];
?>
<div class="container page-wrap">
    <?php if (!$profileCanWrite): ?>
        <div class="alert alert-warning mb-3" role="alert">
            Your account is currently in read-only mode. Contact an administrator to enable write actions.
        </div>
    <?php endif; ?>

    <section class="ae-dash-hero" aria-label="Personal overview">
        <div class="ae-dash-hero-top">
            <div>
                <h1>Welcome back, <?= $esc($user->getUsername()) ?></h1>
                <p class="ae-dash-hero-sub">
                    <?php if ($profileRole === 'agriculteur'): ?>
                        Manage your published farm events and explore community gatherings.
                    <?php elseif ($profileRole === 'admin'): ?>
                        Monitor community activity and jump straight into back-office moderation.
                    <?php else: ?>
                        Browse sustainable agricultural events and manage your upcoming registrations.
                    <?php endif; ?>
                </p>
            </div>
            <div class="flex">
                <?php if ($profileRole === 'agriculteur'): ?>
                    <?php if ($profileCanWrite): ?>
                        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=events_create">+ Publish Event</a>
                    <?php endif; ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=my_events">My Events</a>
                <?php elseif ($profileRole === 'admin'): ?>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=admin">Open Admin Panel</a>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=admin_events">Moderate Events</a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=events">Browse Events</a>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=my_registrations">My Registrations</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="ae-stats-row ae-stagger">
            <?php if ($profileRole === 'agriculteur'): ?>
                <div class="ae-stat-tile">
                    <span class="stat-label">Published events</span>
                    <span class="stat-value"><?= $esc(count($myEvents)) ?></span>
                </div>
                <div class="ae-stat-tile">
                    <span class="stat-label">Pending review</span>
                    <span class="stat-value"><?= $esc($farmerPending) ?></span>
                </div>
                <div class="ae-stat-tile">
                    <span class="stat-label">Total participants</span>
                    <span class="stat-value"><?= $esc($farmerParticipants) ?></span>
                </div>
            <?php elseif ($profileRole === 'admin' && $adminOverview !== null): ?>
                <div class="ae-stat-tile">
                    <span class="stat-label">Total accounts</span>
                    <span class="stat-value"><?= $esc($adminOverview['users']) ?></span>
                </div>
                <div class="ae-stat-tile">
                    <span class="stat-label">Pending events</span>
                    <span class="stat-value"><?= $esc($adminOverview['events']['pending']) ?></span>
                </div>
                <div class="ae-stat-tile">
                    <span class="stat-label">Approved events</span>
                    <span class="stat-value"><?= $esc($adminOverview['events']['approved']) ?></span>
                </div>
            <?php else: ?>
                <div class="ae-stat-tile">
                    <span class="stat-label">Upcoming registered</span>
                    <span class="stat-value"><?= $esc(count($upcomingRegs)) ?></span>
                </div>
                <div class="ae-stat-tile">
                    <span class="stat-label">Total registrations</span>
                    <span class="stat-value"><?= $esc(count($upcomingRegs) + count($pastRegs)) ?></span>
                </div>
                <div class="ae-stat-tile">
                    <span class="stat-label">Next event</span>
                    <span class="stat-value" style="font-size:1.55rem;"><?= $esc($nextEventLabel) ?></span>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="ae-tabs" data-tabs aria-label="Dashboard activity">
        <div class="ae-tablist" role="tablist">
            <?php if ($profileRole === 'agriculteur'): ?>
                <button type="button" class="ae-tab" role="tab" id="tab-btn-my-events" aria-selected="true" aria-controls="panel-my-events">
                    My events (<?= $esc(count($myEvents)) ?>)
                </button>
                <button type="button" class="ae-tab" role="tab" id="tab-btn-upcoming" aria-selected="false" aria-controls="panel-upcoming">
                    Upcoming events
                </button>
            <?php else: ?>
                <button type="button" class="ae-tab" role="tab" id="tab-btn-upcoming" aria-selected="true" aria-controls="panel-upcoming">
                    Upcoming events
                </button>
            <?php endif; ?>
            <button type="button" class="ae-tab" role="tab" id="tab-btn-registrations" aria-selected="false" aria-controls="panel-registrations">
                My registrations (<?= $esc(count($upcomingRegs) + count($pastRegs)) ?>)
            </button>
            <span class="tabs-indicator" aria-hidden="true"></span>
        </div>

        <?php if ($profileRole === 'agriculteur'): ?>
            <div id="panel-my-events" class="ae-tabpanel" role="tabpanel" aria-labelledby="tab-btn-my-events">
                <?php if (empty($myEvents)): ?>
                    <div class="ae-empty">
                        <h3>No published events yet</h3>
                        <p class="text-muted">Share a workshop, open farm day or market with the community.</p>
                        <?php if ($profileCanWrite): ?>
                            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=events_create">+ Publish Event</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="ae-reg-list">
                        <?php foreach (array_slice($myEvents, 0, 5) as $ev): ?>
                            <?php
                            $evId = (int) $ev->getId();
                            $evStatus = $ev->getStatus();
                            $stClass = $statusClasses[$evStatus] ?? 'ev-status-cancelled';
                            $stTs = strtotime($ev->getStartDatetime());
                            $stDate = $stTs !== false ? date('d M Y, H:i', $stTs) : $ev->getStartDatetime();
                            ?>
                            <div class="ae-reg-item">
                                <div>
                                    <strong><?= $esc($ev->getTitle()) ?></strong>
                                    <div class="text-muted" style="font-size:0.88rem;">
                                        <?= $esc($stDate) ?> · <?= $esc($ev->getGovernorate()) ?> · <?= $esc($ev->getRegisteredCount()) ?> participant<?= $ev->getRegisteredCount() === 1 ? '' : 's' ?>
                                    </div>
                                </div>
                                <div class="flex">
                                    <span class="badge <?= $esc($stClass) ?>"><?= $esc(ucfirst($evStatus)) ?></span>
                                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">View</a>
                                    <?php if ($profileCanWrite): ?>
                                        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/index.php?action=events_edit&amp;id=<?= $esc($evId) ?>">Edit</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="mt-2 mb-0">
                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=my_events">Manage all my events</a>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div id="panel-upcoming" class="ae-tabpanel" role="tabpanel" aria-labelledby="tab-btn-upcoming"<?= $profileRole === 'agriculteur' ? ' hidden' : '' ?>>
            <?php if (empty($upcomingEvents)): ?>
                <div class="ae-empty">
                    <h3>No upcoming events scheduled</h3>
                    <p class="text-muted">Check back soon or explore past community events.</p>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=events_archive">Browse Past Events</a>
                </div>
            <?php else: ?>
                <div class="grid grid-3 ae-stagger">
                    <?php foreach ($upcomingEvents as $event): ?>
                        <?php require __DIR__ . '/events/_card.php'; ?>
                    <?php endforeach; ?>
                </div>
                <p class="mt-3 mb-0">
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events">See all events</a>
                </p>
            <?php endif; ?>
        </div>

        <div id="panel-registrations" class="ae-tabpanel" role="tabpanel" aria-labelledby="tab-btn-registrations" hidden>
            <?php if (empty($upcomingRegs) && empty($pastRegs)): ?>
                <div class="ae-empty">
                    <h3>You haven't joined any events yet</h3>
                    <p class="text-muted">Explore local workshops, fairs and farm visits happening near you.</p>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=events">Browse Events</a>
                </div>
            <?php else: ?>
                <div class="ae-reg-list">
                    <?php foreach ($upcomingRegs as $item): ?>
                        <?php
                        $ev = $item['event'];
                        $evId = (int) $ev->getId();
                        $stTs = strtotime($ev->getStartDatetime());
                        $stDate = $stTs !== false ? date('d M Y, H:i', $stTs) : $ev->getStartDatetime();
                        ?>
                        <div class="ae-reg-item">
                            <div>
                                <strong><?= $esc($ev->getTitle()) ?></strong>
                                <div class="text-muted" style="font-size:0.88rem;">
                                    <?= $esc($stDate) ?> · <?= $esc($ev->getGovernorate()) ?>
                                </div>
                            </div>
                            <div class="flex">
                                <span class="badge badge-write">Registered</span>
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">View</a>
                                <?php if ($profileCanWrite): ?>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=events_leave" class="ae-inline-form-single" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="event_id" value="<?= $esc($evId) ?>">
                                        <button type="submit" class="btn btn-text-danger btn-sm">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php foreach ($pastRegs as $item): ?>
                        <?php
                        $ev = $item['event'];
                        $evId = (int) $ev->getId();
                        $stTs = strtotime($ev->getStartDatetime());
                        $stDate = $stTs !== false ? date('d M Y, H:i', $stTs) : $ev->getStartDatetime();
                        ?>
                        <div class="ae-reg-item">
                            <div>
                                <strong><?= $esc($ev->getTitle()) ?></strong>
                                <div class="text-muted" style="font-size:0.88rem;">
                                    <?= $esc($stDate) ?> · <?= $esc($ev->getGovernorate()) ?>
                                </div>
                            </div>
                            <div class="flex">
                                <?php if ($ev->getStatus() === 'cancelled'): ?>
                                    <span class="badge badge-readonly">Cancelled</span>
                                <?php else: ?>
                                    <span class="badge ev-status-cancelled">Completed</span>
                                <?php endif; ?>
                                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">View</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <details class="ae-eco-box">
        <summary class="ae-eco-summary">
            <span>What is the Éco score?</span>
            <span class="ae-eco-strip" aria-label="Eco score ratings">
                <?php foreach ($ecoLegend as $item): ?>
                    <span class="eco-badge <?= $esc($item['class']) ?>" data-tooltip="<?= $esc($item['text']) ?>"><?= $esc($item['label']) ?></span>
                <?php endforeach; ?>
            </span>
        </summary>
        <div class="ae-eco-body">
            <?php foreach ($ecoLegend as $item): ?>
                <div>
                    <span class="eco-badge <?= $esc($item['class']) ?>"><?= $esc($item['label']) ?></span>
                    <span class="mt-1" style="display:block;"><?= $esc($item['text']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </details>
</div>
