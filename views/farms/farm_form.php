<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$back = BASE_URL . '/index.php?action=' . ($admin ? 'admin_exploitations' : 'exploitation_list');
$self = BASE_URL . '/index.php?action=' . ($admin ? 'admin_' : '') . ($edit ? 'exploitation_edit&id=' . (int) $farm['id_exp'] : 'exploitation_add');
$invalid = static fn(string $f): string => isset($errors[$f]) ? ' is-invalid' : '';
?>
<div class="<?= $admin ? '' : 'container page-wrap' ?>">
    <div class="page-header">
        <h1><?= $edit ? 'Edit Farm' : 'Add Farm' ?></h1>
        <a class="btn btn-outline" href="<?= $back ?>">Back to farms</a>
    </div>
    <article class="card" style="max-width:680px;">
        <form method="post" action="<?= $esc($self) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken) ?>">
            <?php if ($admin): ?>
                <div class="form-group">
                    <label for="id_agr">Farmer</label>
                    <select class="form-control<?= $invalid('id_agr') ?>" id="id_agr" name="id_agr" data-required="1" data-label="Farmer">
                        <option value="">Choose a farmer</option>
                        <?php foreach ($farmers as $farmer): ?>
                            <option value="<?= (int) $farmer['id'] ?>"<?= (string) $old['id_agr'] === (string) $farmer['id'] ? ' selected' : '' ?>><?= $esc($farmer['username'] . ' (' . $farmer['email'] . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="field-error" aria-live="polite"><?= $esc($errors['id_agr'] ?? '') ?></div>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="adresse">Address</label>
                <input class="form-control<?= $invalid('adresse') ?>" type="text" id="adresse" name="adresse" data-required="1" data-maxlen="100" data-label="Address" value="<?= $esc($old['adresse']) ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['adresse'] ?? '') ?></div>
            </div>
            <div class="form-group">
                <label for="taille_exp">Total size (hectares)</label>
                <input class="form-control<?= $invalid('taille_exp') ?>" type="text" inputmode="numeric" id="taille_exp" name="taille_exp" data-required="1" data-type="number" data-min="1" data-step="1" data-label="Total size" value="<?= $esc($old['taille_exp']) ?>">
                <div class="field-error" aria-live="polite"><?= $esc($errors['taille_exp'] ?? '') ?></div>
            </div>
            <button type="submit" class="btn btn-primary"><?= $edit ? 'Save changes' : 'Add farm' ?></button>
        </form>
    </article>
</div>
