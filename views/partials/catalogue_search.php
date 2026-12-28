<?php

declare(strict_types=1);

if (!function_exists('ae_icon')) {
    require_once __DIR__ . '/icons.php';
}

$catalogueMode = $catalogueMode ?? 'products';
$search = (string) ($search ?? '');
$categories = is_array($categories ?? null) ? $categories : [];
$categoryId = (int) ($categoryId ?? 0);

$catRead = static function ($cat, string $key, string $default = ''): string {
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

$hasActiveSearch = $search !== '' || ($catalogueMode === 'products' && $categoryId > 0);
?>
<section class="card ev-filter-bar ae-cat-search-bar mb-3" aria-label="<?= $catalogueMode === 'products' ? 'Search and filter products' : 'Search categories' ?>">
    <form method="get" action="<?= BASE_URL ?>/index.php" class="ev-filter-form" novalidate>
        <input type="hidden" name="action" value="<?= $catalogueMode === 'products' ? 'products' : 'categories' ?>">

        <div class="ev-filter-inputs">
            <div class="ev-search-field ae-search-wrap">
                <span class="ae-search-ic" aria-hidden="true"><?= ae_icon('search', 17) ?></span>
                <label class="visually-hidden" for="ae-catalogue-search">
                    <?= $catalogueMode === 'products' ? 'Search products' : 'Search categories' ?>
                </label>
                <input
                    type="search"
                    id="ae-catalogue-search"
                    name="search"
                    class="form-control ae-search-input"
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="<?= $catalogueMode === 'products' ? 'Search products by name, description or category...' : 'Search categories by name or description...' ?>"
                >
            </div>

            <?php if ($catalogueMode === 'products'): ?>
                <div class="ev-gov-field">
                    <label class="visually-hidden" for="ae-catalogue-category">Category</label>
                    <select id="ae-catalogue-category" name="category_id" class="form-control">
                        <option value="0">All categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $cid = (int) $catRead($cat, 'id', '0');
                            $cname = $catRead($cat, 'name', 'Category');
                            ?>
                            <option value="<?= $cid ?>" <?= $cid === $categoryId ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary"><?= $catalogueMode === 'products' ? 'Filter' : 'Search' ?></button>
            <?php if ($hasActiveSearch): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=<?= $catalogueMode === 'products' ? 'products' : 'categories' ?>">Reset</a>
            <?php endif; ?>
        </div>

        <?php if ($catalogueMode === 'products' && !empty($categories)): ?>
            <div class="ev-chips ae-cat-chips" data-chip-bar role="group" aria-label="Filter by category">
                <span class="ae-chip-pill" aria-hidden="true"></span>
                <a
                    class="ev-chip<?= $categoryId === 0 ? ' active' : '' ?>"
                    href="<?= BASE_URL ?>/index.php?action=products<?= $search !== '' ? '&amp;search=' . urlencode($search) : '' ?>"
                >All</a>
                <?php foreach ($categories as $cat): ?>
                    <?php
                    $cid = (int) $catRead($cat, 'id', '0');
                    $cname = $catRead($cat, 'name', 'Category');
                    $chipUrl = BASE_URL . '/index.php?action=products&category_id=' . $cid
                        . ($search !== '' ? '&search=' . urlencode($search) : '');
                    ?>
                    <a
                        class="ev-chip<?= $cid === $categoryId ? ' active' : '' ?>"
                        href="<?= htmlspecialchars($chipUrl, ENT_QUOTES, 'UTF-8') ?>"
                    ><?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </form>
</section>
