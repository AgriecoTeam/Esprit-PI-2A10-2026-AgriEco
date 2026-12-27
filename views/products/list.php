<?php

declare(strict_types=1);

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
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/index.php?action=categories">Categories</a>
            <?php if ($canCreate): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=product_create">Add Product</a>
            <?php endif; ?>
        </div>
    </div>

    <form class="filter-bar" method="get" action="<?= BASE_URL ?>/index.php">
        <input type="hidden" name="action" value="products">
        <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search products...">
        <select name="category_id">
            <option value="0">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <?php
                $cid = (int) $readField($cat, 'id', '0');
                $cname = $readField($cat, 'name', 'Category');
                ?>
                <option value="<?= $cid ?>" <?= $cid === $categoryId ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
    </form>

    <?php if (empty($products)): ?>
        <div class="card">
            <p>No products match your current filters.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($products as $product): ?>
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
                $canManage = $currentUserId > 0 && ($currentRole === 'admin' || ($currentRole === 'agriculteur' && $sellerId === $currentUserId));
                ?>
                <article class="card">
                    <a href="<?= BASE_URL ?>/index.php?action=product_show&amp;id=<?= $pid ?>">
                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>" class="card-img">
                    </a>
                    <div class="card-body">
                        <div class="card-meta">
                            <span class="eco-badge eco-<?= htmlspecialchars(strtolower($eco), ENT_QUOTES, 'UTF-8') ?>">Eco <?= htmlspecialchars($eco, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="muted">Stock: <?= $qty ?></span>
                        </div>
                        <h3><a href="<?= BASE_URL ?>/index.php?action=product_show&amp;id=<?= $pid ?>"><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a></h3>
                        <p class="price"><?= number_format($price, 2) ?> TND</p>
                        <div class="card-actions">
                            <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/index.php?action=product_show&amp;id=<?= $pid ?>">Details</a>
                            <?php if ($canManage): ?>
                                <a class="btn btn-sm btn-ghost" href="<?= BASE_URL ?>/index.php?action=product_edit&amp;id=<?= $pid ?>">Edit</a>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=product_delete&amp;id=<?= $pid ?>" class="inline-form">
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