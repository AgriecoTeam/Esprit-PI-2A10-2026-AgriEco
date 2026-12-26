<?php

declare(strict_types=1);

/** @var UserModel $user */
$role = (string) $user->getRole();
$canWrite = (bool) ($canWrite ?? false);
$purchaseStats = $purchaseStats ?? ['items_bought' => 0, 'order_count' => 0, 'total_spent' => 0.0, 'recent_orders' => []];
$farmerData = $farmerData ?? ['listings' => [], 'ratings' => [], 'avg_rating' => null, 'rating_count' => 0];

$itemsBought = (int) ($purchaseStats['items_bought'] ?? 0);
$orderCount = (int) ($purchaseStats['order_count'] ?? 0);
$totalSpent = (float) ($purchaseStats['total_spent'] ?? 0.0);
$recentOrders = $purchaseStats['recent_orders'] ?? [];

$listings = $farmerData['listings'] ?? [];
$ratings = $farmerData['ratings'] ?? [];
$avgRating = $farmerData['avg_rating'] ?? null;
$ratingCount = (int) ($farmerData['rating_count'] ?? 0);
?>
<section class="container section">
    <div class="page-header flex flex-between">
        <div>
            <h1>Dashboard</h1>
            <p class="text-muted mb-0">
                Welcome back, <strong><?= htmlspecialchars((string) $user->getUsername(), ENT_QUOTES, 'UTF-8') ?></strong>
                <span class="badge badge-role-<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars(strtoupper($role), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </p>
        </div>
        <div class="flex">
            <a href="index.php?action=products" class="btn btn-outline">Browse Products</a>
            <?php if ($role === 'agriculteur' && $canWrite): ?>
                <a href="index.php?action=product_create" class="btn btn-primary">+ Add Product</a>
            <?php elseif ($role === 'admin'): ?>
                <a href="index.php?action=admin" class="btn btn-primary">Admin Panel</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($role === 'client'): ?>
        <div class="grid grid-3 mb-3">
            <div class="card">
                <span class="text-muted" style="font-size: 0.85rem;">Items Bought</span>
                <h2 class="mt-1 mb-0"><?= $itemsBought ?></h2>
            </div>
            <div class="card">
                <span class="text-muted" style="font-size: 0.85rem;">Orders Placed</span>
                <h2 class="mt-1 mb-0"><?= $orderCount ?></h2>
            </div>
            <div class="card">
                <span class="text-muted" style="font-size: 0.85rem;">Total Spent</span>
                <h2 class="mt-1 mb-0"><?= htmlspecialchars(number_format($totalSpent, 2), ENT_QUOTES, 'UTF-8') ?> TND</h2>
            </div>
        </div>

        <div class="card">
            <h2 class="card-title mb-2">Your Purchases</h2>
            <?php if ($recentOrders === []): ?>
                <p class="text-muted mb-0">You haven't bought any items yet.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><?= htmlspecialchars((string) ($order['product_label'] ?? ('Product #' . (int) ($order['product_id'] ?? 0))), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) ($order['quantity'] ?? 0) ?></td>
                                    <td><?= htmlspecialchars(number_format((float) ($order['total_price'] ?? 0), 2), ENT_QUOTES, 'UTF-8') ?> TND</td>
                                    <td><?= htmlspecialchars((string) ($order['status'] ?? 'confirmed'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <?php elseif ($role === 'agriculteur'): ?>
        <div class="grid grid-3 mb-3">
            <div class="card">
                <span class="text-muted" style="font-size: 0.85rem;">Active &amp; Listed Products</span>
                <h2 class="mt-1 mb-0"><?= count($listings) ?></h2>
            </div>
            <div class="card">
                <span class="text-muted" style="font-size: 0.85rem;">Average Eco Rating</span>
                <h2 class="mt-1 mb-0">
                    <?= $avgRating !== null ? htmlspecialchars(number_format((float) $avgRating, 1), ENT_QUOTES, 'UTF-8') . ' / 5' : 'N/A' ?>
                </h2>
            </div>
            <div class="card">
                <span class="text-muted" style="font-size: 0.85rem;">Total Ratings Received</span>
                <h2 class="mt-1 mb-0"><?= $ratingCount ?></h2>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="card">
                <div class="flex flex-between mb-2">
                    <h2 class="card-title mb-0">My Listings</h2>
                    <?php if ($canWrite): ?>
                        <a href="index.php?action=product_create" class="btn btn-outline btn-sm">+ New</a>
                    <?php endif; ?>
                </div>
                <?php if ($listings === []): ?>
                    <p class="text-muted mb-0">No product listings yet.</p>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Stock</th>
                                    <th>Price</th>
                                    <th>Éco</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listings as $item): ?>
                                    <?php $pid = (int) ($item['id'] ?? 0); ?>
                                    <tr>
                                        <td>
                                            <a href="index.php?action=product_show&id=<?= $pid ?>">
                                                <strong><?= htmlspecialchars((string) ($item['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars((string) ($item['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= (int) ($item['quantity'] ?? 0) ?></td>
                                        <td><?= htmlspecialchars(number_format((float) ($item['price'] ?? 0), 2), ENT_QUOTES, 'UTF-8') ?> TND</td>
                                        <td><span class="badge badge-write"><?= htmlspecialchars((string) ($item['eco_score'] ?? 'C'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h2 class="card-title mb-2">Ratings on My Listings</h2>
                <?php if ($ratings === []): ?>
                    <p class="text-muted mb-0">No ratings received on your listings yet.</p>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Rating</th>
                                    <th>Reviewer</th>
                                    <th>Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ratings as $r): ?>
                                    <tr>
                                        <td><?= htmlspecialchars((string) ($r['product_label'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><strong><?= (int) ($r['rating'] ?? 0) ?> / 5</strong></td>
                                        <td><?= htmlspecialchars((string) ($r['reviewer_username'] ?? 'User'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string) ($r['comment'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <div class="card">
            <h2 class="card-title mb-2">Account Overview</h2>
            <p class="text-muted mb-2">
                Email: <strong><?= htmlspecialchars((string) $user->getEmail(), ENT_QUOTES, 'UTF-8') ?></strong>
                &bull; Write Access: <strong><?= $canWrite ? 'Enabled' : 'Disabled' ?></strong>
            </p>
            <?php if ($role === 'admin'): ?>
                <p class="mb-0">
                    Open <a href="index.php?action=users">Users</a> and click <strong>View</strong> on any account to inspect its purchases, listings, and ratings.
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>