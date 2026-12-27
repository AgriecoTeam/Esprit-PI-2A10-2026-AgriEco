<?php
$currentPage = $currentPage ?? '';
$isLoggedIn = $authController->isAuthenticated();
$isAdmin = $isLoggedIn && $authController->hasRole('admin');
$navUsername = (string) ($_SESSION['username'] ?? '');
$navRole = (string) ($_SESSION['role'] ?? '');
$navAttrs = static function (string $page, string $extraClass = '') use ($currentPage): string {
    $class = trim('nav-link ' . $extraClass . ($currentPage === $page ? ' active' : ''));
    return 'class="' . $class . '"' . ($currentPage === $page ? ' aria-current="page"' : '');
};
?>
<header class="site-header">
    <nav class="navbar container" aria-label="Main navigation">
        <a class="brand" href="<?= BASE_URL ?>/index.php?action=home">
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true" focusable="false">
                <path fill="currentColor" d="M20 4C10 4 4 9 4 15c0 2 1 4 3 5 0-5 3-9 9-11-4 3-6 6-6.5 11C15 20 20 15 20 4z"/>
            </svg>
            <span>AgriEco</span>
        </a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Toggle navigation menu">
        <label for="nav-toggle" class="nav-burger" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </label>
        <ul class="nav-menu">
            <li><a <?= $navAttrs('feed') ?> href="<?= BASE_URL ?>/index.php?action=feed">Feed</a></li>
            <li><a <?= $navAttrs('catalogue') ?> href="<?= BASE_URL ?>/index.php?action=products">Products</a></li>
            <li><a <?= $navAttrs('events') ?> href="<?= BASE_URL ?>/index.php?action=events">Events</a></li>
            <li><a <?= $navAttrs('groups') ?> href="<?= BASE_URL ?>/index.php?action=groups">Groups</a></li>
            <?php if ($isLoggedIn): ?>
                <li><a <?= $navAttrs('chat') ?> href="<?= BASE_URL ?>/index.php?action=chat">Messages</a></li>
                <li><a <?= $navAttrs('profile') ?> href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= (int) ($_SESSION['user_id'] ?? 0) ?>">Profile</a></li>
                <li><a <?= $navAttrs('dashboard') ?> href="<?= BASE_URL ?>/index.php?action=dashboard">Dashboard</a></li>
                <?php if ($authController->hasRole('agriculteur')): ?>
                    <li><a <?= $navAttrs('don_suivi') ?> href="<?= BASE_URL ?>/index.php?action=don_suivi">Mes dons</a></li>
                <?php elseif ($authController->hasRole('association')): ?>
                    <li><a <?= $navAttrs('don_list') ?> href="<?= BASE_URL ?>/index.php?action=don_list">Dons</a></li>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <li><a <?= $navAttrs('admin') ?> href="<?= BASE_URL ?>/index.php?action=admin">Admin</a></li>
                <?php else: ?>
                    <li>
                        <button type="button" class="nav-link nav-report-btn js-open-report-modal" title="Report a problem" aria-label="Report a problem">
                            <span class="report-bang">!</span> Report
                        </button>
                    </li>
                <?php endif; ?>

                <li>
                    <a <?= $navAttrs('notifications') ?> href="<?= BASE_URL ?>/index.php?action=notifications" aria-label="Notifications" title="Notifications">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                            <path fill="currentColor" d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm7-6v-5c0-3.1-1.6-5.6-4.5-6.300V4a2.500 2.500 0 0 0-5 0v.700C6.600 5.400 5 7.900 5 11v5l-2 2v1h18v-1z"/>
                        </svg>
                        <?php if (($nbNotifications ?? 0) > 0): ?>
                            <span class="ev-sidebar-badge"><?= (int) $nbNotifications ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-avatar-wrap">
                    <button
                        type="button"
                        id="ae-avatar-trigger"
                        class="nav-avatar-btn"
                        aria-expanded="false"
                        aria-haspopup="true"
                        aria-controls="ae-avatar-menu"
                    >
                        <span class="nav-avatar-circle" aria-hidden="true"><?= htmlspecialchars($navUsername !== '' ? strtoupper(substr($navUsername, 0, 1)) : 'U', ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($navUsername, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge badge-role-<?= htmlspecialchars($navRole, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($navRole, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="nav-avatar-caret" aria-hidden="true">&#9662;</span>
                    </button>
                    <div id="ae-avatar-menu" class="nav-dropdown" hidden>
                        <div class="nav-dropdown-header">
                            <span class="nav-dropdown-name"><?= htmlspecialchars($navUsername, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-muted" style="font-size:0.8rem;"><?= $authController->canWrite() ? 'Active account' : 'Read-only mode' ?></span>
                        </div>
                        <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=dashboard">My Dashboard</a>
                        <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=products">Browse Products</a>
                        <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=my_registrations">My Registrations</a>
                        <?php if ($authController->hasRole('agriculteur')): ?>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=my_events">My Events</a>
                            <?php if ($authController->canWrite()): ?>
                                <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=product_create">Add Product</a>
                                <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=events_create">Publish Event</a>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($authController->hasRole('agriculteur')): ?>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=don_propose">Proposer un don</a>
                        <?php elseif ($authController->hasRole('association')): ?>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=don_mes_demandes">Mes demandes</a>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <div class="nav-dropdown-sep"></div>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=admin">Admin Overview</a>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=categories">Manage Categories</a>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=users">Manage Users</a>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=admin_events">Moderate Events</a>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=admin_moderation">Content Moderation</a>
                            <a class="nav-dropdown-item" href="<?= BASE_URL ?>/index.php?action=admin_reports">Reports</a>
                        <?php endif; ?>
                        <div class="nav-dropdown-sep"></div>
                        <form method="post" action="<?= BASE_URL ?>/index.php?action=logout" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="nav-dropdown-item nav-dropdown-danger">Log out</button>
                        </form>
                    </div>
                </li>
            <?php else: ?>
                <li><a <?= $navAttrs('login') ?> href="<?= BASE_URL ?>/index.php?action=login">Login</a></li>
                <li><a <?= $navAttrs('register', 'nav-cta') ?> href="<?= BASE_URL ?>/index.php?action=register">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>