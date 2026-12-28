<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$group = $groupDetails['group'];
$gid = (int) $group['id'];
$isMember = (bool) ($groupDetails['is_member'] ?? false);
$isCreator = (bool) ($groupDetails['is_creator'] ?? false);
$pendingInviteId = $groupDetails['pending_invitation_id'] ?? null;
$invitableUsers = $groupDetails['invitable_users'] ?? [];
$posts = $posts ?? [];
$isLoggedIn = $authController->isAuthenticated();
$isAdmin = $isLoggedIn && $authController->hasRole('admin');
$canWrite = $isLoggedIn && $authController->canWrite();
?>
<section class="container section" style="max-width:860px;">
    <p class="mb-2"><a href="<?= BASE_URL ?>/index.php?action=groups">&larr; All Groups</a></p>

    <div class="card group-banner mb-3">
        <?php if (!empty($group['cover_image'])): ?>
            <div class="group-banner-cover">
                <img src="<?= $esc(BASE_URL . '/' . ltrim((string) $group['cover_image'], '/')) ?>" alt="<?= $esc($group['name']) ?>">
            </div>
        <?php endif; ?>
        <div class="group-card-body">
        <div class="flex flex-between flex-wrap gap-sm" style="align-items:flex-start;">
            <div>
                <div class="flex gap-sm mb-1">
                    <span class="badge"><?= $esc($group['category']) ?></span>
                    <span class="badge <?= $group['privacy'] === 'private' ? 'badge-readonly' : 'badge-write' ?>"><?= $esc(ucfirst($group['privacy'])) ?> Group</span>
                </div>
                <h1 class="mb-1" style="font-size:1.85rem;"><?= $esc($group['name']) ?></h1>
                <p class="text-muted mb-1">
                    Created by <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= (int) $group['creator_id'] ?>">@<?= $esc($group['creator_username']) ?></a>
                    · <span class="ae-inline-ic"><?= ae_icon('users', 14) ?> <?= (int) $group['member_count'] ?> members</span>
                </p>
                <p class="mb-0"><?= nl2br($esc($group['description'])) ?></p>
            </div>
            <div class="flex gap-sm">
                <?php if ($isLoggedIn && !$isAdmin): ?>
                    <?php if ($isMember && !$isCreator): ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=group_leave" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                            <input type="hidden" name="group_id" value="<?= $gid ?>">
                            <button type="submit" class="btn btn-secondary">Leave Group</button>
                        </form>
                    <?php elseif (!$isMember && $group['privacy'] === 'public'): ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=group_join" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                            <input type="hidden" name="group_id" value="<?= $gid ?>">
                            <button type="submit" class="btn btn-primary">Join Group</button>
                        </form>
                    <?php elseif (!$isMember && $pendingInviteId): ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=group_invite_respond" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                            <input type="hidden" name="invitation_id" value="<?= (int) $pendingInviteId ?>">
                            <input type="hidden" name="decision" value="accept">
                            <button type="submit" class="btn btn-primary">Accept Invitation</button>
                        </form>
                    <?php endif; ?>
                <?php elseif (!$isLoggedIn && $group['privacy'] === 'public'): ?>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=login&amp;redirect=<?= urlencode('index.php?action=group&id=' . $gid) ?>">Log in to Join</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isCreator && !empty($invitableUsers)): ?>
            <hr style="border:0;border-top:1px solid var(--line);margin:1rem 0;">
            <form method="post" action="<?= BASE_URL ?>/index.php?action=group_invite" class="form-group" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                <input type="hidden" name="group_id" value="<?= $gid ?>">
                <div class="flex flex-wrap gap-sm" style="align-items:center;">
                    <label for="invite-user-select" class="mb-0" style="font-weight:700;">Invite Farmer / Member:</label>
                    <select id="invite-user-select" name="invited_user_id" class="form-control form-control-sm" style="max-width:260px;" data-required="1" data-label="Member">
                        <option value="">Choose a user...</option>
                        <?php foreach ($invitableUsers as $iu): ?>
                            <option value="<?= (int) $iu['id'] ?>"><?= $esc(($iu['full_name'] ?: $iu['username']) . ' (@' . $iu['username'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Send Invitation</button>
                </div>
                <div class="field-error" aria-live="polite"></div>
            </form>
        <?php endif; ?>
        </div>
    </div>

    <?php if ($isMember && $canWrite && !$isAdmin): ?>
        <div class="card composer-card mb-3">
            <form method="post" action="<?= BASE_URL ?>/index.php?action=post_create" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                <input type="hidden" name="group_id" value="<?= $gid ?>">
                <div class="form-group mb-2">
                    <textarea name="content" class="form-control composer-textarea" rows="3" placeholder="Share a technique, question, or update with <?= $esc($group['name']) ?>..." data-maxlen="5000" data-label="Post content"></textarea>
                    <div class="field-error" aria-live="polite"></div>
                </div>
                <div class="flex flex-between flex-wrap gap-sm">
                    <input type="file" name="media" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control form-control-sm" style="max-width:280px;">
                    <button type="submit" class="btn btn-primary">Post to Group</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <h2 class="mb-2">Group Discussions</h2>
    <?php if (empty($posts)): ?>
        <div class="card text-center">
            <p class="text-muted mb-0">No posts in this group yet.</p>
        </div>
    <?php else: ?>
        <div class="feed-stream">
            <?php foreach ($posts as $post): ?>
                <?php require __DIR__ . '/../partials/post_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
