<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$pending = $pending ?? [];
$approvedWords = $approvedWords ?? [];
$prohibitedWords = $prohibitedWords ?? [];
$history = $history ?? [];
$recentPosts = $recentPosts ?? [];
$recentComments = $recentComments ?? [];
?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">Content Moderation</h1>
        <p class="text-muted mb-0">Review suspicious words, manage word lists, and mask or remove inappropriate content.</p>
    </div>
</div>

<section class="grid grid-4 mb-3">
    <article class="card stat-card">
        <span class="stat-label">Pending Review</span>
        <span class="stat-value"><?= count($pending) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Prohibited Words</span>
        <span class="stat-value"><?= count($prohibitedWords) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Approved Words</span>
        <span class="stat-value"><?= count($approvedWords) ?></span>
    </article>
    <article class="card stat-card">
        <span class="stat-label">Recent Actions</span>
        <span class="stat-value"><?= count($history) ?></span>
    </article>
</section>

<section class="card mb-3">
    <div class="card-header">
        <h2 class="card-title">Pending Suspicious Content Queue</h2>
    </div>
    <?php if (empty($pending)): ?>
        <p class="text-muted mb-0">No pending posts or comments awaiting moderation.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Author</th>
                        <th>Suspicious Word</th>
                        <th>Full Content</th>
                        <th>Submitted</th>
                        <th>Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending as $item): ?>
                        <tr>
                            <td><span class="badge badge-role-agriculteur"><?= $esc($item['content_type']) ?> #<?= $esc($item['content_id']) ?></span></td>
                            <td><?= $esc($item['username']) ?></td>
                            <td><span class="badge badge-readonly"><?= $esc($item['trigger_word']) ?></span></td>
                            <td style="max-width:340px;white-space:pre-wrap;"><?= $esc($item['full_content'] ?? '') ?></td>
                            <td><?= $esc($item['created_at']) ?></td>
                            <td>
                                <div class="flex flex-wrap gap-sm">
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_approve_word" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="pending_id" value="<?= $esc($item['id']) ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Approve Word</button>
                                    </form>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_reject_word" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="pending_id" value="<?= $esc($item['id']) ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Reject Word</button>
                                    </form>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_mask_content" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="content_type" value="<?= $esc($item['content_type']) ?>">
                                        <input type="hidden" name="content_id" value="<?= $esc($item['content_id']) ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Mask</button>
                                    </form>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_delete_content" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="content_type" value="<?= $esc($item['content_type']) ?>">
                                        <input type="hidden" name="content_id" value="<?= $esc($item['content_id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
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

