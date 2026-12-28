<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$isEdit = (bool) ($isEdit ?? false);
$fromAdmin = (bool) ($fromAdmin ?? false);
$eventId = (int) ($eventId ?? 0);
$categories = $categories ?? [];
$governorates = $governorates ?? [];
$errors = $errors ?? [];
$existingImage = $existingImage ?? null;
$old = $old ?? [
    'title' => '',
    'category_id' => '',
    'governorate' => '',
    'address' => '',
    'start_datetime' => '',
    'end_datetime' => '',
    'is_free' => '1',
    'price' => '',
    'capacity' => '',
    'contact_phone' => '',
    'description' => '',
];

$formAction = $isEdit
    ? BASE_URL . '/index.php?action=events_update&id=' . $eventId
    : BASE_URL . '/index.php?action=events_store';
$cancelUrl = $fromAdmin
    ? BASE_URL . '/index.php?action=admin_events_review&id=' . $eventId
    : BASE_URL . '/index.php?action=my_events';

$isFreeChecked = (string) ($old['is_free'] ?? '1') === '1';
$invalid = static fn(string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
$ariaInvalid = static fn(string $field): string => isset($errors[$field]) ? 'aria-invalid="true"' : '';
?>
<div class="<?= $fromAdmin ? '' : 'container page-wrap' ?>">
    <div class="page-header">
        <div>
            <h1><?= $isEdit ? 'Edit Event' : 'Publish an Agricultural Event' ?></h1>
            <p class="text-muted">
                <?= $isEdit ? 'Update the event details below.' : 'Share workshops, fairs, open days or seed exchanges with the AgriEco community.' ?>
            </p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= $esc($cancelUrl) ?>">Cancel</a>
    </div>

    <?php if (!$fromAdmin): ?>
        <div class="alert alert-info mb-3" role="status">
            An administrator reviews every event before it appears in the public feed.
            <?php if ($isEdit): ?>
                Editing an already approved event will return it to <strong>Pending</strong> for re-review while preserving existing registrations.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <article class="card" style="max-width:780px;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $message): ?>
                        <li><?= $esc($message) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $esc($formAction) ?>" enctype="multipart/form-data" id="ev-event-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="id" value="<?= $esc($eventId) ?>">
            <?php endif; ?>
            <?php if ($fromAdmin): ?>
                <input type="hidden" name="from_admin" value="1">
            <?php endif; ?>

            <div class="form-group">
                <label for="ev-title">Event Title</label>
                <input
                    type="text"
                    id="ev-title"
                    name="title"
                    class="form-control<?= $invalid('title') ?>"
                    value="<?= $esc($old['title'] ?? '') ?>"
                    data-required="1"
                    data-minlen="3"
                    data-maxlen="120"
                    data-label="Event Title"
                    <?= $ariaInvalid('title') ?>
                >
                <p class="form-hint">3 to 120 characters.</p>
                <div class="field-error" aria-live="polite"><?= $esc($errors['title'] ?? '') ?></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="ev-category">Category</label>
                    <select
                        id="ev-category"
                        name="category_id"
                        class="form-control<?= $invalid('category_id') ?>"
                        data-required="1"
                        data-label="Category"
                        <?= $ariaInvalid('category_id') ?>
                    >
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option
                                value="<?= $esc($cat->getId()) ?>"
                                <?= (string) ($old['category_id'] ?? '') === (string) $cat->getId() ? ' selected' : '' ?>
                            >
                                <?= $esc($cat->getIcon() . ' ' . $cat->getName()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['category_id'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="ev-governorate">Governorate</label>
                    <select
                        id="ev-governorate"
                        name="governorate"
                        class="form-control<?= $invalid('governorate') ?>"
                        data-required="1"
                        data-label="Governorate"
                        <?= $ariaInvalid('governorate') ?>
                    >
                        <option value="">Select governorate</option>
                        <?php foreach ($governorates as $gov): ?>
                            <option
                                value="<?= $esc($gov) ?>"
                                <?= ($old['governorate'] ?? '') === $gov ? ' selected' : '' ?>
                            >
                                <?= $esc($gov) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['governorate'] ?? '') ?></div>
                </div>
            </div>

            <div class="form-group">
                <label for="ev-address">Venue / Address</label>
                <input
                    type="text"
                    id="ev-address"
                    name="address"
                    class="form-control<?= $invalid('address') ?>"
                    value="<?= $esc($old['address'] ?? '') ?>"
                    data-required="1"
                    data-maxlen="255"
                    data-label="Venue / Address"
                    <?= $ariaInvalid('address') ?>
                >
                <div class="field-error" aria-live="polite"><?= $esc($errors['address'] ?? '') ?></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="ev-start">Start Date &amp; Time</label>
                    <input
                        type="datetime-local"
                        id="ev-start"
                        name="start_datetime"
                        class="form-control<?= $invalid('start_datetime') ?>"
                        value="<?= $esc($old['start_datetime'] ?? '') ?>"
                        data-required="1"
                        data-label="Start Date & Time"
                        <?= $isEdit ? '' : 'data-future-required="1"' ?>
                        <?= $ariaInvalid('start_datetime') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['start_datetime'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="ev-end">End Date &amp; Time</label>
                    <input
                        type="datetime-local"
                        id="ev-end"
                        name="end_datetime"
                        class="form-control<?= $invalid('end_datetime') ?>"
                        value="<?= $esc($old['end_datetime'] ?? '') ?>"
                        data-required="1"
                        data-label="End Date & Time"
                        <?= $ariaInvalid('end_datetime') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['end_datetime'] ?? '') ?></div>
                </div>
            </div>

            <div class="form-group">
                <input type="hidden" name="is_free" value="0">
                <label class="ev-toggle-label" for="ev-is-free">
                    <input
                        type="checkbox"
                        id="ev-is-free"
                        name="is_free"
                        value="1"
                        <?= $isFreeChecked ? 'checked' : '' ?>
                    >
                    <span>Free event (no entry fee)</span>
                </label>
            </div>

            <div class="form-row">
                <div class="form-group<?= $isFreeChecked ? ' ev-hidden' : '' ?>" id="ev-price-group">
                    <label for="ev-price">Price (DT)</label>
                    <input
                        type="text"
                        inputmode="decimal"
                        id="ev-price"
                        name="price"
                        class="form-control<?= $invalid('price') ?>"
                        value="<?= $esc($old['price'] ?? '') ?>"
                        data-type="number"
                        data-min="0.50"
                        data-label="Price"
                        <?= $ariaInvalid('price') ?>
                    >
                    <p class="form-hint">Payment is handled directly with you on site.</p>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['price'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="ev-capacity">Capacity (optional)</label>
                    <input
                        type="text"
                        inputmode="numeric"
                        id="ev-capacity"
                        name="capacity"
                        class="form-control<?= $invalid('capacity') ?>"
                        value="<?= $esc($old['capacity'] ?? '') ?>"
                        data-type="number"
                        data-min="1"
                        data-max="1000000"
                        data-step="1"
                        data-label="Capacity"
                        placeholder="Leave blank for unlimited"
                        <?= $ariaInvalid('capacity') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['capacity'] ?? '') ?></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="ev-phone">Contact Phone (optional)</label>
                    <input
                        type="text"
                        inputmode="tel"
                        id="ev-phone"
                        name="contact_phone"
                        class="form-control<?= $invalid('contact_phone') ?>"
                        value="<?= $esc($old['contact_phone'] ?? '') ?>"
                        data-type="tel"
                        data-maxlen="30"
                        data-label="Contact Phone"
                        placeholder="+216 ..."
                        <?= $ariaInvalid('contact_phone') ?>
                    >
                    <div class="field-error" aria-live="polite"><?= $esc($errors['contact_phone'] ?? '') ?></div>
                </div>

                <div class="form-group">
                    <label for="ev-image">Event Image (optional)</label>
                    <input
                        type="file"
                        id="ev-image"
                        name="image"
                        class="form-control<?= $invalid('image') ?>"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <p class="form-hint">JPG, PNG or WebP, max 2 MB.</p>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['image'] ?? '') ?></div>
                </div>
            </div>

            <div class="ev-preview-box mb-3<?= $existingImage ? '' : ' ev-hidden' ?>" id="ev-preview-box">
                <img
                    id="ev-image-preview"
                    class="ev-preview-img"
                    src="<?= $existingImage ? $esc(BASE_URL . '/' . ltrim($existingImage, '/')) : '' ?>"
                    alt="Event image preview"
                >
                <?php if ($isEdit && $existingImage): ?>
                    <label class="ev-toggle-label mt-1" for="ev-remove-image">
                        <input type="checkbox" id="ev-remove-image" name="remove_image" value="1">
                        <span>Remove current image</span>
                    </label>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="ev-description">Full Description</label>
                <textarea
                    id="ev-description"
                    name="description"
                    rows="5"
                    class="form-control<?= $invalid('description') ?>"
                    data-required="1"
                    data-minlen="30"
                    data-label="Full Description"
                    <?= $ariaInvalid('description') ?>
                ><?= $esc($old['description'] ?? '') ?></textarea>
                <p class="form-hint">Minimum 30 characters. Include schedule, topics, or what participants should bring.</p>
                <div class="field-error" aria-live="polite"><?= $esc($errors['description'] ?? '') ?></div>
            </div>

            <div class="flex">
                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Save Changes' : 'Submit Event for Review' ?>
                </button>
                <a class="btn btn-outline" href="<?= $esc($cancelUrl) ?>">Cancel</a>
            </div>
        </form>
    </article>
</div>
