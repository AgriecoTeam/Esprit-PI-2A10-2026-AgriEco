<?php if (!empty($flash['message'])): ?>
    <div class="alert alert-<?= e($flash['type'] ?? 'info') ?>" role="alert">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>
