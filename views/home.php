<?php

declare(strict_types=1);

$featuredProducts = $featuredProducts ?? [];
$cartCount = (int) ($cartCount ?? 0);
?>
<section class="container section">
    <div class="page-header flex flex-between">
        <div>
            <h1>Featured Products</h1>
            <p class="text-muted mb-0">Freshly highlighted picks from local producers — click any item to view details or place a command.</p>
        </div>
        <div class="flex">
            <?php if ($cartCount > 0): ?>
                <span class="badge badge-write">Cart: <?= $cartCount ?></span>
            <?php endif; ?>
            <a href="index.php?action=products" class="btn btn-primary">Explore Categories</a>
        </div>
    </div>

    <?php if ($featuredProducts === []): ?>
        <div class="card">
            <p class="mb-0 text-muted">No featured products available yet.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-4">
            <?php foreach ($featuredProducts as $product): ?>
                <?php
                $inStock = $product->getQuantity() > 0;
                $eco = strtolower($product->getEcoScore());
                $imgFile = $product->getImage();
                ?>
                <a href="index.php?action=product_show&id=<?= (int) $product->getId() ?>" class="product-box">
                    <div class="product-box-media">
                        <?php if ($imgFile !== null): ?>
                            <img
                                src="<?= BASE_URL ?>/assets/ProdPics/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($product->getLabel(), ENT_QUOTES, 'UTF-8') ?>"
                                loading="lazy"
                            >
                        <?php else: ?>
                            <span class="product-box-emoji" aria-hidden="true">🌿</span>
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
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>