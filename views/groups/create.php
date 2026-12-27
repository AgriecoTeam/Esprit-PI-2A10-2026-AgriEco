<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$errors = $errors ?? [];
$old = $old ?? ['name' => '', 'description' => '', 'category' => 'Olive Farming', 'privacy' => 'public'];
$categories = GroupController::CATEGORIES;
?>
<section class="container section" style="max-width:680px;">
    <p class="mb-2"><a href="<?= BASE_URL ?>/index.php?action=groups">&larr; Back to Groups</a></p>
    <div class="card">
        <h1>Create Agricultural Group</h1>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $msg): ?>
                        <li><?= $esc($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?action=group_create" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="group-name">Group Name</label>
                <input type="text" id="group-name" name="name" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" data-required="1" data-minlen="3" data-maxlen="120" data-label="Group Name" value="<?= $esc($old['name']) ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['name'] ?? '') ?></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="group-category">Category</label>
                    <select id="group-category" name="category" class="form-control">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $esc($cat) ?>"<?= ($old['category'] ?? '') === $cat ? ' selected' : '' ?>><?= $esc($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="group-privacy">Privacy</label>
                    <select id="group-privacy" name="privacy" class="form-control">
                        <option value="public"<?= ($old['privacy'] ?? '') === 'public' ? ' selected' : '' ?>>Public (Anyone can join)</option>
                        <option value="private"<?= ($old['privacy'] ?? '') === 'private' ? ' selected' : '' ?>>Private (Invite-only)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="group-description">Description</label>
                <textarea id="group-description" name="description" class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>" rows="4" data-required="1" data-minlen="10" data-maxlen="2000" data-label="Description"><?= $esc($old['description']) ?></textarea>
                <div class="field-error" aria-live="polite"><?= $esc($errors['description'] ?? '') ?></div>
            </div>

            <div class="form-group">
                <label for="group-cover">Cover Image (optional, JPG/PNG/WEBP, max 4MB)</label>
                <input type="file" id="group-cover" name="cover_image" class="form-control<?= isset($errors['cover_image']) ? ' is-invalid' : '' ?>" accept="image/jpeg,image/png,image/webp" data-max-bytes="4194304">
                <div class="field-error" aria-live="polite"><?= $esc($errors['cover_image'] ?? '') ?></div>
            </div>

            <button type="submit" class="btn btn-primary">Create Group</button>
        </form>
    </div>
</section>
