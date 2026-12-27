<?php

declare(strict_types=1);

$product = $product ?? null;
$ratingSummary = is_array($ratingSummary ?? null) ? $ratingSummary : [];
$csrfToken = (string) ($csrfToken ?? '');

$readField = static function ($item, string $key, string $default = ''): string {
    if (is_array($item)) {
        return (string) ($item[$key] ?? $default);
    }
    if (is_object($item)) {
        $method = 'get' . str_replace('_', '', ucwords($key, '_'));
        if (method_exists($item, $method)) {
            $val = $item->{$method}();
            return $val !== null ? (string) $val : $default;
        }
    }
    return $default;
};

$pid = (int) $readField($product, 'id', '0');
$sellerId = (int) $readField($product, 'seller_id', '0');
$label = $readField($product, 'label', 'Product');
$description = $readField($product, 'description', '');
$price = (float) $readField($product, 'price', '0');
$stock = (int) $readField($product, 'quantity', '0');
$ecoScore = strtoupper($readField($product, 'eco_score', 'B'));
$imgFile = basename($readField($product, 'image', ''));
$imgSrc = $imgFile !== ''
    ? BASE_URL . '/assets/ProdPics/' . rawurlencode($imgFile)
    : BASE_URL . '/assets/img/placeholder-product.svg';

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$currentRole = (string) ($_SESSION['role'] ?? 'client');
$isAuthenticated = isset($authController) && $authController instanceof AuthController && $authController->isAuthenticated();
$canManage = $currentUserId > 0 && ($currentRole === 'admin' || ($currentRole === 'agriculteur' && $sellerId === $currentUserId));

$avgRating = isset($ratingSummary['average']) ? (float) $ratingSummary['average'] : 0.0;
$ratingCount = isset($ratingSummary['count']) ? (int) $ratingSummary['count'] : 0;
?>
<section class="container section">
    <div class="section-header">
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/index.php?action=products">Back to Products</a>
        <?php if ($canManage): ?>
            <div class="actions">
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=product_edit&amp;id=<?= $pid ?>">Edit Product</a>
                <form method="post" action="<?= BASE_URL ?>/index.php?action=product_delete&amp;id=<?= $pid ?>" class="inline-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>" class="detail-img">
        </div>

        <div class="card card-body">
            <div class="card-meta">
                <span class="eco-badge eco-<?= htmlspecialchars(strtolower($ecoScore), ENT_QUOTES, 'UTF-8') ?>">Eco <?= htmlspecialchars($ecoScore, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="muted">Stock: <?= $stock ?></span>
            </div>
            <h1><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="price"><?= number_format($price, 2) ?> TND</p>

            <?php if ($description !== ''): ?>
                <p><?= nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8')) ?></p>
            <?php endif; ?>

            <p class="muted">
                Eco Rating: <?= number_format($avgRating, 1) ?> / 5 (<?= $ratingCount ?> review<?= $ratingCount === 1 ? '' : 's' ?>)
            </p>

            <form method="post" action="<?= BASE_URL ?>/index.php?action=cart_add" class="inline-form section-gap" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="product_id" value="<?= $pid ?>">
                <label for="cart_qty">Quantity</label>
                <input id="cart_qty" type="text" inputmode="numeric" name="quantity" data-required="1" data-type="number" data-min="1" data-max="<?= max(1, $stock) ?>" data-step="1" data-label="Quantity" value="1">
                <button type="submit" class="btn btn-secondary" <?= $stock <= 0 ? 'disabled' : '' ?>>Add to Cart</button>
            </form>

            <form method="post" action="<?= BASE_URL ?>/index.php?action=place_command" class="inline-form section-gap" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="product_id" value="<?= $pid ?>">
                <label for="order_qty">Order Qty</label>
                <input id="order_qty" type="text" inputmode="numeric" name="quantity" data-required="1" data-type="number" data-min="1" data-max="<?= max(1, $stock) ?>" data-step="1" data-label="Order Qty" value="1">
                <button type="submit" class="btn btn-primary" <?= ($stock <= 0 || !$isAuthenticated) ? 'disabled' : '' ?>>Place Order</button>
            </form>
            <?php if (!$isAuthenticated): ?>
                <p class="muted"><a href="<?= BASE_URL ?>/index.php?action=login">Log in</a> to place a direct order.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card card-body section-gap">
        <h2>Eco Rating</h2>
        <?php if ($isAuthenticated): ?>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=product_eco_rate" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="product_id" value="<?= $pid ?>">
                <div class="form-group">
                    <label for="eco_rating">Rating (1-5)</label>
                    <select id="eco_rating" name="rating">
                        <option value="5">5 - Excellent</option>
                        <option value="4">4 - Good</option>
                        <option value="3">3 - Fair</option>
                        <option value="2">2 - Low</option>
                        <option value="1">1 - Poor</option>
                    </select>
                </div>
                <div class="form-group form-group-full">
                    <label for="eco_comment">Comment</label>
                    <textarea id="eco_comment" name="comment" rows="3" placeholder="Share notes on packaging, freshness, or farming practices..."></textarea>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-secondary">Submit Rating</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted"><a href="<?= BASE_URL ?>/index.php?action=login">Log in</a> to rate this product.</p>
        <?php endif; ?>
    </div>
</section>