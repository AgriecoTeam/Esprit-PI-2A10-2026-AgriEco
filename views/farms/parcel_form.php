<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$back = BASE_URL . '/index.php?action=' . ($admin ? 'admin_parcelles' : 'parcelle_list&id_exp=' . (int) $farm['id_exp']);
$self = BASE_URL . '/index.php?action=' . ($admin ? 'admin_' : '') . ($edit
    ? 'parcelle_edit&id=' . (int) $parcel['id_parc']
    : 'parcelle_add' . ($admin ? '' : '&id_exp=' . (int) $farm['id_exp']));
$invalid = static fn(string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
?>
<div class="<?= $admin ? '' : 'container page-wrap' ?>">
    <div class="page-header">
        <div>
            <h1><?= $edit ? 'Edit Parcel' : 'Add Parcel' ?></h1>
            <?php if ($farm): ?>
                <p class="text-muted"><?= $esc($farm['adresse']) ?>: <?= $esc($summary['taille_restante']) ?> of <?= $esc($farm['taille_exp']) ?> ha free.</p>
            <?php endif; ?>
        </div>
        <a class="btn btn-outline" href="<?= $esc($back) ?>">Back to parcels</a>
    </div>
    <article class="card" style="max-width:680px;">
        <form method="post" action="<?= $esc($self) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>">
            <?php if ($admin && !$edit): ?>
                <div class="form-group">
                    <label for="id_exp">Farm</label>
                    <select class="form-control<?= $invalid('id_exp') ?>" id="id_exp" name="id_exp" data-required="1" data-label="Farm">
                        <option value="">Choose a farm</option>
                        <?php foreach ($farms as $option): ?>
                            <option value="<?= (int) $option['id_exp'] ?>"<?= (string) $old['id_exp'] === (string) $option['id_exp'] ? ' selected' : '' ?>><?= $esc($option['adresse'] . ' (' . $option['username'] . ', ' . $option['taille_exp'] . ' ha)') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['id_exp'] ?? '') ?></div>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="content_parc">Content</label>
                <input class="form-control<?= $invalid('content_parc') ?>" type="text" id="content_parc" name="content_parc" data-required="1" data-maxlen="100" data-label="Content" value="<?= $esc($old['content_parc']) ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['content_parc'] ?? '') ?></div>
            </div>
            <div class="form-group">
                <label for="taille_parc">Size (hectares)</label>
                <input class="form-control<?= $invalid('taille_parc') ?>" type="text" inputmode="numeric" id="taille_parc" name="taille_parc" data-required="1" data-type="number" data-min="1" data-step="1" data-label="Size" value="<?= $esc($old['taille_parc']) ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['taille_parc'] ?? '') ?></div>
            </div>
            <button type="submit" class="btn btn-primary"><?= $edit ? 'Save changes' : 'Add parcel' ?></button>
        </form>
    </article>
</div>
