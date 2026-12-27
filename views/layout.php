<?php
$bodyClass = 'front-office';
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$layoutLoggedIn = $authController->isAuthenticated();
$layoutIsAdmin = $layoutLoggedIn && $authController->hasRole('admin');
$layoutCanWrite = $layoutLoggedIn && $authController->canWrite();
if (!isset($extraScripts)) {
    $extraScripts = ['assets/js/social.js'];
} elseif (!in_array('assets/js/social.js', (array) $extraScripts, true)) {
    $extraScripts[] = 'assets/js/social.js';
}
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/navbar.php';
?>
<main class="site-main" id="main-content">
    <?php if (!empty($flash['message'])): ?>
        <div class="container">
            <div class="alert alert-<?= $esc($flash['type'] ?? 'info') ?>" role="alert">
                <?= $esc($flash['message']) ?>
            </div>
        </div>
    <?php endif; ?>
    <?= $content ?? '' ?>
</main>

<!-- Post Detail Modal (bigger view with reactions, comments, shares down below) -->
<div class="agri-modal-backdrop hidden" id="post-detail-modal" role="dialog" aria-modal="true" aria-labelledby="post-detail-modal-title">
    <div class="agri-modal agri-modal-lg card">
        <div class="agri-modal-head">
            <h3 id="post-detail-modal-title" class="mb-0">Post</h3>
            <button type="button" class="btn-icon-muted js-close-post-modal" aria-label="Close">&times;</button>
        </div>
        <div id="post-detail-modal-body" class="post-detail-modal-body"></div>
    </div>
</div>

<?php if ($layoutLoggedIn): ?>
    <!-- Confirmation Modal (Delete Post / Remove Share) -->
    <div class="agri-modal-backdrop hidden" id="confirm-action-modal" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
        <div class="agri-modal card">
            <div class="agri-modal-head">
                <h3 id="confirm-modal-title" class="mb-0">Confirm Action</h3>
                <button type="button" class="btn-icon-muted js-close-confirm-modal" aria-label="Close">&times;</button>
            </div>
            <p id="confirm-modal-message" class="mb-3">Are you sure you want to continue?</p>
            <div class="flex flex-between gap-sm">
                <button type="button" class="btn btn-secondary js-close-confirm-modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirm-modal-submit">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Share Confirmation Modal -->
    <div class="agri-modal-backdrop hidden" id="share-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="share-modal-title">
        <div class="agri-modal card">
            <div class="agri-modal-head">
                <h3 id="share-modal-title" class="mb-0">Share Post</h3>
                <button type="button" class="btn-icon-muted js-close-share-modal" aria-label="Close">&times;</button>
            </div>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=post_share" id="share-confirm-form">
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                <input type="hidden" name="post_id" id="share-modal-post-id" value="">
                <p class="text-muted mb-2">Choose who can see this shared post:</p>
                <div class="share-options mb-3">
                    <label class="share-option-card">
                        <input type="radio" name="visibility" value="public" checked>
                        <div>
                            <strong>🌍 Public Share</strong>
                            <div class="text-muted" style="font-size:0.84rem;">Visible on your public profile and in public feeds.</div>
                        </div>
                    </label>
                    <?php if (!$layoutIsAdmin): ?>
                        <label class="share-option-card">
                            <input type="radio" name="visibility" value="private">
                            <div>
                                <strong>🔒 Private Share</strong>
                                <div class="text-muted" style="font-size:0.84rem;">Only visible to you on your profile. Hidden from everyone else.</div>
                            </div>
                        </label>
                    <?php endif; ?>
                </div>
                <div class="flex flex-between gap-sm">
                    <button type="button" class="btn btn-secondary js-close-share-modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Confirm Share</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$layoutIsAdmin): ?>
        <!-- Report a Problem Modal -->
        <div class="agri-modal-backdrop hidden" id="report-problem-modal" role="dialog" aria-modal="true" aria-labelledby="report-modal-title">
            <div class="agri-modal card">
                <div class="agri-modal-head">
                    <h3 id="report-modal-title" class="mb-0">(!) Report a Problem</h3>
                    <button type="button" class="btn-icon-muted js-close-report-modal" aria-label="Close">&times;</button>
                </div>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=report_submit" enctype="multipart/form-data" novalidate data-validate-form="report_submit">
                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                    <div class="form-group">
                        <label for="report-category">Problem Type</label>
                        <select id="report-category" name="category" class="form-control">
                            <option value="technical">Technical problem</option>
                            <option value="bug">Bug</option>
                            <option value="inappropriate_content">Inappropriate content</option>
                            <option value="abusive_user">Abusive user</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="report-subject">Subject</label>
                        <input type="text" id="report-subject" name="subject" class="form-control" placeholder="Brief summary of the issue">
                    </div>
                    <div class="form-group">
                        <label for="report-description">Description</label>
                        <textarea id="report-description" name="description" class="form-control" rows="4" placeholder="Describe what happened..."></textarea>
                    </div>
                    <div class="form-group">
                        <label for="report-attachment">Screenshot or Attachment (optional, JPG/PNG/WEBP/PDF)</label>
                        <input type="file" id="report-attachment" name="attachment" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf">
                    </div>
                    <div class="flex flex-between gap-sm">
                        <button type="button" class="btn btn-secondary js-close-report-modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Floating Facebook Messenger-Style Chat Widget -->
    <div class="messenger-dock" id="messenger-dock" data-csrf="<?= $esc($csrfToken ?? '') ?>" data-user-id="<?= (int) ($_SESSION['user_id'] ?? 0) ?>" data-can-write="<?= $layoutCanWrite ? '1' : '0' ?>">
        <div class="messenger-window card hidden" id="messenger-window" aria-label="Floating chat window">
            <div class="messenger-header">
                <strong id="messenger-title">Messages</strong>
                <div class="messenger-header-actions">
                    <button type="button" class="messenger-ctrl-btn hidden" id="messenger-back-btn" title="Back to conversations">&larr;</button>
                    <button type="button" class="messenger-ctrl-btn" id="messenger-minimize-btn" title="Minimize">—</button>
                    <button type="button" class="messenger-ctrl-btn" id="messenger-close-btn" title="Close">&times;</button>
                </div>
            </div>
            <div class="messenger-body" id="messenger-body">
                <div id="messenger-conv-pane">
                    <div class="messenger-new-chat">
                        <select id="messenger-new-user" class="form-control form-control-sm">
                            <option value="">Start new chat...</option>
                        </select>
                        <button type="button" class="btn btn-primary btn-sm" id="messenger-start-btn">Chat</button>
                    </div>
                    <div id="messenger-conv-list" class="messenger-conv-list">
                        <p class="text-muted p-2 mb-0" style="font-size:0.86rem;">Loading conversations...</p>
                    </div>
                </div>
                <div id="messenger-thread-pane" class="hidden">
                    <div id="messenger-messages" class="messenger-messages"></div>
                    <?php if ($layoutCanWrite): ?>
                        <form id="messenger-send-form" class="messenger-input-row" novalidate data-validate-form="messenger_send">
                            <input type="text" id="messenger-input" class="form-control form-control-sm" placeholder="Type a message..." autocomplete="off">
                            <button type="submit" class="btn btn-primary btn-sm">Send</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <button type="button" class="messenger-launcher" id="messenger-launcher" aria-label="Open chat">
            💬 <span>Messages</span>
            <span class="messenger-badge hidden" id="messenger-unread-badge">0</span>
        </button>
    </div>
<?php endif; ?>

<?php
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/scripts.php';
