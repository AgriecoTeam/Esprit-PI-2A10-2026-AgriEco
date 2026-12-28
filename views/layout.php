<?php
require_once __DIR__ . '/partials/icons.php';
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
<?php if (!empty($flash['message'])): ?>
    <?php $flashType = (string) ($flash['type'] ?? 'info'); ?>
    <div class="ae-toast-container" aria-live="polite" aria-atomic="true">
        <div class="ae-toast ae-toast-<?= $esc($flashType) ?>" role="status">
            <span class="ae-toast-body">
                <?php if ($flashType === 'success'): ?>
                    <svg class="ae-toast-check" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path pathLength="1" d="M5 12.5 9.5 17 19 7.5"/>
                    </svg>
                <?php endif; ?>
                <span><?= $esc($flash['message']) ?></span>
            </span>
            <button type="button" class="ae-toast-close" aria-label="Dismiss notification">&times;</button>
        </div>
    </div>
<?php endif; ?>
<main class="site-main ae-main-enter" id="main-content">
    <?= $content ?? '' ?>
</main>

<!-- Facebook-style Post Lightbox Modal -->
<div class="agri-modal-backdrop hidden" id="post-lightbox-modal" role="dialog" aria-modal="true" aria-labelledby="post-lightbox-title">
    <div class="agri-modal post-lightbox card">
        <div class="agri-modal-head">
            <h3 id="post-lightbox-title" class="mb-0">Post</h3>
            <button type="button" class="btn-icon-muted js-close-post-lightbox" aria-label="Close">&times;</button>
        </div>
        <div class="post-lightbox-body" id="post-lightbox-content"></div>
        <div class="post-lightbox-footer">
            <a class="btn btn-primary btn-sm" id="post-lightbox-open-page" href="#">Open full post &amp; comments</a>
            <button type="button" class="btn btn-outline btn-sm js-close-post-lightbox">Close</button>
        </div>
    </div>
</div>

<?php if ($layoutLoggedIn): ?>
    <!-- Share Confirmation Modal -->
    <div class="agri-modal-backdrop hidden" id="share-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="share-modal-title">
        <div class="agri-modal card">
            <div class="agri-modal-head">
                <h3 id="share-modal-title" class="mb-0">Share Post</h3>
                <button type="button" class="btn-icon-muted js-close-share-modal" aria-label="Close">&times;</button>
            </div>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=post_share" id="share-confirm-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                <input type="hidden" name="post_id" id="share-modal-post-id" value="">
                <p class="text-muted mb-2">Choose who can see this shared post:</p>
                <div class="share-options mb-3">
                    <label class="share-option-card">
                        <input type="radio" name="visibility" value="public" checked>
                        <div>
                            <strong>Public Share</strong>
                            <div class="text-muted" style="font-size:0.84rem;">Visible on your public profile and in public feeds.</div>
                        </div>
                    </label>
                    <?php if (!$layoutIsAdmin): ?>
                        <label class="share-option-card">
                            <input type="radio" name="visibility" value="private">
                            <div>
                                <strong>Private Share</strong>
                                <div class="text-muted" style="font-size:0.84rem;">Only visible to you on your profile. Hidden from everyone else.</div>
                            </div>
                        </label>
                    <?php endif; ?>
                </div>
                <div class="flex flex-between gap-sm">
                    <button type="button" class="btn btn-outline js-close-share-modal">Cancel</button>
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
                    <h3 id="report-modal-title" class="mb-0">Report a Problem</h3>
                    <button type="button" class="btn-icon-muted js-close-report-modal" aria-label="Close">&times;</button>
                </div>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=report_submit" enctype="multipart/form-data" id="report-problem-form" novalidate>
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
                        <input type="text" id="report-subject" name="subject" class="form-control" data-required="1" data-maxlen="150" data-label="Subject" placeholder="Brief summary of the issue">
                        <div class="field-error" aria-live="polite"></div>
                    </div>
                    <div class="form-group">
                        <label for="report-description">Description</label>
                        <textarea id="report-description" name="description" class="form-control" rows="4" data-required="1" data-maxlen="3000" data-label="Description" placeholder="Describe what happened..."></textarea>
                        <div class="field-error" aria-live="polite"></div>
                    </div>
                    <div class="form-group">
                        <label for="report-attachment">Screenshot or Attachment (optional, JPG/PNG/WEBP/PDF)</label>
                        <input type="file" id="report-attachment" name="attachment" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf" data-allow-pdf="1" data-max-bytes="5242880">
                        <div class="field-error" aria-live="polite"></div>
                    </div>
                    <div class="flex flex-between gap-sm">
                        <button type="button" class="btn btn-outline js-close-report-modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Floating Messenger-Style Chat Widget -->
    <div class="messenger-dock" id="messenger-dock" data-csrf="<?= $esc($csrfToken ?? '') ?>" data-user-id="<?= (int) ($_SESSION['user_id'] ?? 0) ?>" data-can-write="<?= $layoutCanWrite ? '1' : '0' ?>">
        <div class="messenger-window card hidden" id="messenger-window" aria-label="Floating chat window">
            <div class="messenger-header">
                <strong id="messenger-title">Messages</strong>
                <div class="messenger-header-actions">
                    <button type="button" class="messenger-ctrl-btn hidden" id="messenger-back-btn" title="Back to conversations">&larr;</button>
                    <button type="button" class="messenger-ctrl-btn" id="messenger-minimize-btn" title="Minimize">&mdash;</button>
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
                        <form id="messenger-send-form" class="messenger-input-row" novalidate>
                            <input type="text" id="messenger-input" class="form-control form-control-sm" placeholder="Type a message..." data-required="1" data-maxlen="2000" data-label="Message" autocomplete="off">
                            <button type="submit" class="btn btn-primary btn-sm">Send</button>
                        </form>
                        <div class="field-error messenger-field-error" id="messenger-input-error" aria-live="polite"></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <button type="button" class="messenger-launcher" id="messenger-launcher" aria-label="Open chat">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            <span>Messages</span>
            <span class="messenger-badge hidden" id="messenger-unread-badge">0</span>
        </button>
    </div>
<?php endif; ?>

<script src="<?= BASE_URL ?>/assets/js/stars.js" defer></script>
<?php
require __DIR__ . '/partials/dock.php';
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/delete_modal.php';
require __DIR__ . '/partials/scripts.php';
