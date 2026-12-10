<?php

/*
 * Front-office layout.
 * Expects: $content (HTML built by the view), $title (optional), $extraScripts (optional).
 */

require_once __DIR__ . '/partials/helpers.php';

$bodyClass = 'front-office';
$flash = pullFlash();

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/navbar.php';

?>
<main class="site-main" id="main-content">
    <?php if ($flash !== null): ?>
        <div class="container">
            <?php require __DIR__ . '/partials/flash.php'; ?>
        </div>
    <?php endif; ?>

    <?= $content ?? '' ?>
</main>
<?php

require __DIR__ . '/partials/footer.php';
require __DIR__ . '/partials/scripts.php';
