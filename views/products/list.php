<?php

declare(strict_types=1);

if (!function_exists('ae_icon')) {
    require_once dirname(__DIR__) . '/partials/icons.php';
}

$products = is_array($products ?? null) ? $products : [];
$categories = is_array($categories ?? null) ? $categories : [];
$search = (string) ($search ?? '');
$categoryId = (int) ($categoryId ?? 0);
$csrfToken = (string) ($csrfToken ?? '');

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$currentRole = (string) ($_SESSION['role'] ?? 'client');
$canCreate = isset($authController) && $authController->isAuthenticated() && in_array($currentRole, ['agriculteur', 'admin'], true);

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
?>
<section class="container section">
    <div class="section-header">
        <div>
            <h1>Produits</h1>
            <p class="muted">Direct farm listings with eco-score indicators and stock availability.</p>
        </div>
        <div class="actions">
            <nav class="ae-segmented ae-cat-switch" data-segmented aria-label="Catalogue view">
                <span class="ae-seg-pill" aria-hidden="true"></span>
                <a class="ae-seg-btn active" href="<?= BASE_URL ?>/index.php?action=products" aria-current="page">All products</a>
                <a class="ae-seg-btn" href="<?= BASE_URL ?>/index.php?action=categories">Categories</a>
            </nav>
            <?php if ($canCreate): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=product_create">Add Product</a>
            <?php endif; ?>
        </div>
    </div>

    <?php
    $catalogueMode = 'products';
    require dirname(__DIR__) . '/partials/catalogue_search.php';
    ?>

    <?php if (empty($products)): ?>
        <div class="card text-center ae-empty-state" data-reveal="fade">
            <div class="ae-empty-icon" aria-hidden="true"><?= ae_icon('shopping-bag', 30) ?></div>
            <h3>No products match your current filters</h3>
            <p class="text-muted">Try adjusting your search keywords or switching category.</p>
            <div class="ae-empty-actions">
                <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/index.php?action=products">Clear filters</a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-3 ae-stagger ae-filter-results">
            <?php foreach ($products as $idx => $product): ?>
                <?php
                $pid = (int) $readField($product, 'id', '0');
                $sellerId = (int) $readField($product, 'seller_id', '0');
                $label = $readField($product, 'label', 'Product');
                $price = (float) $readField($product, 'price', '0');
                $qty = (int) $readField($product, 'quantity', '0');
                $eco = strtoupper($readField($product, 'eco_score', 'B'));
                $imgFile = basename($readField($product, 'image', ''));
                $imgSrc = $imgFile !== ''
                    ? BASE_URL . '/assets/ProdPics/' . rawurlencode($imgFile)
                    : BASE_URL . '/assets/img/placeholder-product.svg';
                $detailUrl = BASE_URL . '/index.php?action=product_show&id=' . $pid;
                $canManage = $currentUserId > 0 && ($currentRole === 'admin' || ($currentRole === 'agriculteur' && $sellerId === $currentUserId));
                ?>
                <article class="card card-hover ae-media-card ae-clickable-card" data-reveal="rise" style="--reveal-i:<?= (int) ($idx % 6) ?>">
                    <div class="ae-card-media-wrap">
                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>" class="card-img" loading="lazy">
                    </div>
                    <div class="card-body">
                        <div class="card-meta">
                            <span class="eco-badge eco-<?= htmlspecialchars(strtolower($eco), ENT_QUOTES, 'UTF-8') ?>">Eco <?= htmlspecialchars($eco, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="muted">Stock: <?= $qty ?></span>
                        </div>
                        <h3><a class="ae-stretched-link" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a></h3>
                        <p class="price"><?= number_format($price, 2) ?> TND</p>
                        <div class="card-actions">
                            <a class="btn btn-sm btn-primary ae-card-cta" href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>">Details</a>
                            <?php if ($canManage): ?>
                                <a class="btn btn-sm btn-outline ae-card-elevated" href="<?= BASE_URL ?>/index.php?action=product_edit&amp;id=<?= $pid ?>">Edit</a>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=product_delete&amp;id=<?= $pid ?>" class="inline-form ae-card-elevated">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
