<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$eventId = (int) $event->getId();
$status = $event->getStatus();
$canWrite = (bool) ($canWrite ?? false);
$errors = $errors ?? [];
$oldReason = $oldReason ?? ($event->getRejectionReason() ?? '');
$startTs = strtotime($event->getStartDatetime());
$endTs = strtotime($event->getEndDatetime());
$startLabel = $startTs !== false ? date('D, d M Y · H:i', $startTs) : $event->getStartDatetime();
$endLabel = $endTs !== false ? date('D, d M Y · H:i', $endTs) : $event->getEndDatetime();
?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">Review Event #<?= $esc($eventId) ?></h1>
        <p class="text-muted mb-0">Preview exactly as users see it, then approve, reject or manage.</p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events">Back to Events</a>
</div>

<?php if (!$canWrite): ?>
    <div class="alert alert-warning mb-3" role="alert">
        Your account is in read-only mode. Moderation actions are disabled.
    </div>
<?php endif; ?>

<div class="ev-detail-grid">
    <article class="card">
        <div class="flex mb-2">
            <span class="ev-cat-tag"><?= $esc($event->getCategoryIcon()) ?> <?= $esc($event->getCategoryName()) ?></span>
            <?php if ($event->isFree()): ?>
                <span class="badge badge-write">Free</span>
            <?php else: ?>
                <span class="badge ev-badge-paid"><?= $esc(number_format((float) $event->getPrice(), 2)) ?> DT</span>
            <?php endif; ?>
            <?php if ($event->isFeatured()): ?>
                <span class="badge ev-badge-featured">Featured</span>
            <?php endif; ?>
        </div>

        <h2 class="mb-1"><?= $esc($event->getTitle()) ?></h2>
        <p class="text-muted mb-2">By <strong><?= $esc($event->getOrganizerName()) ?></strong></p>

        <div class="ev-detail-media mb-3">
            <?php if ($event->getImagePath()): ?>
                <img
                    class="ev-detail-img"
                    src="<?= $esc(BASE_URL . '/' . ltrim($event->getImagePath(), '/')) ?>"
                    alt="<?= $esc($event->getTitle()) ?>"
                >
            <?php else: ?>
                <div class="ev-detail-placeholder" aria-hidden="true">
                    <span><?= $esc($event->getCategoryIcon()) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <dl class="meta-list mb-3">
            <dt>Current Status</dt>
            <dd><strong><?= $esc(ucfirst($status)) ?></strong></dd>

            <dt>Starts</dt>
            <dd><?= $esc($startLabel) ?></dd>

            <dt>Ends</dt>
            <dd><?= $esc($endLabel) ?></dd>

            <dt>Governorate</dt>
            <dd><?= $esc($event->getGovernorate()) ?></dd>

            <dt>Address</dt>
            <dd><?= $esc($event->getAddress()) ?></dd>

            <dt>Capacity</dt>
            <dd><?= $event->getCapacity() !== null ? $esc($event->getCapacity()) . ' (' . $esc($event->getRegisteredCount()) . ' registered)' : 'Unlimited (' . $esc($event->getRegisteredCount()) . ' registered)' ?></dd>

            <?php if ($event->getContactPhone()): ?>
                <dt>Contact</dt>
                <dd><?= $esc($event->getContactPhone()) ?></dd>
            <?php endif; ?>
        </dl>

        <?php if ($event->getRejectionReason()): ?>
            <div class="alert alert-error mb-3">
                <strong>Previous rejection reason:</strong> <?= $esc($event->getRejectionReason()) ?>
            </div>
        <?php endif; ?>

        <h3>Description</h3>
        <div class="ev-description">
            <?= nl2br($esc($event->getDescription())) ?>
        </div>
    </article>

    <aside class="ev-detail-sidebar">
        <div class="card">
            <h2 class="card-title mb-3">Moderation Actions</h2>

            <?php if ($canWrite): ?>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_approve" class="mb-2" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" value="<?= $esc($eventId) ?>">
                    <button type="submit" class="btn btn-primary btn-block">Approve &amp; Publish</button>
                </form>

                <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_feature" class="mb-3" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" value="<?= $esc($eventId) ?>">
                    <input type="hidden" name="redirect_to" value="review">
                    <button type="submit" class="btn btn-secondary btn-block">
                        <?= $event->isFeatured() ? 'Remove from Featured' : 'Mark as Featured' ?>
                    </button>
                </form>

                <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_reject" class="mb-3" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" value="<?= $esc($eventId) ?>">
                    <div class="form-group">
                        <label for="rejection-reason">Rejection Reason (required to reject)</label>
                        <textarea
                            id="rejection-reason"
                            name="rejection_reason"
                            rows="3"
                            class="form-control<?= isset($errors['rejection_reason']) ? ' is-invalid' : '' ?>"
                            data-required="1"
                            data-minlen="5"
                            data-label="Rejection Reason"
                            <?= isset($errors['rejection_reason']) ? 'aria-invalid="true"' : '' ?>
                            placeholder="Explain why the farmer needs to update or revise this event..."
                        ><?= $esc($oldReason) ?></textarea>
                        <div class="field-error" aria-live="polite"><?= $esc($errors['rejection_reason'] ?? '') ?></div>
                    </div>
                    <button type="submit" class="btn btn-danger btn-block">Reject Event</button>
                </form>

                <div class="ae-actions-row">
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events_edit&amp;id=<?= $esc($eventId) ?>">Edit</a>
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_delete" class="ae-inline-form-single" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                        <input type="hidden" name="event_id" value="<?= $esc($eventId) ?>">
                        <button
                            type="submit"
                            class="btn btn-danger btn-sm"
                            data-delete-trigger
                            data-entity="event"
                            data-action="<?= BASE_URL ?>/index.php?action=admin_events_delete"
                            data-id-field="event_id"
                            data-id="<?= $esc($eventId) ?>"
                            data-name="<?= $esc($event->getTitle()) ?>"
                            data-category="<?= $esc($event->getCategoryName()) ?>"
                            data-date="<?= $esc($startLabel) ?>"
                            data-status="<?= $esc(ucfirst($status)) ?>"
                            data-status-class="<?= $esc($status === 'approved' ? 'badge-write' : ($status === 'rejected' ? 'badge-readonly' : 'ev-status-pending')) ?>"
                            data-csrf="<?= $esc($csrfToken ?? '') ?>"
                        >Delete</button>
                    </form>
                </div>
            <?php else: ?>
                <p class="text-muted mb-0">Read-only admins cannot perform moderation actions.</p>
            <?php endif; ?>
        </div>
    </aside>
</div>
