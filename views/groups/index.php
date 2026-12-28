<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$groups = $groups ?? [];
$invitations = $invitations ?? [];
$search = $search ?? '';
$selectedCategory = $selectedCategory ?? '';
$categories = GroupController::CATEGORIES;
$isLoggedIn = $authController->isAuthenticated();
$isAdmin = $isLoggedIn && $authController->hasRole('admin');
?>
<section class="container section">
    <div class="flex flex-between flex-wrap gap-sm mb-3">
        <div>
            <h1 class="mb-0">Agricultural Groups</h1>
            <p class="text-muted mb-0">Join communities around crops, farming techniques, and regional agricultural expertise.</p>
        </div>
        <?php if ($isLoggedIn && !$isAdmin): ?>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=group_create">+ Create Group</a>
        <?php endif; ?>
    </div>

    <?php if (!empty($invitations)): ?>
        <section class="card mb-3" style="border-left:4px solid var(--ochre);">
            <h2 class="card-title mb-2">Your Group Invitations</h2>
            <div class="grid gap-sm">
                <?php foreach ($invitations as $inv): ?>
                    <div class="flex flex-between flex-wrap gap-sm" style="padding:0.5rem 0;border-bottom:1px solid var(--line);">
                        <div>
                            <strong><?= $esc($inv['group_name']) ?></strong>
                            <span class="badge"><?= $esc($inv['privacy']) ?></span>
                            <span class="text-muted" style="font-size:0.86rem;">Invited by @<?= $esc($inv['inviter_username']) ?></span>
                        </div>
                        <div class="flex gap-sm">
                            <form method="post" action="<?= BASE_URL ?>/index.php?action=group_invite_respond" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                <input type="hidden" name="invitation_id" value="<?= (int) $inv['id'] ?>">
                                <input type="hidden" name="decision" value="accept">
                                <button type="submit" class="btn btn-primary btn-sm">Accept</button>
                            </form>
                            <form method="post" action="<?= BASE_URL ?>/index.php?action=group_invite_respond" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                <input type="hidden" name="invitation_id" value="<?= (int) $inv['id'] ?>">
                                <input type="hidden" name="decision" value="decline">
                                <button type="submit" class="btn btn-secondary btn-sm">Decline</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <form method="get" action="<?= BASE_URL ?>/index.php" class="card mb-3 flex flex-wrap gap-sm" style="align-items:center;">
        <input type="hidden" name="action" value="groups">
        <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Search groups by name or topic..." value="<?= $esc($search) ?>">
        <select name="category" class="form-control" style="max-width:240px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $esc($cat) ?>"<?= $selectedCategory === $cat ? ' selected' : '' ?>><?= $esc($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($search !== '' || $selectedCategory !== ''): ?>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=groups">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($groups)): ?>
        <div class="card text-center">
            <h3>No groups found</h3>
            <p class="text-muted mb-0">Try another search or create a new agricultural group.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($groups as $g): ?>
                <?php
                $gid = (int) $g['id'];
                $isMember = !empty($g['is_member']);
                $hasInvite = !empty($g['has_pending_invite']);
                ?>
                <article class="card group-card">
                    <div class="group-card-cover">
                        <?php if (!empty($g['cover_image'])): ?>
                            <img src="<?= $esc(BASE_URL . '/' . ltrim((string) $g['cover_image'], '/')) ?>" alt="<?= $esc($g['name']) ?>" loading="lazy">
                        <?php endif; ?>
                    </div>
                    <div class="group-card-body">
                        <div class="flex flex-between mb-1">
                            <span class="badge"><?= $esc($g['category']) ?></span>
                            <span class="badge <?= $g['privacy'] === 'private' ? 'badge-readonly' : 'badge-write' ?>"><?= $esc(ucfirst($g['privacy'])) ?></span>
                        </div>
                        <h3 class="mb-1"><a href="<?= BASE_URL ?>/index.php?action=group&amp;id=<?= $gid ?>"><?= $esc($g['name']) ?></a></h3>
                        <p class="text-muted mb-2" style="font-size:0.9rem;"><?= $esc(mb_strimwidth((string) $g['description'], 0, 120, '...')) ?></p>
                        <div class="flex flex-between" style="align-items:center;margin-top:auto;">
                            <span class="text-muted ae-inline-ic" style="font-size:0.85rem;"><?= ae_icon('users', 14) ?> <?= (int) $g['member_count'] ?> members</span>
                            <a class="btn btn-sm <?= $isMember ? 'btn-secondary' : 'btn-primary' ?>" href="<?= BASE_URL ?>/index.php?action=group&amp;id=<?= $gid ?>">
                                <?= $isMember ? 'Open Group' : ($hasInvite ? 'Invited' : 'View Group') ?>
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
