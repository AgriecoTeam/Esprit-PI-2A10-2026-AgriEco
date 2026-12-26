<?php

declare(strict_types=1);

$categories = $categories ?? [];
$errors = $errors ?? [];
$csrfToken = (string) ($csrfToken ?? '');
$canManageCategories = (bool) ($canManageCategories ?? false);
$old = $old ?? ['name' => '', 'description' => '', 'image' => ''];
?>
<section class="container section">
    <div class="page-header flex flex-between">
        <div>
            <h1>Categories</h1>
            <p class="text-muted mb-0">
                <?= $canManageCategories
                    ? 'Manage product categories, preview images, and linked product counts.'
                    : 'Browse product categories and linked product counts.' ?>
            </p>
        </div>
        <a href="index.php?action=products" class="btn btn-outline">View Categories Hub</a>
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

    <div class="<?= $canManageCategories ? 'grid grid-2' : '' ?>">
        <?php if ($canManageCategories): ?>
            <div class="card card-accent">
                <h2 class="card-title mb-2">New Category</h2>
                <form method="post" action="index.php?action=category_create">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="form-group">
                        <label for="cat_name">Name</label>
                        <input
                            id="cat_name"
                            type="text"
                            name="name"
                            maxlength="100"
                            class="form-control"
                            required
                            value="<?= htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="cat_image">Picture Filename (in <code>assets/CatPics/</code>)</label>
                        <input
                            id="cat_image"
                            type="text"
                            name="image"
                            maxlength="255"
                            class="form-control"
                            placeholder="e.g. cat-fruits-legumes.jpg"
                            value="<?= htmlspecialchars((string) ($old['image'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label for="cat_description">Description</label>
                        <textarea
                            id="cat_description"
                            name="description"
                            rows="3"
                            class="form-control"
                        ><?= htmlspecialchars((string) ($old['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary">Add Category</button>
                </form>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2 class="card-title mb-2">Existing Categories</h2>
            <?php if ($categories === []): ?>
                <p class="text-muted mb-0">No categories found.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Products</th>
                                <?php if ($canManageCategories): ?>
                                    <th>Action</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ($cat->getDescription() !== null): ?>
                                            <div class="text-muted" style="font-size: 0.85rem;">
                                                <?= htmlspecialchars($cat->getDescription(), ENT_QUOTES, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $cat->getProductCount() ?></td>
                                    <?php if ($canManageCategories): ?>
                                        <td>
                                            <?php if ((int) $cat->getProductCount() === 0): ?>
                                                <form method="post" action="index.php?action=category_delete" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $cat->getId() ?>">
                                                    <button
                                                        type="submit"
                                                        class="btn btn-danger btn-sm"
                                                        onclick="return confirm('Delete this category?');"
                                                    >Delete</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 0.82rem;">In use</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>