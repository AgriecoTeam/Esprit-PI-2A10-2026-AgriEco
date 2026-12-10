<?php

/*
 * Personal space (front office).
 * Variables from index.php (action=dashboard): $user (UserModel).
 */

require_once __DIR__ . '/partials/helpers.php';

$profileRole = $user->getRole();
$address = trim((string) $user->getAddress());

$ecoLegend = [
    ['class' => 'eco-a', 'label' => 'Éco A', 'text' => 'Outstanding environmental performance.'],
    ['class' => 'eco-b', 'label' => 'Éco B', 'text' => 'Very good environmental performance.'],
    ['class' => 'eco-c', 'label' => 'Éco C', 'text' => 'Average environmental performance.'],
    ['class' => 'eco-d', 'label' => 'Éco D', 'text' => 'Below average environmental performance.'],
    ['class' => 'eco-e', 'label' => 'Éco E', 'text' => 'Poor environmental performance.'],
];

ob_start();

?>
<div class="container">
    <div class="page-header">
        <h1>Welcome, <?= e($user->getUsername()) ?></h1>
        <p class="text-muted">Your AgriEco personal space.</p>
    </div>

    <div class="grid grid-2 section" style="padding-top:0;">
        <article class="card card-accent">
            <div class="card-header">
                <h2 class="card-title">My profile</h2>
                <?= roleBadge($profileRole) ?>
            </div>

            <dl class="meta-list">
                <dt>ID</dt>
                <dd><?= e($user->getId()) ?></dd>

                <dt>Name</dt>
                <dd><?= e($user->getUsername()) ?></dd>

                <dt>Email</dt>
                <dd><?= e($user->getMail()) ?></dd>

                <dt>Phone</dt>
                <dd><?= e($user->getPhoneNum()) ?></dd>

                <dt>Address</dt>
                <dd><?= $address !== '' ? e($address) : '<span class="text-muted">Not provided</span>' ?></dd>

                <dt>Account type</dt>
                <dd><?= roleBadge($profileRole) ?></dd>

                <dt>Member since</dt>
                <dd><?= e(formatDate($user->getCreatedAt(), true)) ?></dd>
            </dl>

            <?php if ($profileRole === 'admin'): ?>
                <p class="mt-3 mb-0">
                    <a class="btn btn-secondary" href="index.php?action=admin">Open the Back Office</a>
                </p>
            <?php endif; ?>
        </article>

        <article class="card card-accent">
            <div class="card-header">
                <h2 class="card-title">Éco score legend</h2>
            </div>

            <p class="text-muted">Every AgriEco product carries an environmental rating from A to E.</p>

            <ul style="list-style:none;margin:0;padding:0;display:grid;gap:0.8rem;">
                <?php foreach ($ecoLegend as $item): ?>
                    <li class="flex">
                        <span class="eco-badge <?= e($item['class']) ?>"><?= e($item['label']) ?></span>
                        <span><?= e($item['text']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </article>
    </div>
</div>
<?php

$content = ob_get_clean();
$title = 'My Space';

require __DIR__ . '/layout.php';
