<?php
if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$events = $events ?? [];
$canWrite = (bool) ($canWrite ?? false);
$selectedEvent = $selectedEvent ?? null;
$participants = $participants ?? [];

$statusClasses = [
    'pending' => 'ev-status-pending',
    'approved' => 'badge-write',
    'rejected' => 'badge-readonly',
    'cancelled' => 'ev-status-cancelled',
];
?>
<div class="container page-wrap">
    <div class="page-header">
        <div>
            <h1>My Events</h1>
            <p class="text-muted">Track moderation status, update details and view registered participants.</p>
        </div>
        <div class="flex">
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events">Events Feed</a>
            <?php if ($canWrite): ?>
                <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=events_create">+ Publish Event</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$canWrite): ?>
        <div class="alert alert-warning mb-3" role="alert">
            Your account is currently in read-only mode. Creating, editing or cancelling events is disabled.
        </div>
    <?php endif; ?>

    <?php if ($selectedEvent !== null): ?>
        <section class="card mb-3" aria-label="Participants list">
            <div class="card-header">
                <h2 class="card-title">Participants for &ldquo;<?= $esc($selectedEvent->getTitle()) ?>&rdquo; (<?= $esc(count($participants)) ?>)</h2>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=my_events">Close</a>
            </div>
            <?php if (empty($participants)): ?>
                <p class="text-muted mb-0">No users have registered for this event yet.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Username</th>
                                <th scope="col">Role</th>
                                <th scope="col">Registered At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($participants as $part): ?>
                                <?php
                                $regTs = $part->getRegisteredAt() !== null ? strtotime($part->getRegisteredAt()) : false;
                                $regDate = $regTs !== false ? date('d M Y, H:i', $regTs) : (string) $part->getRegisteredAt();
                                ?>
                                <tr>
                                    <td><strong><?= $esc($part->getUsername()) ?></strong></td>
                                    <td><span class="badge badge-role-<?= $esc($part->getUserRole()) ?>"><?= $esc($part->getUserRole()) ?></span></td>
                                    <td><?= $esc($regDate) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section aria-label="My published events">
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">Category</th>
                        <th scope="col">Date</th>
                        <th scope="col">Price</th>
                        <th scope="col">Status</th>
                        <th scope="col">Participants</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                You have not published any events yet.
                            </td>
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
                                <td>
                                    <a href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">
                                        <strong><?= $esc($ev->getTitle()) ?></strong>
                                    </a>
                                    <div class="text-muted ae-inline-ic" style="font-size:0.85rem;"><?= ae_icon('map-pin', 13) ?> <?= $esc($ev->getGovernorate()) ?></div>
                                    <?php if ($evStatus === 'rejected' && $ev->getRejectionReason()): ?>
                                        <div class="field-error" style="font-size:0.85rem;">
                                            Reason: <?= $esc($ev->getRejectionReason()) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="ae-inline-ic"><?= ae_event_category_icon($ev->getCategorySlug(), $ev->getCategoryIcon(), 15) ?> <?= $esc($ev->getCategoryName()) ?></span></td>
                                <td><?= $esc($dateText) ?></td>
                                <td>
                                    <?= $ev->isFree()
                                        ? '<span class="badge badge-write">Free</span>'
                                        : '<span class="badge ev-badge-paid">' . $esc(number_format((float) $ev->getPrice(), 2)) . ' DT</span>' ?>
                                </td>
                                <td>
                                    <span class="badge <?= $esc($statusClass) ?>"><?= $esc(ucfirst($evStatus)) ?></span>
                                </td>
                                <td>
                                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=my_events&amp;participants=<?= $esc($evId) ?>">
                                        <?= $esc($ev->getRegisteredCount()) ?><?= $ev->getCapacity() !== null ? ' / ' . $esc($ev->getCapacity()) : '' ?> View
                                    </a>
                                </td>
                                <td>
                                    <div class="ae-actions-row">
                                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">View</a>
                                        <?php if ($canWrite): ?>
                                            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/index.php?action=events_edit&amp;id=<?= $esc($evId) ?>">Edit</a>
                                            <?php if ($evStatus !== 'cancelled'): ?>
                                                <form method="post" action="<?= BASE_URL ?>/index.php?action=events_cancel" class="ae-inline-form-single" novalidate>
                                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                                    <input type="hidden" name="event_id" value="<?= $esc($evId) ?>">
                                                    <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= BASE_URL ?>/index.php?action=events_delete" class="ae-inline-form-single" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                                <input type="hidden" name="event_id" value="<?= $esc($evId) ?>">
                                                <button
                                                    type="submit"
                                                    class="btn btn-danger btn-sm"
                                                    data-delete-trigger
                                                    data-entity="event"
                                                    data-action="<?= BASE_URL ?>/index.php?action=events_delete"
                                                    data-id-field="event_id"
                                                    data-id="<?= $esc($evId) ?>"
                                                    data-name="<?= $esc($ev->getTitle()) ?>"
                                                    data-category="<?= $esc($ev->getCategoryName()) ?>"
                                                    data-date="<?= $esc($dateText) ?>"
                                                    data-status="<?= $esc(ucfirst($evStatus)) ?>"
                                                    data-status-class="<?= $esc($statusClass) ?>"
                                                    data-csrf="<?= $esc($csrfToken ?? '') ?>"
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
</div>
