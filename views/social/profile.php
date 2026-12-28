<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$profileUser = $profile['user'];
$profileId = (int) $profileUser->getId();
$displayName = $profileUser->getDisplayName();
$avatarPath = $profileUser->getAvatar() !== '' ? BASE_URL . '/' . ltrim($profileUser->getAvatar(), '/') : '';
$initial = strtoupper(mb_substr($displayName, 0, 1, 'UTF-8'));
$isLoggedIn = $authController->isAuthenticated();
$viewerId = $isLoggedIn ? (int) ($_SESSION['user_id'] ?? 0) : null;
$isOwnProfile = $viewerId !== null && $viewerId === $profileId;
$isAdminProfile = $profileUser->getRole() === 'admin';
$viewerIsAdmin = $isLoggedIn && $authController->hasRole('admin');
$isFollowing = (bool) ($profile['is_following'] ?? false);
$posts = $posts ?? [];
?>
<section class="container section" style="max-width:860px;">
    <div class="card profile-header-card mb-3">
        <div class="profile-header-top">
            <div class="profile-avatar-wrap">
                <?php if ($avatarPath !== ''): ?>
                    <img class="avatar avatar-xl" src="<?= $esc($avatarPath) ?>" alt="<?= $esc($displayName) ?>">
                <?php else: ?>
                    <span class="avatar avatar-xl avatar-fallback"><?= $esc($initial) ?></span>
                <?php endif; ?>
            </div>
            <div class="profile-info">
                <div class="flex flex-wrap gap-sm" style="align-items:center;">
                    <h1 class="mb-0" style="font-size:1.75rem;"><?= $esc($displayName) ?></h1>
                    <span class="badge badge-role-<?= $esc($profileUser->getRole()) ?>"><?= $isAdminProfile ? 'Moderator / Admin' : $esc($profileUser->getRole()) ?></span>
                </div>
                <p class="text-muted mb-1">@<?= $esc($profileUser->getUsername()) ?><?php if ($profileUser->getLocation() !== ''): ?> · <span class="ae-inline-ic"><?= ae_icon('map-pin', 14) ?> <?= $esc($profileUser->getLocation()) ?></span><?php endif; ?></p>
                <?php if ($profileUser->getBio() !== ''): ?>
                    <p class="mb-2"><?= nl2br($esc($profileUser->getBio())) ?></p>
                <?php endif; ?>

                <?php if (!$isAdminProfile): ?>
                    <div class="profile-stats">
                        <span><strong><?= (int) ($profile['posts_count'] ?? 0) ?></strong> posts</span>
                        <a href="<?= BASE_URL ?>/index.php?action=followers&amp;id=<?= $profileId ?>"><strong><?= (int) ($profile['followers_count'] ?? 0) ?></strong> followers</a>
                        <a href="<?= BASE_URL ?>/index.php?action=following&amp;id=<?= $profileId ?>"><strong><?= (int) ($profile['following_count'] ?? 0) ?></strong> following</a>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0" style="font-size:0.9rem;">Platform Moderator Account</p>
                <?php endif; ?>
            </div>
            <div class="profile-actions">
                <?php if ($isOwnProfile): ?>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=profile_edit">Edit Profile</a>
                    <?php if ($isAdminProfile): ?>
                        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=admin_moderation">Moderation Dashboard</a>
                    <?php endif; ?>
                <?php elseif ($isLoggedIn && !$isAdminProfile): ?>
                    <?php if (!$viewerIsAdmin): ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=follow_toggle" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                            <input type="hidden" name="user_id" value="<?= $profileId ?>">
                            <input type="hidden" name="redirect_to" value="profile">
                            <button type="submit" class="btn <?= $isFollowing ? 'btn-secondary' : 'btn-primary' ?>"><?= $isFollowing ? 'Unfollow' : 'Follow' ?></button>
                        </form>
                    <?php endif; ?>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=chat&amp;user_id=<?= $profileId ?>"><?= ae_icon('message-circle', 16) ?> Message</a>
                <?php elseif (!$isLoggedIn && !$isAdminProfile): ?>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=login&amp;redirect=<?= urlencode('index.php?action=profile&id=' . $profileId) ?>">Follow</a>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=login&amp;redirect=<?= urlencode('index.php?action=chat&user_id=' . $profileId) ?>"><?= ae_icon('message-circle', 16) ?> Message</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <h2 class="mb-2">Posts &amp; Shares</h2>
    <?php if (empty($posts)): ?>
        <div class="card text-center">
            <p class="text-muted mb-0">No posts published yet.</p>
        </div>
    <?php else: ?>
        <div class="feed-stream">
            <?php foreach ($posts as $post): ?>
                <?php require __DIR__ . '/../partials/post_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
