<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$categories = $categories ?? [];
$editCategory = $editCategory ?? null;
$canWrite = (bool) ($canWrite ?? false);
$isEdit = $editCategory !== null;
$errors = $errors ?? [];
$oldCategory = $oldCategory ?? [
    'name' => $isEdit ? $editCategory->getName() : '',
    'icon' => $isEdit ? $editCategory->getIcon() : '🌱',
    'description' => $isEdit ? ($editCategory->getDescription() ?? '') : '',
    'is_active' => !$isEdit || $editCategory->isActive() ? '1' : '0',
];
$invalid = static fn(string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$ariaInvalid = static fn(string $field): string => isset($errors[$field]) ? 'aria-invalid="true"' : '';
?>
<div class="page-header">
    <div>
        <h1>Event Categories</h1>
        <p class="text-muted">Manage agricultural event categories shown on the public feed.</p>
    </div>
    <div class="flex">
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=queue">Moderation Queue</a>
        <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=all">All Events</a>
    </div>
</div>

<?php if ($canWrite): ?>
    <article class="card mb-3" style="max-width:760px;">
        <div class="card-header">
            <h2 class="card-title"><?= $isEdit ? 'Edit Category' : 'Add New Category' ?></h2>
            <?php if ($isEdit): ?>
                <a class="btn btn-outline btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=categories">Cancel Edit</a>
            <?php endif; ?>
        </div>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $message): ?>
                        <li><?= $esc($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form
            method="post"
            action="<?= BASE_URL ?>/index.php?action=<?= $isEdit ? 'admin_events_cat_update&amp;id=' . $esc($editCategory->getId()) : 'admin_events_cat_store' ?>"
            novalidate
        >
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
            <div class="form-row">
                <div class="form-group">
                    <label for="cat-name">Category Name</label>
                    <input
                        type="text"
                        id="cat-name"
                        name="name"
                        class="form-control<?= $invalid('name') ?>"
                        value="<?= $esc($oldCategory['name'] ?? '') ?>"
                        data-required="1"
                        data-minlen="2"
                        data-maxlen="100"
                        data-label="Category Name"
                        <?= $ariaInvalid('name') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['name'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="cat-icon">Icon (Emoji)</label>
                    <input
                        type="text"
                        id="cat-icon"
                        name="icon"
                        class="form-control<?= $invalid('icon') ?>"
                        value="<?= $esc($oldCategory['icon'] ?? '🌱') ?>"
                        data-required="1"
                        data-maxlen="16"
                        data-label="Icon"
                        <?= $ariaInvalid('icon') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['icon'] ?? '') ?></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="cat-desc">Description</label>
                    <input
                        type="text"
                        id="cat-desc"
                        name="description"
                        class="form-control<?= $invalid('description') ?>"
                        value="<?= $esc($oldCategory['description'] ?? '') ?>"
                        data-maxlen="500"
                        data-label="Description"
                        <?= $ariaInvalid('description') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['description'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="cat-active">Status</label>
                    <select id="cat-active" name="is_active" class="form-control<?= $invalid('is_active') ?>" <?= $ariaInvalid('is_active') ?>>
                        <option value="1"<?= (string) ($oldCategory['is_active'] ?? '1') === '1' ? ' selected' : '' ?>>Active</option>
                        <option value="0"<?= (string) ($oldCategory['is_active'] ?? '1') === '0' ? ' selected' : '' ?>>Inactive</option>
                    </select>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['is_active'] ?? '') ?></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Category' : 'Add Category' ?></button>
        </form>
    </article>
<?php endif; ?>

<section aria-label="Categories list">
    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Icon</th>
                    <th scope="col">Name</th>
                    <th scope="col">Slug</th>
                    <th scope="col">Events</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted">No categories defined.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catId = (int) $cat->getId(); ?>
                        <tr>
                            <td><?= $esc($catId) ?></td>
                            <td style="font-size:1.3rem;"><?= $esc($cat->getIcon()) ?></td>
                            <td>
                                <strong><?= $esc($cat->getName()) ?></strong>
                                <?php if ($cat->getDescription()): ?>
                                    <div class="text-muted" style="font-size:0.84rem;"><?= $esc($cat->getDescription()) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code><?= $esc($cat->getSlug()) ?></code></td>
                            <td><?= $esc($cat->getEventCount()) ?></td>
                            <td>
                                <?php if ($cat->isActive()): ?>
                                    <span class="badge badge-write">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-readonly">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($canWrite): ?>
                                    <div class="ae-actions-row">
                                        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/index.php?action=admin_events&amp;tab=categories&amp;edit_cat=<?= $esc($catId) ?>">Edit</a>
                                        <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_cat_toggle" class="ae-inline-form-single" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                            <input type="hidden" name="category_id" value="<?= $esc($catId) ?>">
                                            <button type="submit" class="btn btn-outline btn-sm"><?= $cat->isActive() ? 'Disable' : 'Enable' ?></button>
                                        </form>
                                        <?php if ($cat->getEventCount() === 0): ?>
                                            <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_events_cat_delete" class="ae-inline-form-single" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                                <input type="hidden" name="category_id" value="<?= $esc($catId) ?>">
                                                <button
                                                    type="submit"
                                                    class="btn btn-text-danger btn-sm"
                                                    data-delete-trigger
                                                    data-entity="category"
                                                    data-action="<?= BASE_URL ?>/index.php?action=admin_events_cat_delete"
                                                    data-id-field="category_id"
                                                    data-id="<?= $esc($catId) ?>"
                                                    data-name="<?= $esc($cat->getName()) ?>"
                                                    data-status="<?= $cat->isActive() ? 'Active' : 'Inactive' ?>"
                                                    data-status-class="<?= $cat->isActive() ? 'badge-write' : 'badge-readonly' ?>"
                                                    data-csrf="<?= $esc($csrfToken ?? '') ?>"
                                                >Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Read-only</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
