<?php

require_once __DIR__ . '/helpers.php';

$isLoggedIn = AccessControl::isAuthenticated();
$menu = AccessControl::menu();
$activeAction = $activeAction ?? ($_GET['action'] ?? '');
$navUsername = (string) ($_SESSION['username'] ?? '');
$navRole = (string) (AccessControl::currentRole() ?? '');

/* Every logged-in user gets a link to their personal space, even if the role menu has none. */
$menuHasDashboard = false;
foreach ($menu as [, $menuAction]) {
    if ($menuAction === 'dashboard') {
        $menuHasDashboard = true;
    }
}
if ($isLoggedIn && !$menuHasDashboard) {
    $menu[] = ['Mon espace', 'dashboard'];
}

$navAttrs = static function (string $action, string $extraClass = '') use ($activeAction): string {
    $isActive = $activeAction === $action;
    /* The highlighted call-to-action keeps its own colours: ".active" would wash them out. */
    $showActive = $isActive && $extraClass !== 'nav-cta';
    $class = implode(' ', array_filter(['nav-link', $extraClass, $showActive ? 'active' : '']));

    return 'class="' . $class . '"' . ($isActive ? ' aria-current="page"' : '');
};

?>
<header class="site-header">
    <nav class="navbar container" aria-label="Main navigation">
        <a class="brand" href="index.php?action=home"><img src="/agriecoP/assets/logoN.png"></a>

        <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Toggle navigation menu">
        <label for="nav-toggle" class="nav-burger" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </label>

        <ul class="nav-menu">
            <?php foreach ($menu as [$menuLabel, $menuAction]): ?>
                <li>
                    <a <?= $navAttrs($menuAction) ?> href="index.php?action=<?= e($menuAction) ?>">
                        <?= e($menuLabel) ?>
                    </a>
                </li>
            <?php endforeach; ?>

            <?php if ($isLoggedIn): ?>
                <li>
                    <span class="nav-user">
                        <?= e($navUsername) ?>
                        <?= roleBadge($navRole) ?>
                    </span>
                </li>
                <li>
                    <form method="post" action="index.php?action=logout">
                        <?= csrfField() ?>
                        <button type="submit" class="nav-link">Logout</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a <?= $navAttrs('login') ?> href="index.php?action=login">Login</a></li>
                <li><a <?= $navAttrs('register', 'nav-cta') ?> href="index.php?action=register">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
