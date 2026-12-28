<?php

declare(strict_types=1);

$categories = is_array($categories ?? null) ? $categories : [];
$search = (string) ($search ?? '');
$csrfToken = (string) ($csrfToken ?? '');
$isAdmin = isset($authController) && $authController instanceof AuthController && $authController->hasRole('admin');

$catVal = static function ($cat, string $key, string $default = ''): string {
    if (is_array($cat)) {
        return (string) ($cat[$key] ?? $default);
    }
    if (is_object($cat)) {
        $method = 'get' . str_replace('_', '', ucwords($key, '_'));
        if (method_exists($cat, $method)) {
            $val = $cat->{$method}();
            return $val !== null ? (string) $val : $default;
        }
    }
    return $default;
};
?>
<section class="container section">
    <div class="section-header">
        <div>
            <h1>Catalogue &amp; Catégories</h1>
            <p class="muted">Explore fresh harvests and product categories directly from local producers.</p>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php?action=products">All Products</a>
            <?php if (isset($authController) && $authController->isAuthenticated() && in_array((string) ($_SESSION['role'] ?? ''), ['agriculteur', 'admin'], true)): ?>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/index.php?action=product_create">Add Product</a>
            <?php endif; ?>
        </div>
    </div>

    <form class="filter-bar" method="get" action="<?= BASE_URL ?>/index.php" novalidate>
        <input type="hidden" name="action" value="categories">
        <input type="search" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search categories...">
        <button type="submit" class="btn btn-secondary">Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/index.php?action=categories">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($isAdmin): ?>
        <div class="card section-gap">
            <h2>New Category</h2>
            <form method="post" action="<?= BASE_URL ?>/index.php?action=category_create" class="form-grid" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                    <label for="cat_name">Name</label>
                    <input id="cat_name" type="text" name="name" data-required="1" data-minlen="2" data-maxlen="100" data-label="Category Name">
                    <div class="field-error" aria-live="polite"></div>
                </div>
                <div class="form-group">
                    <label for="cat_image">Image filename (under assets/CatPics/)</label>
                    <input id="cat_image" type="text" name="image" data-maxlen="255" data-label="Image filename" placeholder="vegetables.jpg">
                    <div class="field-error" aria-live="polite"></div>
                </div>
                <div class="form-group form-group-full">
                    <label for="cat_description">Description</label>
                    <textarea id="cat_description" name="description" rows="2" data-maxlen="500" data-label="Description"></textarea>
                    <div class="field-error" aria-live="polite"></div>
                </div>
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Create Category</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if (empty($categories)): ?>
        <div class="card">
            <p>No categories found.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($categories as $cat): ?>
                <?php
                $catId = (int) $catVal($cat, 'id', '0');
                $catName = $catVal($cat, 'name', 'Category');
                $catDesc = $catVal($cat, 'description', '');
                $catImg = basename($catVal($cat, 'image', ''));
                $imgSrc = $catImg !== ''
                    ? BASE_URL . '/assets/CatPics/' . rawurlencode($catImg)
                    : BASE_URL . '/assets/img/placeholder-category.svg';
                ?>
                <article class="card">
                    <a href="<?= BASE_URL ?>/index.php?action=products&amp;category_id=<?= $catId ?>">
                        <img src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?>" class="card-img">
                    </a>
                    <div class="card-body">
                        <h3><a href="<?= BASE_URL ?>/index.php?action=products&amp;category_id=<?= $catId ?>"><?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?></a></h3>
                        <?php if ($catDesc !== ''): ?>
                            <p class="muted"><?= htmlspecialchars($catDesc, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="card-actions">
                            <a class="btn btn-sm btn-secondary" href="<?= BASE_URL ?>/index.php?action=products&amp;category_id=<?= $catId ?>">Browse</a>
                            <?php if ($isAdmin && $catId > 0): ?>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=category_delete" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= $catId ?>">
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