<?php

declare(strict_types=1);

$categories = $categories ?? [];
$search = (string) ($search ?? '');
$canManageProducts = (bool) ($canManageProducts ?? false);
$cartCount = (int) ($cartCount ?? 0);
?>
<section class="container section">
    <div class="page-header flex flex-between">
        <div>
            <h1>Categories</h1>
            <p class="text-muted mb-0">Hover a category to preview its photo and item count, or click to open its products.</p>
        </div>
        <div class="flex">
            <?php if ($cartCount > 0): ?>
                <span class="badge badge-write">Cart: <?= $cartCount ?></span>
            <?php endif; ?>
            <?php if ($canManageProducts): ?>
                <a class="btn btn-primary" href="index.php?action=product_create">+ Add Product</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-3">
        <form method="get" action="index.php" class="inline-form">
            <input type="hidden" name="action" value="products">
            <input
                type="text"
                name="search"
                class="form-control"
                style="max-width: 380px;"
                placeholder="Search categories or products..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
            >
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
            <?php if ($search !== ''): ?>
                <a href="index.php?action=products" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($categories === []): ?>
        <div class="card">
            <p class="mb-0 text-muted">No categories match your search.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-3 category-hub-grid">
            <?php foreach ($categories as $cat): ?>
                <?php
                $catId = (int) $cat->getId();
                $imgFile = $cat->getImage();
                ?>
                <a href="index.php?action=products&category_id=<?= $catId ?>" class="cat-hub-card">
                    <?php if ($imgFile !== null): ?>
                        <img
                            class="cat-hub-img"
                            src="<?= BASE_URL ?>/assets/CatPics/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                        >
                    <?php endif; ?>
                    <span class="cat-hub-tint" aria-hidden="true"></span>
                    <div class="cat-hub-content">
                        <h2 class="cat-hub-title"><?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?></h2>
                        <div class="cat-hub-hover-detail">
                            <span class="cat-hub-count"><?= (int) $cat->getProductCount() ?> product(s)</span>
                            <?php if ($cat->getDescription() !== null): ?>
                                <p class="cat-hub-desc"><?= htmlspecialchars($cat->getDescription(), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>