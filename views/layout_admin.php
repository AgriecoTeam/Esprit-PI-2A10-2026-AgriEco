<?php

/*
 * Back-office layout (sidebar + topbar).
 * Expects: $content (HTML built by the view), $title (breadcrumb), $activePage (sidebar key).
 */

require_once __DIR__ . '/partials/helpers.php';

AccessControl::requireRole('admin');

$bodyClass = 'back-office';
$activePage = $activePage ?? 'dashboard';
$adminUsername = (string) ($_SESSION['username'] ?? '');
$flash = pullFlash();

require __DIR__ . '/partials/head.php';

?>
<div class="admin-shell">

    <aside class="admin-sidebar" aria-label="Back office navigation">
        <div class="admin-brand">
            <span>AgriEco</span>
            <span class="backoffice-tag">BACKOFFICE</span>
        </div>

        <div class="admin-user">
            <span><?= e($adminUsername) ?></span>
            <?= roleBadge('admin') ?>
        </div>

        <nav class="admin-nav">
            <?php foreach (AccessControl::adminMenu() as $key => [$menuLabel, $menuAction]): ?>
                <a
                    class="admin-link<?= $activePage === $key ? ' active' : '' ?>"
                    href="index.php?action=<?= e($menuAction) ?>"
                    <?= $activePage === $key ? 'aria-current="page"' : '' ?>
                >
                    <?= e($menuLabel) ?>
                </a>
            <?php endforeach; ?>

            <a class="admin-link" href="index.php?action=dashboard">Mon espace</a>
            <a class="admin-link" href="index.php?action=catalogue">Voir le site public</a>
        </nav>

        <form class="admin-logout-form" method="post" action="index.php?action=logout">
            <?= csrfField() ?>
            <button type="submit" class="admin-link">Logout</button>
        </form>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <p class="admin-crumb">
                Back Office / <strong><?= e($title ?? 'Dashboard') ?></strong>
            </p>

            <div class="admin-session">
                <span>Signed in as <?= e($adminUsername) ?></span>
                <?= roleBadge('admin') ?>
            </div>
        </header>

        <main class="admin-content" id="main-content">
            <?php require __DIR__ . '/partials/flash.php'; ?>

            <?= $content ?? '' ?>
        </main>
    </div>

</div>
<?php

require __DIR__ . '/partials/scripts.php';
