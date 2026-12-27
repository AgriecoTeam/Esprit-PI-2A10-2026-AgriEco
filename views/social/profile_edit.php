<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$errors = $errors ?? [];
$old = $old ?? ['full_name' => '', 'location' => '', 'bio' => ''];
?>
<section class="container section" style="max-width:640px;">
    <p class="mb-2"><a href="<?= BASE_URL ?>/index.php?action=profile&amp;id=<?= (int) ($_SESSION['user_id'] ?? 0) ?>">&larr; Back to Profile</a></p>
    <div class="card">
        <h1>Edit My Profile</h1>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $msg): ?>
                        <li><?= $esc($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= BASE_URL ?>/index.php?action=profile_edit" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="full_name">Display Name / Farm Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" data-maxlen="120" data-label="Display Name" value="<?= $esc($old['full_name'] ?? '') ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['full_name'] ?? '') ?></div>
            </div>

            <div class="form-group">
                <label for="location">Location / Region</label>
                <input type="text" id="location" name="location" class="form-control<?= isset($errors['location']) ? ' is-invalid' : '' ?>" data-maxlen="120" data-label="Location" placeholder="e.g. Béja, Tunisia" value="<?= $esc($old['location'] ?? '') ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['location'] ?? '') ?></div>
            </div>

            <div class="form-group">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" class="form-control<?= isset($errors['bio']) ? ' is-invalid' : '' ?>" rows="4" data-maxlen="500" data-label="Bio" placeholder="Tell the community about your farm or produce..."><?= $esc($old['bio'] ?? '') ?></textarea>
                <div class="field-error" aria-live="polite"><?= $esc($errors['bio'] ?? '') ?></div>
            </div>

            <div class="form-group">
                <label for="avatar">Profile Picture (JPG, PNG, WEBP, max 2MB)</label>
                <input type="file" id="avatar" name="avatar" class="form-control<?= isset($errors['avatar']) ? ' is-invalid' : '' ?>" accept="image/jpeg,image/png,image/webp" data-max-bytes="2097152">
                <div class="field-error" aria-live="polite"><?= $esc($errors['avatar'] ?? '') ?></div>
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
</section>
