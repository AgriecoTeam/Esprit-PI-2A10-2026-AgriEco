<?php
if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$upcoming = $upcoming ?? [];
$past = $past ?? [];
$canWrite = (bool) ($canWrite ?? false);
?>
<div class="container page-wrap">
    <div class="page-header">
        <div>
            <h1>My Registrations</h1>
            <p class="text-muted">Events you have joined across AgriEco.</p>
        </div>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=events">Browse Events</a>
    </div>

    <?php if (!$canWrite): ?>
        <div class="alert alert-warning mb-3" role="alert">
            Your account is currently in read-only mode. Modifying registrations is disabled.
        </div>
    <?php endif; ?>

    <section class="mb-3" aria-label="Upcoming registered events">
        <h2>Upcoming</h2>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">Organizer</th>
                        <th scope="col">Date</th>
                        <th scope="col">Location</th>
                        <th scope="col">Price</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($upcoming)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">You have no upcoming event registrations.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($upcoming as $item): ?>
                            <?php
                            $ev = $item['event'];
                            $evId = (int) $ev->getId();
                            $startTs = strtotime($ev->getStartDatetime());
                            $dateText = $startTs !== false ? date('d M Y, H:i', $startTs) : $ev->getStartDatetime();
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">
                                        <strong><?= $esc($ev->getTitle()) ?></strong>
                                    </a>
                                    <div class="text-muted ae-inline-ic" style="font-size:0.85rem;"><?= ae_event_category_icon($ev->getCategorySlug(), $ev->getCategoryIcon(), 14) ?> <?= $esc($ev->getCategoryName()) ?></div>
                                </td>
                                <td><?= $esc($ev->getOrganizerName()) ?></td>
                                <td><?= $esc($dateText) ?></td>
                                <td><?= $esc($ev->getGovernorate()) ?></td>
                                <td>
                                    <?= $ev->isFree()
                                        ? '<span class="badge badge-write">Free</span>'
                                        : '<span class="badge ev-badge-paid">' . $esc(number_format((float) $ev->getPrice(), 2)) . ' DT</span>' ?>
                                </td>
                                <td>
                                    <div class="inline-form">
                                        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">View</a>
                                        <?php if ($canWrite): ?>
                                            <form method="post" action="<?= BASE_URL ?>/index.php?action=events_leave" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                                <input type="hidden" name="event_id" value="<?= $esc($evId) ?>">
                                                <input type="hidden" name="redirect_to" value="my_registrations">
                                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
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

    <section aria-label="Past and cancelled registrations">
        <h2>Past &amp; Cancelled</h2>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">Date</th>
                        <th scope="col">Location</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($past)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No past or cancelled registrations.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($past as $item): ?>
                            <?php
                            $ev = $item['event'];
                            $evId = (int) $ev->getId();
                            $startTs = strtotime($ev->getStartDatetime());
                            $dateText = $startTs !== false ? date('d M Y, H:i', $startTs) : $ev->getStartDatetime();
                            ?>
                            <tr>
                                <td><strong><?= $esc($ev->getTitle()) ?></strong></td>
                                <td><?= $esc($dateText) ?></td>
                                <td><?= $esc($ev->getGovernorate()) ?></td>
                                <td>
                                    <?php if ($ev->getStatus() === 'cancelled'): ?>
                                        <span class="badge badge-readonly">Cancelled by organizer</span>
                                    <?php else: ?>
                                        <span class="badge ev-status-cancelled">Completed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events_show&amp;id=<?= $esc($evId) ?>">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
