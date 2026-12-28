<?php
$isLoggedIn = $authController->isAuthenticated();
?>
<section class="hero">
    <div class="container">
        <h1>Sustainable agriculture, <span class="hero-accent">straight from the field</span>.</h1>
        <p class="lead">
            AgriEco connects local Tunisian farmers, consumers and agricultural associations directly—with a living community feed, transparent Éco A–E ratings, local products and events.
        </p>
        <div class="hero-actions">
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

<section class="container page-wrap">
    <div class="grid grid-3 ae-stagger">
        <article class="card card-hover" data-reveal>
            <h2 class="card-title mb-2">Direct Farmer Network</h2>
            <p class="text-muted mb-2">
                Connect directly with local producers, join agricultural groups, share field insights, and message farmers in real time.
            </p>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=groups">Explore Groups</a>
        </article>
        <article class="card card-hover" data-reveal>
            <h2 class="card-title mb-2">Community Events</h2>
            <p class="text-muted mb-2">
                Discover practical irrigation workshops, heirloom seed swaps, harvest fairs and solidarity initiatives across Tunisia.
            </p>
            <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=events">See Upcoming Events</a>
        </article>
        <article class="card card-hover" data-reveal>
            <h2 class="card-title mb-2">Transparent Éco Score</h2>
            <p class="text-muted mb-2">
                Every product and practice is rated from A to E so buyers can support greener, water-conscious farming.
            </p>
            <div class="eco-scale">
                <span class="eco-badge eco-a" data-tooltip="Outstanding">A</span>
                <span class="eco-badge eco-b" data-tooltip="Very good">B</span>
                <span class="eco-badge eco-c" data-tooltip="Average">C</span>
                <span class="eco-badge eco-d" data-tooltip="Below average">D</span>
                <span class="eco-badge eco-e" data-tooltip="Poor">E</span>
            </div>
        </article>
    </div>
</section>
