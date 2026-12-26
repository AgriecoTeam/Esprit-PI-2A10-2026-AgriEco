<?php

declare(strict_types=1);

$isEdit = isset($product) && $product instanceof ProductModel && $product->getId() !== null;
$productId = $isEdit ? (int) $product->getId() : 0;
$categories = $categories ?? [];
$errors = $errors ?? [];
$csrfToken = (string) ($csrfToken ?? '');
$currentImage = $isEdit ? (string) ($product->getImage() ?? '') : '';

$old = $old ?? [
    'category_id' => $isEdit ? (string) $product->getCategoryId() : '',
    'label' => $isEdit ? $product->getLabel() : '',
    'description' => $isEdit ? (string) ($product->getDescription() ?? '') : '',
    'image' => $currentImage,
    'quantity' => $isEdit ? (string) $product->getQuantity() : '0',
    'price' => $isEdit ? (string) $product->getPrice() : '0.00',
];
?>
<section class="container section">
    <div class="page-header flex flex-between">
        <div>
            <h1><?= $isEdit ? 'Edit Product' : 'Add Product' ?></h1>
            <p class="text-muted mb-0">
                <?= $isEdit ? 'Update product details, image, and category.' : 'Publish a new product linked to a category.' ?>
            </p>
        </div>
        <a href="index.php?action=products" class="btn btn-outline">Back to Products</a>
    </div>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card" style="max-width: 680px;">
        <form
            method="post"
            enctype="multipart/form-data"
            action="index.php?action=<?= $isEdit ? 'product_edit&id=' . $productId : 'product_create' ?>"
        >
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $productId ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-control" required>
                    <option value="">-- Choose a category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catId = (int) $cat->getId(); ?>
                        <option
                            value="<?= $catId ?>"
                            <?= (string) ($old['category_id'] ?? '') === (string) $catId ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="label">Product Label</label>
                <input
                    id="label"
                    type="text"
                    name="label"
                    maxlength="150"
                    class="form-control"
                    required
                    value="<?= htmlspecialchars((string) ($old['label'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                >
            </div>

            <div class="form-group">
                <label for="image_file">Product Image (Drop or Choose File)</label>
                <div
                    id="dropZone"
                    style="border: 2px dashed #6f8f5c; border-radius: 8px; padding: 1rem; text-align: center; background: #fafbf8; cursor: pointer;"
                >
                    <input
                        id="image_file"
                        type="file"
                        name="image_file"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        class="form-control"
                        <?= $isEdit ? '' : 'required' ?>
                    >
                    <p id="dropZoneLabel" class="text-muted mt-2 mb-0" style="font-size: 0.9rem;">
                        <?= $currentImage !== ''
                            ? 'Current image: ' . htmlspecialchars($currentImage, ENT_QUOTES, 'UTF-8') . ' (drop or pick a new image to replace)'
                            : 'Drag & drop an image here, or choose a file (JPG, PNG, WEBP, GIF — max 3 MB).' ?>
                    </p>
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    class="form-control"
                ><?= htmlspecialchars((string) ($old['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input
                        id="quantity"
                        type="number"
                        name="quantity"
                        min="0"
                        step="1"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars((string) ($old['quantity'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="price">Price (TND)</label>
                    <input
                        id="price"
                        type="number"
                        name="price"
                        min="0"
                        step="0.01"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars((string) ($old['price'] ?? '0.00'), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>
            </div>

            <div class="flex">
                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Save Changes' : 'Create Product' ?>
                </button>
                <a href="index.php?action=products" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</section>

<script>
(() => {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('image_file');
    const label = document.getElementById('dropZoneLabel');
    if (!dropZone || !fileInput || !label) return;

    const updateLabel = () => {
        if (fileInput.files && fileInput.files.length > 0) {
            label.textContent = 'Selected file: ' + fileInput.files[0].name;
        }
    };

    fileInput.addEventListener('change', updateLabel);

    ['dragenter', 'dragover'].forEach((ev) => {
        dropZone.addEventListener(ev, (e) => {
            e.preventDefault();
            dropZone.style.borderColor = '#2e5e2a';
            dropZone.style.background = '#eef4ea';
        });
    });

    ['dragleave', 'drop'].forEach((ev) => {
        dropZone.addEventListener(ev, (e) => {
            e.preventDefault();
            dropZone.style.borderColor = '#6f8f5c';
            dropZone.style.background = '#fafbf8';
        });
    });

    dropZone.addEventListener('drop', (e) => {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (!files || files.length === 0) return;
        fileInput.files = files;
        updateLabel();
    });
})();
</script>