<?php
$isLoggedIn = $authController->isAuthenticated();
?>
<section class="hero ae-hero">
    <div
        class="ae-hero-bg"
        style="background-image: url('<?= htmlspecialchars(BASE_URL . '/assets/images/hero-home.webp', ENT_QUOTES, 'UTF-8') ?>');"
        data-parallax="0.16"
        aria-hidden="true"
    ></div>
    <div class="ae-hero-scrim" aria-hidden="true"></div>
    <div class="ae-olive-leaves" aria-hidden="true">
        <svg class="ae-leaf ae-leaf-1" viewBox="0 0 32 16" width="28" height="14" fill="currentColor"><path d="M2 8C8 1 20 1 30 8C20 15 8 15 2 8Z"/></svg>
        <svg class="ae-leaf ae-leaf-2" viewBox="0 0 32 16" width="22" height="11" fill="currentColor"><path d="M2 8C8 1 20 1 30 8C20 15 8 15 2 8Z"/></svg>
        <svg class="ae-leaf ae-leaf-3" viewBox="0 0 32 16" width="26" height="13" fill="currentColor"><path d="M2 8C8 1 20 1 30 8C20 15 8 15 2 8Z"/></svg>
        <svg class="ae-leaf ae-leaf-4" viewBox="0 0 32 16" width="18" height="9" fill="currentColor"><path d="M2 8C8 1 20 1 30 8C20 15 8 15 2 8Z"/></svg>
    </div>

    <div class="container ae-hero-content">
        <h1 class="ae-hero-title">
            <span class="ae-hero-line" style="--line-i:0">Sustainable agriculture,</span>
            <span class="ae-hero-line" style="--line-i:1"><span class="hero-accent">straight from the field</span>.</span>
        </h1>
        <p class="lead ae-hero-lead">
            AgriEco connects local Tunisian farmers, consumers and agricultural associations directly—with a living community feed, transparent Éco A–E ratings, local products and events.
        </p>
        <div class="hero-actions ae-hero-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=feed">Explore Community Feed</a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=events">Browse Events</a>
            <a class="btn btn-light" href="<?= BASE_URL ?>/index.php?action=products">Shop Local Products</a>
            <?php if ($isLoggedIn): ?>
                <a class="btn btn-light" href="<?= BASE_URL ?>/index.php?action=dashboard">Go to Dashboard</a>
            <?php else: ?>
                <a class="btn btn-light" href="<?= BASE_URL ?>/index.php?action=register">Create an Account</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="container page-wrap ae-home-pillars">
    <div class="grid grid-3 ae-stagger">
        <article class="card card-hover ae-tilt-card" data-reveal="scale" style="--reveal-i:0">
            <h2 class="card-title mb-2">Direct Farmer Network</h2>
            <p class="text-muted mb-2">
                Connect directly with local producers, join agricultural groups, share field insights, and message farmers in real time.
            </p>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=groups">Explore Groups</a>
        </article>
        <article class="card card-hover ae-tilt-card" data-reveal="scale" style="--reveal-i:1">
            <h2 class="card-title mb-2">Community Events</h2>
            <p class="text-muted mb-2">
                Discover practical irrigation workshops, heirloom seed swaps, harvest fairs and solidarity initiatives across Tunisia.
            </p>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events">See Upcoming Events</a>
        </article>
        <article class="card card-hover ae-tilt-card" data-reveal="scale" style="--reveal-i:2">
            <h2 class="card-title mb-2">Transparent Éco Score</h2>
            <p class="text-muted mb-2">
                Every product and practice is rated from A to E so buyers can support greener, water-conscious farming.
            </p>
            <div class="eco-scale" data-eco-pop>
                <span class="eco-badge eco-a" data-tooltip="Outstanding">A</span>
                <span class="eco-badge eco-b" data-tooltip="Very good">B</span>
                <span class="eco-badge eco-c" data-tooltip="Average">C</span>
                <span class="eco-badge eco-d" data-tooltip="Below average">D</span>
                <span class="eco-badge eco-e" data-tooltip="Poor">E</span>
            </div>
        </article>
    </div>
</section>
