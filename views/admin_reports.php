<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$regularReports = $regularReports ?? [];
$spamReports = $spamReports ?? [];
$statuses = ReportController::STATUSES;
$categories = ReportController::CATEGORIES;
?>
<div class="page-header">
    <div>
        <h1>Problem Reports &amp; Spam</h1>
        <p class="text-muted">Review user-submitted platform issues, bugs, abuse reports, and separated spam submissions.</p>
    </div>
    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_moderation">Content Moderation</a>
</div>

<section class="grid grid-2 mb-3 ae-stagger">
    <article class="card stat-card">
        <span class="stat-label">Regular Reports</span>
        <span class="stat-value"><?= count($regularReports) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Detected Spam Reports</span>
        <span class="stat-value"><?= count($spamReports) ?></span>
    </article>
</section>

<section class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Reports</h2>
    </div>
    <?php if (empty($regularReports)): ?>
        <p class="text-muted mb-0">No regular reports submitted yet.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitted By</th>
                        <th>Category</th>
                        <th>Subject &amp; Description</th>
                        <th>Attachment</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($regularReports as $rep): ?>
                        <tr>
                            <td>#<?= (int) $rep['id'] ?></td>
                            <td>
                                <strong><?= $esc($rep['username']) ?></strong>
                                <div class="text-muted" style="font-size:0.8rem;"><?= $esc($rep['role']) ?></div>
                            </td>
                            <td><span class="badge"><?= $esc($categories[$rep['category']] ?? $rep['category']) ?></span></td>
                            <td style="max-width:300px;">
                                <strong><?= $esc($rep['subject']) ?></strong>
                                <p class="mb-0" style="font-size:0.88rem;white-space:pre-wrap;"><?= $esc($rep['description']) ?></p>
                            </td>
                            <td>
                                <?php if (!empty($rep['attachment_path'])): ?>
                                    <a href="<?= $esc(BASE_URL . '/' . ltrim((string) $rep['attachment_path'], '/')) ?>" target="_blank" rel="noopener">View</a>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $esc($rep['created_at']) ?></td>
                            <td><span class="badge"><?= $esc($rep['status']) ?></span></td>
                            <td>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=report_status" class="inline-form mb-1">
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="report_id" value="<?= (int) $rep['id'] ?>">
                                    <select name="status" class="form-control form-control-sm">
                                        <?php foreach ($statuses as $st): ?>
                                            <option value="<?= $esc($st) ?>"<?= $rep['status'] === $st ? ' selected' : '' ?>><?= $esc(str_replace('_', ' ', $st)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=report_delete" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="report_id" value="<?= (int) $rep['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Spam Queue</h2>
    </div>
    <?php if (empty($spamReports)): ?>
        <p class="text-muted mb-0">No spam reports detected.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Submitted By</th>
                        <th>Spam Reason</th>
                        <th>Subject &amp; Description</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($spamReports as $sp): ?>
                        <tr>
                            <td>#<?= (int) $sp['id'] ?></td>
                            <td><?= $esc($sp['username']) ?></td>
                            <td><span class="badge badge-readonly"><?= $esc($sp['spam_reason'] ?? 'Spam') ?></span></td>
                            <td style="max-width:300px;">
                                <strong><?= $esc($sp['subject']) ?></strong>
                                <p class="mb-0" style="font-size:0.88rem;white-space:pre-wrap;"><?= $esc($sp['description']) ?></p>
                            </td>
                            <td><?= $esc($sp['created_at']) ?></td>
                            <td>
                                <div class="flex gap-sm">
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=report_not_spam" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="report_id" value="<?= (int) $sp['id'] ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Mark Genuine</button>
                                    </form>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=report_delete" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="report_id" value="<?= (int) $sp['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete Spam</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
