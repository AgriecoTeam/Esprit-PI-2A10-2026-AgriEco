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

        <form method="post" action="<?= BASE_URL ?>/index.php?action=profile_edit" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="full_name">Display Name / Farm Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" maxlength="120" value="<?= $esc($old['full_name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="location">Location / Region</label>
                <input type="text" id="location" name="location" class="form-control" maxlength="120" placeholder="e.g. Béja, Tunisia" value="<?= $esc($old['location'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" class="form-control" rows="4" maxlength="500" placeholder="Tell the community about your farm or produce..."><?= $esc($old['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="avatar">Profile Picture (JPG, PNG, WEBP, max 2MB)</label>
                <input type="file" id="avatar" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
</section>
