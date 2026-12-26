<?php

declare(strict_types=1);

$search = (string) ($search ?? '');
$selectedCategoryId = isset($categoryId) && $categoryId !== null ? (int) $categoryId : 0;
$selectedCategory = $selectedCategory ?? null;
$categories = $categories ?? [];
$products = $products ?? [];
$csrfToken = (string) ($csrfToken ?? '');
$canManageProducts = (bool) ($canManageProducts ?? false);
$currentUserId = (int) ($currentUserId ?? 0);
$currentUserRole = (string) ($currentUserRole ?? '');
$cartCount = (int) ($cartCount ?? 0);

$headingTitle = $selectedCategory instanceof CategoryModel
    ? $selectedCategory->getName()
    : 'Products';
?>
<section class="container section">
    <div class="page-header flex flex-between">
        <div>
            <h1><?= htmlspecialchars($headingTitle, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-muted mb-0">
                <?= $selectedCategory instanceof CategoryModel && $selectedCategory->getDescription() !== null
                    ? htmlspecialchars($selectedCategory->getDescription(), ENT_QUOTES, 'UTF-8')
                    : 'Browse items and click any box for full details and ordering.' ?>
            </p>
        </div>
        <div class="flex">
            <?php if ($cartCount > 0): ?>
                <span class="badge badge-write">Cart: <?= $cartCount ?></span>
            <?php endif; ?>
            <a href="index.php?action=products" class="btn btn-outline btn-sm">All Categories</a>
            <?php if ($canManageProducts): ?>
                <a class="btn btn-primary btn-sm" href="index.php?action=product_create">+ Add Product</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-3">
        <form method="get" action="index.php" class="inline-form">
            <input type="hidden" name="action" value="products">
            <?php if ($selectedCategoryId > 0): ?>
                <input type="hidden" name="category_id" value="<?= $selectedCategoryId ?>">
            <?php endif; ?>
            <input
                type="text"
                name="search"
                class="form-control"
                style="max-width: 340px;"
                placeholder="Search products..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            >
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($search !== ''): ?>
                <a
                    href="index.php?action=products<?= $selectedCategoryId > 0 ? '&category_id=' . $selectedCategoryId : '' ?>"
                    class="btn btn-outline btn-sm"
                >Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($products === []): ?>
        <div class="card">
            <p class="mb-0 text-muted">No products found in this view.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-4">
            <?php foreach ($products as $product): ?>
                <?php
                $pid = (int) $product->getId();
                $inStock = $product->getQuantity() > 0;
                $eco = strtolower($product->getEcoScore());
                $imgFile = $product->getImage();
                $detailUrl = 'index.php?action=product_show&id=' . $pid;
                $canEditOrDelete = $currentUserId > 0 && ($currentUserRole === 'admin' || $product->getSellerId() === $currentUserId);
                ?>
                <div class="product-box-wrap">
                    <a href="<?= $detailUrl ?>" class="product-box">
                        <div class="product-box-media">
                            <?php if ($imgFile !== null): ?>
                                <img
                                    src="<?= BASE_URL ?>/assets/ProdPics/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                                    alt="<?= htmlspecialchars($product->getLabel(), ENT_QUOTES, 'UTF-8') ?>"
                                    loading="lazy"
                                >
                            <?php else: ?>
                                <span class="product-box-emoji" aria-hidden="true">🛒</span>
                            <?php endif; ?>
                            <span class="eco-badge eco-<?= htmlspecialchars($eco, ENT_QUOTES, 'UTF-8') ?> product-eco-corner">
                                Éco <?= htmlspecialchars($product->getEcoScore(), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="product-box-body">
                            <span class="product-box-cat"><?= htmlspecialchars((string) ($product->getCategoryName() ?? 'Category'), ENT_QUOTES, 'UTF-8') ?></span>
                            <h2 class="product-box-title"><?= htmlspecialchars($product->getLabel(), ENT_QUOTES, 'UTF-8') ?></h2>
                            <div class="product-box-meta">
                                <span class="price-tag"><?= htmlspecialchars(number_format($product->getPrice(), 2), ENT_QUOTES, 'UTF-8') ?> TND</span>
                                <span class="stock-pill <?= $inStock ? 'in-stock' : 'out-stock' ?>">
                                    <?= $inStock ? 'In Stock' : 'Out of Stock' ?>
                                </span>
                            </div>
                        </div>
                    </a>

                    <?php if ($canEditOrDelete): ?>
                        <div class="product-box-actions">
                            <a href="index.php?action=product_edit&id=<?= $pid ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form method="post" action="index.php?action=product_delete" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id" value="<?= $pid ?>">
                                <button
                                    type="submit"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this product?');"
                                >Delete</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>