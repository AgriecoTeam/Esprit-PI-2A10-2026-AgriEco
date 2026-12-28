<?php
if (!function_exists('ae_icon')) {
    require_once __DIR__ . '/icons.php';
}
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$reactionsMap = PostController::REACTIONS;
$isLoggedIn = $authController->isAuthenticated();
$isAdmin = $isLoggedIn && $authController->hasRole('admin');
$canWrite = $isLoggedIn && $authController->canWrite();
$viewerId = $isLoggedIn ? (int) ($_SESSION['user_id'] ?? 0) : null;
$postId = (int) $post['id'];
$authorId = (int) $post['user_id'];
$authorName = ($post['full_name'] ?? '') !== '' ? $post['full_name'] : $post['username'];
$authorAvatar = ($post['avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $post['avatar'], '/') : '';
$authorInitial = strtoupper(mb_substr((string) $authorName, 0, 1, 'UTF-8'));
$createdTs = strtotime((string) $post['created_at']);
$createdLabel = $createdTs !== false ? date('M j, Y \a\t g:i A', $createdTs) : (string) $post['created_at'];
$userReaction = $post['user_reaction'] ?? null;
$totalReactions = (int) ($post['total_reactions'] ?? 0);
$commentCount = (int) ($post['comment_count'] ?? 0);
$shareCount = (int) ($post['share_count'] ?? 0);
$reactors = $post['reactors'] ?? [];
$maskedComments = $post['masked_comments'] ?? [];
$shareUrl = BASE_URL . '/index.php?action=post&id=' . $postId;
$loginRedirect = BASE_URL . '/index.php?action=login&redirect=' . urlencode('index.php?action=post&id=' . $postId);
$isGroupPost = !empty($post['group_id']);
$isSharedEntry = !empty($post['shared_by_id']);
$sharedById = $isSharedEntry ? (int) $post['shared_by_id'] : 0;
$shareVisibility = $post['share_visibility'] ?? 'public';
?>
<article class="card post-card<?= $isSharedEntry ? ' post-card-shared' : '' ?>" id="post-<?= $postId ?>" data-post-id="<?= $postId ?>">
    <?php if ($isSharedEntry): ?>
        <div class="post-shared-banner flex flex-between">
            <span>
                <?php if ($shareVisibility === 'private'): ?>
                    <span class="ae-inline-ic"><?= ae_icon('lock', 14) ?> <strong>Privately shared</strong> by you (only visible to you)</span>
                <?php else: ?>
                    <span class="ae-inline-ic"><?= ae_icon('repeat-2', 14) ?> <strong>Publicly shared</strong> by <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $sharedById ?>"><?= $esc(($post['shared_by_name'] ?? '') !== '' ? $post['shared_by_name'] : $post['shared_by_username']) ?></a></span>
                <?php endif; ?>
            </span>
            <?php if ($viewerId !== null && $viewerId === $sharedById): ?>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=share_remove" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <input type="hidden" name="post_id" value="<?= $postId ?>">
                    <button type="submit" class="btn-link-muted">Remove share</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <header class="post-header">
        <div class="post-author-wrap">
            <a class="post-author-avatar-link" href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $authorId ?>" aria-label="<?= $esc($authorName) ?>">
                <?php if ($authorAvatar !== ''): ?>
                    <img class="avatar" src="<?= $esc($authorAvatar) ?>" alt="<?= $esc($authorName) ?>">
                <?php else: ?>
                    <span class="avatar avatar-fallback" aria-hidden="true"><?= $esc($authorInitial) ?></span>
                <?php endif; ?>
            </a>
            <div class="post-author-meta">
                <div class="post-author-name">
                    <a class="post-author-title" href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $authorId ?>"><strong><?= $esc($authorName) ?></strong></a>
                    <span class="badge badge-role-<?= $esc($post['role']) ?>"><?= $esc($post['role']) ?></span>
                    <?php if ($isSharedEntry): ?>
                        <span class="badge">Original Author</span>
                    <?php endif; ?>
                </div>
                <div class="post-time">
                    <span>@<?= $esc($post['username']) ?></span>
                    <?php if (!empty($post['location'])): ?>
                        <span class="ae-inline-ic">· <?= ae_icon('map-pin', 13) ?> <?= $esc($post['location']) ?></span>
                    <?php endif; ?>
                    <span>· <a href="<?= $esc($shareUrl) ?>" class="post-permalink"><?= $esc($createdLabel) ?></a></span>
                </div>
            </div>
        </div>
        <?php if (!$isSharedEntry && $viewerId !== null && $viewerId === $authorId): ?>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=post_delete" class="inline-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                <input type="hidden" name="post_id" value="<?= $postId ?>">
                <button
                    type="submit"
                    class="btn-icon-muted"
                    title="Delete post"
                    aria-label="Delete post"
                    data-delete-trigger
                    data-entity="post"
                    data-action="<?= BASE_URL ?>/index.php?action=post_delete"
                    data-id-field="post_id"
                    data-id="<?= $postId ?>"
                    data-name="<?= $esc(mb_strimwidth((string) ($post['display_content'] ?: ('Post by ' . $authorName)), 0, 80, '...')) ?>"
                    data-date="<?= $esc($createdLabel) ?>"
                    data-csrf="<?= $esc($csrfToken ?? '') ?>"
                ><?= ae_icon('trash-2', 16) ?></button>
            </form>
        <?php endif; ?>
    </header>

    <?php if (($post['display_content'] ?? '') !== ''): ?>
        <div class="post-body js-open-post-modal" data-post-id="<?= $postId ?>" data-post-url="<?= $esc($shareUrl) ?>" role="button" tabindex="0" aria-label="Open post">
            <p><?= nl2br($esc($post['display_content'])) ?></p>
            <?php if (($post['moderation_status'] ?? '') === 'masked'): ?>
                <p class="post-mod-note">This post was moderated by AgriEco.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($post['media'])): ?>
        <div class="post-media js-open-post-modal" data-post-id="<?= $postId ?>" data-post-url="<?= $esc($shareUrl) ?>" role="button" tabindex="0" aria-label="Open post media">
            <?php foreach ($post['media'] as $media): ?>
                <img src="<?= $esc(BASE_URL . '/' . ltrim((string) $media['file_path'], '/')) ?>" alt="Post media" loading="lazy">
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="post-stats">
        <button type="button" class="post-stat-btn js-open-reactors" data-post-id="<?= $postId ?>" <?= $totalReactions === 0 ? 'disabled' : '' ?>>
            <span class="reaction-emoji-stack">
                <?php foreach ($reactionsMap as $rKey => $rInfo): ?>
                    <?php if (($post['reaction_counts'][$rKey] ?? 0) > 0): ?>
                        <span><?= $rInfo['emoji'] ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </span>
            <span class="js-reaction-total" data-post-id="<?= $postId ?>"><?= $totalReactions ?></span>
            <span><?= $totalReactions === 1 ? 'reaction' : 'reactions' ?></span>
        </button>
        <div class="post-stats-right">
            <span class="js-comment-count" data-post-id="<?= $postId ?>"><?= $commentCount ?> <?= $commentCount === 1 ? 'comment' : 'comments' ?></span>
            <?php if (!$isGroupPost): ?>
                <span>·</span>
                <span class="js-share-count" data-post-id="<?= $postId ?>"><?= $shareCount ?> <?= $shareCount === 1 ? 'share' : 'shares' ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="post-actions">
        <div class="reaction-wrapper">
            <?php if ($isLoggedIn): ?>
                <button type="button" class="post-action-btn js-reaction-trigger<?= $userReaction ? ' is-reacted' : '' ?>" data-post-id="<?= $postId ?>">
                    <span class="js-user-reaction-emoji" data-post-id="<?= $postId ?>"><?= $userReaction ? $reactionsMap[$userReaction]['emoji'] : ae_icon('thumbs-up', 16) ?></span>
                    <span class="js-user-reaction-label" data-post-id="<?= $postId ?>"><?= $userReaction ? $reactionsMap[$userReaction]['label'] : 'React' ?></span>
                </button>
                <div class="reaction-picker" role="group" aria-label="Choose a reaction">
                    <?php foreach ($reactionsMap as $rKey => $rInfo): ?>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=post_react" class="inline-form js-react-form" data-post-id="<?= $postId ?>" data-reaction="<?= $esc($rKey) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                            <input type="hidden" name="post_id" value="<?= $postId ?>">
                            <input type="hidden" name="reaction_type" value="<?= $esc($rKey) ?>">
                            <button type="submit" class="reaction-option<?= $userReaction === $rKey ? ' active' : '' ?>" title="<?= $esc($rInfo['label']) ?>" aria-label="<?= $esc($rInfo['label']) ?>"><?= $rInfo['emoji'] ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <a class="post-action-btn" href="<?= $esc($loginRedirect) ?>"><?= ae_icon('thumbs-up', 16) ?> React</a>
            <?php endif; ?>
        </div>

        <?php if (!$isAdmin): ?>
            <button type="button" class="post-action-btn js-focus-comment" data-post-id="<?= $postId ?>">
                <?= ae_icon('message-circle', 16) ?> Comment
            </button>
        <?php endif; ?>

        <?php if (!$isGroupPost): ?>
            <?php if ($isLoggedIn): ?>
                <button type="button" class="post-action-btn js-open-share-modal" data-post-id="<?= $postId ?>" data-share-url="<?= $esc($shareUrl) ?>">
                    <?= ae_icon('repeat-2', 16) ?> Share
                </button>
            <?php else: ?>
                <a class="post-action-btn" href="<?= $esc($loginRedirect) ?>"><?= ae_icon('repeat-2', 16) ?> Share</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="reactors-drawer hidden" id="reactors-<?= $postId ?>">
        <div class="reactors-drawer-head">
            <strong>Reactions</strong>
            <button type="button" class="btn-icon-muted js-close-reactors" data-post-id="<?= $postId ?>">&times;</button>
        </div>
        <?php if (empty($reactors)): ?>
            <p class="text-muted mb-0" style="font-size:0.88rem;">No reactions yet.</p>
        <?php else: ?>
            <ul class="reactors-list">
                <?php foreach ($reactors as $r): ?>
                    <?php $rName = ($r['full_name'] ?? '') !== '' ? $r['full_name'] : $r['username']; ?>
                    <li>
                        <span><?= $reactionsMap[$r['reaction_type']]['emoji'] ?? '👍' ?></span>
                        <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= (int) $r['user_id'] ?>"><?= $esc($rName) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <section class="post-comments" aria-label="Comments">
        <div class="comments-list" id="comments-list-<?= $postId ?>">
            <?php foreach ($post['comments'] as $comment): ?>
                <?php
                $cid = (int) $comment['id'];
                $cAuthorId = (int) $comment['user_id'];
                $cName = ($comment['full_name'] ?? '') !== '' ? $comment['full_name'] : $comment['username'];
                $cAvatar = ($comment['avatar'] ?? '') !== '' ? BASE_URL . '/' . ltrim((string) $comment['avatar'], '/') : '';
                $cInitial = strtoupper(mb_substr((string) $cName, 0, 1, 'UTF-8'));
                $cTs = strtotime((string) $comment['created_at']);
                $cTime = $cTs !== false ? date('M j, H:i', $cTs) : (string) $comment['created_at'];
                $isDeleted = ($comment['moderation_status'] ?? '') === 'deleted';
                $isEdited = !empty($comment['is_edited']) && !$isDeleted;
                $isCommentAuthor = $viewerId !== null && $viewerId === $cAuthorId;
                ?>
                <div class="comment-item" id="comment-<?= $cid ?>">
                    <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $cAuthorId ?>">
                        <?php if ($cAvatar !== ''): ?>
                            <img class="avatar avatar-sm" src="<?= $esc($cAvatar) ?>" alt="<?= $esc($cName) ?>">
                        <?php else: ?>
                            <span class="avatar avatar-sm avatar-fallback"><?= $esc($cInitial) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="comment-bubble">
                        <div class="comment-meta">
                            <span>
                                <a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= $cAuthorId ?>"><strong><?= $esc($cName) ?></strong></a>
                                <?php if ($isEdited): ?>
                                    <span class="comment-tag">(Modified)</span>
                                <?php endif; ?>
                            </span>
                            <span class="comment-time"><?= $esc($cTime) ?></span>
                        </div>

                        <?php if ($isDeleted): ?>
                            <p class="comment-text comment-deleted"><?= $esc($comment['display_content']) ?></p>
                        <?php else: ?>
                            <p class="comment-text" id="comment-text-<?= $cid ?>"><?= nl2br($esc($comment['display_content'])) ?></p>

                            <?php if ($isCommentAuthor && !$isAdmin): ?>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=comment_edit" class="comment-edit-form hidden" id="comment-edit-form-<?= $cid ?>" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="comment_id" value="<?= $cid ?>">
                                    <input type="text" name="content" class="form-control form-control-sm" value="<?= $esc($comment['display_content']) ?>" data-required="1" data-maxlen="2000" data-label="Comment">
                                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                    <button type="button" class="btn btn-secondary btn-sm js-cancel-edit-comment" data-comment-id="<?= $cid ?>">Cancel</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if (!$isDeleted && (($isCommentAuthor && !$isAdmin) || $isAdmin)): ?>
                        <div class="comment-menu-wrap">
                            <button
                                type="button"
                                class="comment-more-btn js-comment-menu-toggle"
                                data-comment-id="<?= $cid ?>"
                                aria-label="Comment options"
                                aria-expanded="false"
                                aria-controls="comment-menu-<?= $cid ?>"
                                title="More options"
                            >&#8943;</button>
                            <div class="comment-more-menu hidden" id="comment-menu-<?= $cid ?>" role="menu">
                                <?php if ($isCommentAuthor && !$isAdmin): ?>
                                    <button type="button" class="comment-menu-item js-edit-comment-btn" data-comment-id="<?= $cid ?>" role="menuitem">Edit</button>
                                <?php endif; ?>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=comment_delete" class="comment-menu-form" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="comment_id" value="<?= $cid ?>">
                                    <button type="submit" class="comment-menu-item is-danger" role="menuitem">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($maskedComments)): ?>
            <div class="masked-comments-section">
                <button type="button" class="btn-link-muted js-toggle-masked" data-post-id="<?= $postId ?>">
                    Show masked comments (<?= count($maskedComments) ?>)
                </button>
                <div class="masked-comments-list hidden" id="masked-comments-<?= $postId ?>">
                    <?php foreach ($maskedComments as $mc): ?>
                        <?php
                        $mcName = ($mc['full_name'] ?? '') !== '' ? $mc['full_name'] : $mc['username'];
                        $mcTs = strtotime((string) $mc['created_at']);
                        $mcTime = $mcTs !== false ? date('M j, H:i', $mcTs) : (string) $mc['created_at'];
                        ?>
                        <div class="comment-item comment-item-masked">
                            <div class="comment-bubble">
                                <div class="comment-meta">
                                    <span>
                                        <strong><?= $esc($mcName) ?></strong>
                                        <span class="comment-tag comment-tag-masked">(Masked)</span>
                                    </span>
                                    <span class="comment-time"><?= $esc($mcTime) ?></span>
                                </div>
                                <p class="comment-text"><?= nl2br($esc($mc['display_content'])) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <p class="text-muted mb-0" style="font-size:0.85rem;">Administrators moderate content and cannot write comments.</p>
        <?php elseif ($canWrite): ?>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=post_comment" class="comment-form js-comment-form" data-post-id="<?= $postId ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                <input type="hidden" name="post_id" value="<?= $postId ?>">
                <input type="text" name="content" id="comment-input-<?= $postId ?>" class="form-control form-control-sm" placeholder="Write a comment..." data-required="1" data-maxlen="2000" data-label="Comment">
                <button type="submit" class="btn btn-primary btn-sm">Send</button>
            </form>
        <?php elseif ($isLoggedIn): ?>
            <p class="text-muted mb-0" style="font-size:0.85rem;">Your account is in read-only mode.</p>
        <?php else: ?>
            <p class="comment-login-hint"><a href="<?= $esc($loginRedirect) ?>">Log in</a> to write a comment.</p>
        <?php endif; ?>
    </section>
</article>
