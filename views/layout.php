<?php
$bodyClass = 'front-office';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/navbar.php';
?>
<?php if (!empty($flash['message'])): ?>
    <div class="ae-toast-container" aria-live="polite" aria-atomic="true">
        <div class="ae-toast ae-toast-<?= htmlspecialchars((string) ($flash['type'] ?? 'info'), ENT_QUOTES, 'UTF-8') ?>" role="status">
            <span><?= htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8') ?></span>
            <button type="button" class="ae-toast-close" aria-label="Dismiss notification">&times;</button>
        </div>
    </div>
<?php endif; ?>
<main class="site-main ae-main-enter" id="main-content">
    <?= $content ?? '' ?>
</main>
<script src="<?= BASE_URL ?>/assets/js/stars.js" defer></script>
<?php
require __DIR__ . '/partials/dock.php';
require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/delete_modal.php';
require __DIR__ . '/partials/scripts.php';
