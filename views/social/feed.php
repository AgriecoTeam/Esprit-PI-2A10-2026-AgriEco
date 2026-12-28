<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$posts = $posts ?? [];
$recommendedGroups = $recommendedGroups ?? [];
$feedFilter = $feedFilter ?? 'all';
$isLoggedIn = $authController->isAuthenticated();
$isAdmin = $isLoggedIn && $authController->hasRole('admin');
$canWrite = $isLoggedIn && $authController->canWrite();
$viewerId = $isLoggedIn ? (int) ($_SESSION['user_id'] ?? 0) : null;
$viewerName = ($_SESSION['full_name'] ?? '') !== '' ? (string) $_SESSION['full_name'] : (string) ($_SESSION['username'] ?? '');
$viewerAvatar = ($_SESSION['avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $_SESSION['avatar'], '/') : '';
$viewerInitial = strtoupper(mb_substr($viewerName !== '' ? $viewerName : 'A', 0, 1, 'UTF-8'));
$builtInGifs = [
    'assets/gifs/harvest.svg' => 'Fresh Harvest',
    'assets/gifs/sunny-farm.svg' => 'Sunny Farm',
    'assets/gifs/organic.svg' => '100% Organic',
    'assets/gifs/eco-life.svg' => 'AgriEco Community',
];
$emojis = ['🌾', '🚜', '🌱', '🍅', '🌿', '🐄', '🐓', '🌻', '☀️', '🌧️', '👍', '❤️', '😂', '😮', '🎉', '✅'];
?>
<section class="container social-layout">
    <div class="social-main">
        <?php if ($isLoggedIn && $canWrite): ?>
            <div class="card composer-card mb-3">
                <form method="post" action="<?= BASE_URL ?>/index.php?action=post_create" enctype="multipart/form-data" id="post-composer-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <input type="hidden" name="selected_gif" id="composer-selected-gif" value="">

                    <div class="composer-top">
                        <?php if ($viewerAvatar !== ''): ?>
                            <img class="avatar" src="<?= $esc($viewerAvatar) ?>" alt="<?= $esc($viewerName) ?>">
                        <?php else: ?>
                            <span class="avatar avatar-fallback"><?= $esc($viewerInitial) ?></span>
                        <?php endif; ?>
                        <textarea name="content" id="composer-textarea" class="form-control composer-textarea" rows="3" placeholder="What's happening on your farm?" data-maxlen="5000" data-label="Post content"></textarea>
                    </div>

                    <div class="composer-preview hidden" id="composer-preview">
                        <img id="composer-preview-img" src="" alt="Attachment preview">
                        <button type="button" class="btn btn-sm btn-secondary" id="composer-clear-media">Remove</button>
                    </div>

                    <div class="emoji-tray hidden" id="composer-emoji-tray" aria-label="Emoji picker">
                        <?php foreach ($emojis as $em): ?>
                            <button type="button" class="emoji-btn js-insert-emoji" data-emoji="<?= $esc($em) ?>"><?= $em ?></button>
                        <?php endforeach; ?>
                    </div>

                    <div class="gif-tray hidden" id="composer-gif-tray" aria-label="GIF picker">
                        <?php foreach ($builtInGifs as $gifPath => $gifLabel): ?>
                            <button type="button" class="gif-choice js-select-gif" data-gif="<?= $esc($gifPath) ?>" data-gif-url="<?= $esc(BASE_URL . '/' . $gifPath) ?>">
                                <img src="<?= $esc(BASE_URL . '/' . $gifPath) ?>" alt="<?= $esc($gifLabel) ?>">
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="composer-toolbar">
                        <div class="composer-tools">
                            <label class="composer-tool-btn" for="composer-media-input">
                                <?= ae_icon('image', 16) ?>
                                <span>Photo / GIF</span>
                                <input type="file" id="composer-media-input" name="media" accept="image/jpeg,image/png,image/webp,image/gif" class="visually-hidden">
                            </label>
                            <button type="button" class="composer-tool-btn" id="toggle-emoji-picker">
                                <?= ae_icon('smile', 16) ?>
                                <span>Emoji</span>
                            </button>
                            <button type="button" class="composer-tool-btn" id="toggle-gif-picker">
                                <?= ae_icon('clapperboard', 16) ?>
                                <span>Farm GIFs</span>
                            </button>
                        </div>
                        <button type="submit" class="btn btn-primary">Publish</button>
                    </div>
                </form>
            </div>
        <?php elseif ($isLoggedIn): ?>
            <div class="alert alert-warning mb-3">Your account is in read-only mode. Contact an administrator to publish posts.</div>
        <?php else: ?>
            <div class="card guest-banner mb-3">
                <div>
                    <h2 class="mb-1">Welcome to the AgriEco Farmers Network</h2>
                    <p class="text-muted mb-0">Explore public farm updates, harvests, and discussions. Log in or register to post, react, comment, follow farmers, and chat.</p>
                </div>
                <div class="flex gap-sm">
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=login">Log in</a>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=register">Register</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <div class="feed-tabs ae-segmented mb-3" data-segmented>
                <span class="ae-seg-pill" aria-hidden="true"></span>
                <a class="feed-tab<?= $feedFilter === 'all' ? ' active' : '' ?>" href="<?= BASE_URL ?>/index.php?action=feed&amp;filter=all">For You (Prioritized)</a>
                <a class="feed-tab<?= $feedFilter === 'following' ? ' active' : '' ?>" href="<?= BASE_URL ?>/index.php?action=feed&amp;filter=following">Following</a>
            </div>
        <?php endif; ?>

        <?php if (empty($posts)): ?>
            <div class="card text-center ae-empty-state" data-reveal="fade">
                <div class="ae-empty-icon" aria-hidden="true"><?= ae_icon('sprout', 30) ?></div>
                <h3>No posts yet</h3>
                <p class="text-muted">
                    <?= $feedFilter === 'following' ? 'Follow some farmers or switch to "For You" to discover public posts.' : 'Be the first to share what is happening on your farm!' ?>
                </p>
                <div class="ae-empty-actions">
                    <?php if ($isLoggedIn && $canWrite && $feedFilter !== 'following'): ?>
                        <button type="button" class="btn btn-primary btn-sm js-focus-composer">
                            <?= ae_icon('pen-line', 15) ?>
                            <span>Write the first post</span>
                        </button>
                    <?php elseif ($feedFilter === 'following'): ?>
                        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=feed&amp;filter=all">Explore For You</a>
                    <?php else: ?>
                        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=login">Write the first post</a>
                    <?php endif; ?>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=groups">
                        <?= ae_icon('users', 15) ?>
                        <span>Browse groups</span>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="feed-stream">
                <?php foreach ($posts as $post): ?>
                    <?php require __DIR__ . '/../partials/post_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <aside class="social-sidebar">
        <?php if ($isLoggedIn): ?>
            <div class="card sidebar-card mb-3">
                <div class="flex gap-sm">
                    <?php if ($viewerAvatar !== ''): ?>
                        <img class="avatar" src="<?= $esc($viewerAvatar) ?>" alt="<?= $esc($viewerName) ?>">
                    <?php else: ?>
                        <span class="avatar avatar-fallback"><?= $esc($viewerInitial) ?></span>
                    <?php endif; ?>
                    <div>
                        <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $viewerId ?>"><strong><?= $esc($viewerName) ?></strong></a>
                        <div class="text-muted" style="font-size:0.85rem;">@<?= $esc($_SESSION['username'] ?? '') ?></div>
                    </div>
                </div>
                <div class="sidebar-quick-links mt-2">
                    <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $viewerId ?>">My Profile</a>
                    <a href="<?= BASE_URL ?>/index.php?action=followers&amp;id=<?= $viewerId ?>">Followers</a>
                    <a href="<?= BASE_URL ?>/index.php?action=following&amp;id=<?= $viewerId ?>">Following</a>
                    <a href="<?= BASE_URL ?>/index.php?action=chat">Messages</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="card sidebar-card">
            <div class="flex flex-between mb-2" style="align-items:center;">
                <h3 class="card-title mb-0">Recommended Groups</h3>
                <a href="<?= BASE_URL ?>/index.php?action=groups" style="font-size:0.85rem;">See all</a>
            </div>
            <?php if (empty($recommendedGroups)): ?>
                <div class="ae-empty-mini">
                    <span class="ae-empty-icon-sm" aria-hidden="true"><?= ae_icon('users', 22) ?></span>
                    <p class="text-muted mb-2">No groups available yet.</p>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=groups">Browse groups</a>
                </div>
            <?php else: ?>
                <ul class="discover-list">
                    <?php foreach ($recommendedGroups as $rg): ?>
                        <?php
                        $rgId = (int) $rg['id'];
                        $rgMember = !empty($rg['is_member']);
                        $rgInvited = !empty($rg['has_pending_invite']);
                        ?>
                        <li class="discover-item">
                            <a class="discover-user" href="<?= BASE_URL ?>/index.php?action=group&amp;id=<?= $rgId ?>">
                                <span class="avatar avatar-sm avatar-fallback" aria-hidden="true"><?= ae_icon('sprout', 16) ?></span>
                                <div>
                                    <strong><?= $esc($rg['name']) ?></strong>
                                    <div class="text-muted" style="font-size:0.78rem;">
                                        <?= $esc($rg['category']) ?> · <?= (int) $rg['member_count'] ?> members
                                        <?php if ($rgInvited): ?>
                                            · <span class="badge badge-role-agriculteur">Invited</span>
                                        <?php elseif ($rg['privacy'] === 'private'): ?>
                                            · <span class="ae-inline-ic"><?= ae_icon('lock', 12) ?> Private</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                            <?php if ($isLoggedIn && !$isAdmin): ?>
                                <?php if ($rgMember): ?>
                                    <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/index.php?action=group&amp;id=<?= $rgId ?>">Open</a>
                                <?php elseif ($rgInvited): ?>
                                    <a class="btn btn-sm btn-primary" href="<?= BASE_URL ?>/index.php?action=group&amp;id=<?= $rgId ?>">Respond</a>
                                <?php else: ?>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=group_join" class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="group_id" value="<?= $rgId ?>">
                                        <button type="submit" class="btn btn-sm btn-primary">Join</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/index.php?action=group&amp;id=<?= $rgId ?>">View</a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </aside>
</section>
