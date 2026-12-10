<?php
$post = $post ?? null;
?>
<section class="container section" style="max-width:740px;">
    <p class="mb-2"><a href="<?= BASE_URL ?>/index.php?action=feed">&larr; Back to Social Feed</a></p>
    <?php if ($post === null): ?>
        <div class="card text-center">
            <h2>Post not found</h2>
            <p class="text-muted mb-0">This post may have been removed or is awaiting moderation.</p>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/../partials/post_card.php'; ?>
    <?php endif; ?>
</section>