<div class="grid grid-2 mb-3">
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Prohibited Words (Auto-Masked)</h2>
        </div>
        <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_add_word" class="flex gap-sm mb-2" novalidate data-validate-form="moderation_word">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
            <input type="hidden" name="list_type" value="prohibited">
            <input type="text" name="word" class="form-control form-control-sm" placeholder="Add prohibited word...">
            <button type="submit" class="btn btn-primary btn-sm">Add</button>
        </form>
        <div class="word-pill-list">
            <?php foreach ($prohibitedWords as $pw): ?>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_remove_word" class="word-pill">
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <input type="hidden" name="list_type" value="prohibited">
                    <input type="hidden" name="word_id" value="<?= $esc($pw['id']) ?>">
                    <span><?= $esc($pw['normalized_word']) ?></span>
                    <button type="submit" title="Remove word" aria-label="Remove <?= $esc($pw['normalized_word']) ?>">&times;</button>
                </form>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Approved Words (Trusted)</h2>
        </div>
        <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_add_word" class="flex gap-sm mb-2" novalidate data-validate-form="moderation_word">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
            <input type="hidden" name="list_type" value="approved">
            <input type="text" name="word" class="form-control form-control-sm" placeholder="Add approved word...">
            <button type="submit" class="btn btn-primary btn-sm">Add</button>
        </form>
        <?php if (empty($approvedWords)): ?>
            <p class="text-muted mb-0">No approved words yet.</p>
        <?php else: ?>
            <div class="word-pill-list">
                <?php foreach ($approvedWords as $aw): ?>
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_remove_word" class="word-pill word-pill-approved">
                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                        <input type="hidden" name="list_type" value="approved">
                        <input type="hidden" name="word_id" value="<?= $esc($aw['id']) ?>">
                        <span><?= $esc($aw['normalized_word']) ?></span>
                        <button type="submit" title="Remove word" aria-label="Remove <?= $esc($aw['normalized_word']) ?>">&times;</button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="grid grid-2 mb-3">
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Posts</h2>
        </div>
        <?php if (empty($recentPosts)): ?>
            <p class="text-muted mb-0">No posts yet.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Author</th><th>Content</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentPosts as $rp): ?>
                            <tr>
                                <td><?= $esc($rp['username']) ?></td>
                                <td style="max-width:240px;"><?= $esc(mb_strimwidth((string) $rp['display_content'], 0, 100, '...')) ?></td>
                                <td><span class="badge"><?= $esc($rp['moderation_status']) ?></span></td>
                                <td>
                                    <div class="flex gap-sm">
                                        <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_mask_content" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                            <input type="hidden" name="content_type" value="post">
                                            <input type="hidden" name="content_id" value="<?= $esc($rp['id']) ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm">Mask</button>
                                        </form>
                                        <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_delete_content" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                            <input type="hidden" name="content_type" value="post">
                                            <input type="hidden" name="content_id" value="<?= $esc($rp['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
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

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Comments</h2>
        </div>
        <?php if (empty($recentComments)): ?>
            <p class="text-muted mb-0">No comments yet.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr><th>Author</th><th>Display / Original Content</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentComments as $rc): ?>
                            <tr>
                                <td><?= $esc($rc['username']) ?></td>
                                <td style="max-width:260px;">
                                    <div><?= $esc(mb_strimwidth((string) $rc['display_content'], 0, 90, '...')) ?></div>
                                    <?php if ($rc['original_content'] !== $rc['display_content'] || $rc['moderation_status'] === 'deleted' || !empty($rc['is_masked'])): ?>
                                        <div class="text-muted" style="font-size:0.8rem;"><strong>Original:</strong> <?= $esc(mb_strimwidth((string) $rc['original_content'], 0, 120, '...')) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge"><?= $esc($rc['moderation_status']) ?></span>
                                    <?php if (!empty($rc['is_masked'])): ?>
                                        <span class="badge badge-readonly">masked</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="flex gap-sm">
                                        <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_mask_content" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                            <input type="hidden" name="content_type" value="comment">
                                            <input type="hidden" name="content_id" value="<?= $esc($rc['id']) ?>">
                                            <button type="submit" class="btn btn-secondary btn-sm">Mask</button>
                                        </form>
                                        <form method="post" action="<?= BASE_URL ?>/index.php?action=moderation_delete_content" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                            <input type="hidden" name="content_type" value="comment">
                                            <input type="hidden" name="content_id" value="<?= $esc($rc['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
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
</div>

<section class="card">
    <div class="card-header">
        <h2 class="card-title">Moderation Audit History</h2>
    </div>
    <?php if (empty($history)): ?>
        <p class="text-muted mb-0">No moderation actions recorded yet.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr><th>Date</th><th>Admin</th><th>Action</th><th>Target</th><th>Word</th><th>Details</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td><?= $esc($h['created_at']) ?></td>
                            <td><?= $esc($h['admin_username'] ?? 'System') ?></td>
                            <td><span class="badge"><?= $esc($h['action_type']) ?></span></td>
                            <td><?= $esc($h['target_type']) ?><?= $h['target_id'] ? ' #' . $esc($h['target_id']) : '' ?></td>
                            <td><?= $esc($h['word'] ?? '-') ?></td>
                            <td><?= $esc($h['details'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
