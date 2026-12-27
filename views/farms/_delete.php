<?php
/** @var string $kind @var int $rowId @var string $name @var bool $admin */
$deleteAction = ($admin ? 'admin_' : '') . ($kind === 'farm' ? 'exploitation' : 'parcelle') . '_delete';
?>
<button type="button" class="btn btn-danger btn-sm" data-delete-trigger
    data-entity="<?= $kind ?>"
    data-action="<?= BASE_URL ?>/index.php?action=<?= $deleteAction ?>"
    data-id-field="<?= $kind === 'farm' ? 'id_exp' : 'id_parc' ?>"
    data-id="<?= (int) $rowId ?>"
    data-name="<?= $esc($name) ?>"
    data-csrf="<?= $esc($csrfToken) ?>">Delete</button>
