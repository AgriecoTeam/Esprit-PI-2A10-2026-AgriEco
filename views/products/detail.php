<?php

declare(strict_types=1);

if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}

$product = $product ?? null;
$ratingSummary = is_array($ratingSummary ?? null) ? $ratingSummary : [];
$relatedProducts = is_array($relatedProducts ?? null) ? $relatedProducts : [];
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
$categoryId = (int) $readField($product, 'category_id', '0');
$categoryName = $readField($product, 'category_name', '');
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
$maxQty = max(1, $stock);
?>
<section class="container section">
    <div class="section-header">
        <a class="ae-back-pill" href="<?= BASE_URL ?>/index.php?action=products">
            <?= ae_icon('arrow-left', 16) ?>
            <span>Back to Products</span>
        </a>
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

    <div class="grid grid-2 ae-product-detail-grid">
        <div class="card ae-detail-media-card" data-reveal="fade">
            <div class="detail-media-panel">
                <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>" class="detail-img">
            </div>
        </div>

        <div class="card card-body ae-detail-info-card" data-reveal="rise">
            <div class="card-meta">
                <span class="eco-badge eco-<?= htmlspecialchars(strtolower($ecoScore), ENT_QUOTES, 'UTF-8') ?>" data-eco-pop>Eco <?= htmlspecialchars($ecoScore, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="muted">Stock: <?= $stock ?></span>
            </div>
            <h1><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="price ae-detail-price"><?= number_format($price, 2) ?> TND</p>

            <?php if ($description !== ''): ?>
                <p><?= nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8')) ?></p>
            <?php endif; ?>

            <p class="muted mb-1">
                <?php if ($ratingCount === 0): ?>
                    No reviews yet
                <?php else: ?>
                    Eco Rating: <?= number_format($avgRating, 1) ?> / 5 (<?= $ratingCount ?> review<?= $ratingCount === 1 ? '' : 's' ?>)
                <?php endif; ?>
            </p>

            <div class="ae-purchase-box">
                <div class="ae-qty-row">
                    <span class="ae-qty-label" id="ae-qty-label">Quantity</span>
                    <div
                        class="ae-qty-stepper"
                        data-qty-stepper
                        data-min="1"
                        data-max="<?= $maxQty ?>"
                        role="group"
                        aria-labelledby="ae-qty-label"
                    >
                        <button type="button" class="ae-qty-btn" data-qty-step="-1" aria-label="Decrease quantity" <?= $stock <= 0 ? 'disabled' : '' ?>>
                            <?= ae_icon('minus', 15) ?>
                        </button>
                        <span class="ae-qty-display" aria-live="polite">
                            <span class="ae-qty-num" data-qty-num>1</span>
                        </span>
                        <button type="button" class="ae-qty-btn" data-qty-step="1" aria-label="Increase quantity" <?= $stock <= 1 ? 'disabled' : '' ?>>
                            <?= ae_icon('plus', 15) ?>
                        </button>
                    </div>
                    <?php if ($stock <= 0): ?>
                        <span class="badge badge-readonly">Out of stock</span>
                    <?php endif; ?>
                </div>

                <div class="ae-product-actions-row">
                    <form method="post" action="<?= BASE_URL ?>/index.php?action=cart_add" class="ae-action-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                        <input type="hidden" id="cart_qty" name="quantity" class="js-synced-qty" value="1">
                        <button type="submit" class="btn btn-secondary btn-block" <?= $stock <= 0 ? 'disabled' : '' ?>>
                            <?= ae_icon('shopping-cart', 16) ?>
                            <span>Add to Cart</span>
                        </button>
                    </form>

                    <form method="post" action="<?= BASE_URL ?>/index.php?action=place_command" class="ae-action-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="product_id" value="<?= $pid ?>">
                        <input type="hidden" id="order_qty" name="quantity" class="js-synced-qty" value="1">
                        <button type="submit" class="btn btn-primary btn-block" <?= ($stock <= 0 || !$isAuthenticated) ? 'disabled' : '' ?>>
                            <span>Place Order</span>
                        </button>
                    </form>
                </div>

                <?php if (!$isAuthenticated): ?>
                    <p class="muted mb-0"><a href="<?= BASE_URL ?>/index.php?action=login">Log in</a> to place a direct order.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card card-body section-gap" data-reveal="rise">
        <h2>Eco Rating</h2>
        <?php if ($isAuthenticated): ?>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=product_eco_rate" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="product_id" value="<?= $pid ?>">
                <div class="form-group">
                    <label for="eco_rating">Rating (1-5)</label>
                    <select id="eco_rating" name="rating" class="form-control">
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
                    <button type="submit" class="btn btn-primary">Submit Rating</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted mb-0"><a href="<?= BASE_URL ?>/index.php?action=login">Log in</a> to rate this product.</p>
        <?php endif; ?>
    </div>

    <?php if (!empty($relatedProducts)): ?>
        <section class="section-gap ae-related-section" data-reveal="rise" aria-label="More from this category">
            <div class="section-header mb-2">
                <div>
                    <h2>More from this category</h2>
                    <?php if ($categoryName !== ''): ?>
                        <p class="muted">More local picks in <?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?>.</p>
                    <?php endif; ?>
                </div>
                <?php if ($categoryId > 0): ?>
                    <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=products&amp;category_id=<?= $categoryId ?>">See all</a>
                <?php endif; ?>
            </div>
            <div class="grid grid-4 ae-stagger">
                <?php foreach ($relatedProducts as $relIdx => $rel): ?>
                    <?php
                    $rId = (int) $readField($rel, 'id', '0');
                    $rLabel = $readField($rel, 'label', 'Product');
                    $rPrice = (float) $readField($rel, 'price', '0');
                    $rQty = (int) $readField($rel, 'quantity', '0');
                    $rEco = strtoupper($readField($rel, 'eco_score', 'B'));
                    $rImg = basename($readField($rel, 'image', ''));
                    $rSrc = $rImg !== ''
                        ? BASE_URL . '/assets/ProdPics/' . rawurlencode($rImg)
                        : BASE_URL . '/assets/img/placeholder-product.svg';
                    $rUrl = BASE_URL . '/index.php?action=product_show&id=' . $rId;
                    ?>
                    <article class="card card-hover ae-media-card ae-clickable-card" data-reveal="rise" style="--reveal-i:<?= (int) $relIdx ?>">
                        <div class="ae-card-media-wrap">
                            <img src="<?= htmlspecialchars($rSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($rLabel, ENT_QUOTES, 'UTF-8') ?>" class="card-img" loading="lazy">
                        </div>
                        <div class="card-body">
                            <div class="card-meta">
                                <span class="eco-badge eco-<?= htmlspecialchars(strtolower($rEco), ENT_QUOTES, 'UTF-8') ?>">Eco <?= htmlspecialchars($rEco, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="muted">Stock: <?= $rQty ?></span>
                            </div>
                            <h3><a class="ae-stretched-link" href="<?= htmlspecialchars($rUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($rLabel, ENT_QUOTES, 'UTF-8') ?></a></h3>
                            <p class="price"><?= number_format($rPrice, 2) ?> TND</p>
                            <div class="card-actions">
                                <a class="btn btn-sm btn-primary ae-card-cta" href="<?= htmlspecialchars($rUrl, ENT_QUOTES, 'UTF-8') ?>">Details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</section>
