
<?php

require_once __DIR__ . '/partials/helpers.php';

ob_start();

?>

<div class="container section">

    <div class="page-header">
        <div>
            <h1>My Parcelles</h1>
            <p>Manage the parcels of your exploitation.</p>
        </div>

        <a
            href="index.php?action=parcelle_add&id_exp=<?= e($exploitation['id_exp']) ?>"
            class="btn btn-primary"
        >
            + Add Parcelle
        </a>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                Exploitation #<?= e($exploitation['id_exp']) ?>
            </h2>
        </div>

        <ul class="meta-list">
            <li>
                <strong>Address:</strong>
                <?= e($exploitation['adresse']) ?>
            </li>

            <li>
                <strong>Total size:</strong>
                <?= e($exploitation['taille_exp']) ?> hectares
            </li>

            <li>
                <strong>Number of parcels:</strong>
                <?= e(count($parcelles)) ?>
            </li>
        </ul>

        <a href="index.php?action=exploitation_list" class="btn btn-outline">
            Back to Exploitations
        </a>
    </div>

    <?php if (empty($parcelles)): ?>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">No parcelles yet</h2>
            </div>

            <p>You haven't added any parcels to this exploitation.</p>

            <a
                href="index.php?action=parcelle_add&id_exp=<?= e($exploitation['id_exp']) ?>"
                class="btn btn-primary"
            >
                Create your first parcelle
            </a>
        </div>

    <?php else: ?>

        <div class="grid grid-3">

            <?php foreach ($parcelles as $parcelle): ?>

                <div class="card card-hover card-accent">

                    <div class="card-header">
                        <h2 class="card-title">
                            Parcelle #<?= e($parcelle['id_parc']) ?>
                        </h2>
                    </div>

                    <ul class="meta-list">
                        <li>
                            <strong>Content:</strong>
                            <?= e($parcelle['content_parc']) ?>
                        </li>

                        <li>
                            <strong>Size:</strong>
                            <?= e($parcelle['taille_parc']) ?> hectares
                        </li>

                        <?php if (!empty($parcelle['rating_parc'])): ?>
                            <li>
                                <strong>Rating:</strong>
                                <?= e($parcelle['rating_parc']) ?>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <div class="form-row">
                        <a
                            href="index.php?action=parcelle_edit&id=<?= e($parcelle['id_parc']) ?>"
                            class="btn btn-outline btn-block"
                        >
                            Edit
                        </a>
                    </div>

                    <form
                        method="POST"
                        action="index.php?action=parcelle_delete"
                        data-confirm="Are you sure you want to delete this parcel? This action cannot be undone."
                    >
                        <?= csrfField() ?>

                        <input
                            type="hidden"
                            name="id_parc"
                            value="<?= e($parcelle['id_parc']) ?>"
                        >

                        <button type="submit" class="btn btn-danger btn-block">
                            Delete Parcelle
                        </button>
                    </form>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?php

$content = ob_get_clean();
$title = 'My Parcelles';

require __DIR__ . '/layout.php';

