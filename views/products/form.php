<?php

declare(strict_types=1);

$isEdit = (bool) ($isEdit ?? false);
$product = $product ?? null;
$categories = is_array($categories ?? null) ? $categories : [];
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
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

$productId = (int) $readField($product, 'id', '0');
$label = $old['label'] ?? $readField($product, 'label', '');
$categoryId = (int) ($old['category_id'] ?? $readField($product, 'category_id', '0'));
$price = $old['price'] ?? $readField($product, 'price', '');
$quantity = $old['quantity'] ?? $readField($product, 'quantity', '1');
$existingImage = basename((string) ($old['existing_image'] ?? $readField($product, 'image', '')));
$description = $old['description'] ?? $readField($product, 'description', '');

$previewSrc = $existingImage !== ''
    ? BASE_URL . '/assets/ProdPics/' . rawurlencode($existingImage)
    : '';

$formAction = $isEdit
    ? BASE_URL . '/index.php?action=product_edit&id=' . $productId
    : BASE_URL . '/index.php?action=product_create';
?>
<section class="container section agri-form-page">
    <div class="section-header">
        <div>
            <p class="eyebrow">Producer Listing</p>
            <h1><?= $isEdit ? 'Edit Product' : 'Add Product' ?></h1>
            <p class="muted">Customer eco-ratings are collected on the product page after publishing.</p>
        </div>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/index.php?action=products">Back to Products</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars((string) $err, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" class="agri-form-card" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $productId ?>">
            <input type="hidden" name="existing_image" value="<?= htmlspecialchars($existingImage, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>

        <div class="agri-form-grid">
            <div class="agri-field agri-field-full">
                <label for="prod_label">Product Label</label>
                <input id="prod_label" type="text" name="label" value="<?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Huile d'Olive Extra Vierge" data-required="1" data-minlen="2" data-maxlen="150" data-label="Product Label">
                <div class="field-error" aria-live="polite"></div>
            </div>

            <div class="agri-field">
                <label for="prod_category">Category</label>
                <select id="prod_category" name="category_id" data-required="1" data-label="Category">
                    <option value="">Select a category</option>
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
                <div class="field-error" aria-live="polite"></div>
            </div>

            <div class="agri-field">
                <label for="prod_price">Price (TND)</label>
                <input id="prod_price" type="text" inputmode="decimal" name="price" value="<?= htmlspecialchars((string) $price, ENT_QUOTES, 'UTF-8') ?>" placeholder="0.00" data-required="1" data-type="number" data-min="0.01" data-label="Price">
                <div class="field-error" aria-live="polite"></div>
            </div>

            <div class="agri-field">
                <label for="prod_qty">Available Stock</label>
                <input id="prod_qty" type="text" inputmode="numeric" name="quantity" value="<?= htmlspecialchars((string) $quantity, ENT_QUOTES, 'UTF-8') ?>" data-required="1" data-type="number" data-min="0" data-step="1" data-label="Available Stock">
                <div class="field-error" aria-live="polite"></div>
            </div>

            <div class="agri-field agri-field-full">
                <label for="prod_image_file">Product Image <span class="hint">(JPG, PNG, WEBP — max 5 MB)</span></label>
                <div class="agri-upload-box">
                    <input id="prod_image_file" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-bytes="5242880">
                    <div class="agri-upload-preview <?= $previewSrc !== '' ? 'has-image' : '' ?>" id="prod_preview_wrap">
                        <img
                            id="prod_preview_img"
                            src="<?= htmlspecialchars($previewSrc, ENT_QUOTES, 'UTF-8') ?>"
                            alt="Product image preview"
                            <?= $previewSrc === '' ? 'hidden' : '' ?>
                        >
                        <span id="prod_preview_text" class="muted">
                            <?= $existingImage !== '' ? htmlspecialchars($existingImage, ENT_QUOTES, 'UTF-8') : 'No image selected' ?>
                        </span>
                    </div>
                </div>
                <div class="field-error" aria-live="polite"></div>
            </div>

            <div class="agri-field agri-field-full">
                <label for="prod_description">Description</label>
                <textarea id="prod_description" name="description" rows="4" data-maxlen="2000" data-label="Description" placeholder="Origin, harvest notes, packaging..."><?= htmlspecialchars((string) $description, ENT_QUOTES, 'UTF-8') ?></textarea>
                <div class="field-error" aria-live="polite"></div>
            </div>
        </div>

        <div class="agri-form-actions">
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/index.php?action=products">Cancel</a>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Publish Product' ?></button>
        </div>
    </form>
</section>

<script>
(function () {
    const input = document.getElementById('prod_image_file');
    const img = document.getElementById('prod_preview_img');
    const text = document.getElementById('prod_preview_text');
    const wrap = document.getElementById('prod_preview_wrap');
    if (!input || !img || !text || !wrap) return;

    input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        if (!file) return;
        text.textContent = file.name;
        img.src = URL.createObjectURL(file);
        img.hidden = false;
        wrap.classList.add('has-image');
    });
})();
</script>