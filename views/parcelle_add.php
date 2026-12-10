
<?php

require_once __DIR__ . '/partials/helpers.php';

ob_start();

?>

<div class="container section">

    <div class="page-header">
        <div>
            <h1>Add Parcelle</h1>
            <p>Add a parcel to your exploitation.</p>
        </div>

        <a
            href="index.php?action=parcelle_list&id_exp=<?= e($exploitation['id_exp']) ?>"
            class="btn btn-outline"
        >
            Back to Parcelles
        </a>
    </div>

    <div class="card card-accent">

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
                <strong>Used size:</strong>
                <?= e($sizeSummary['taille_utilisee']) ?> hectares
            </li>

            <li>
                <strong>Remaining size:</strong>
                <?= e($sizeSummary['taille_restante']) ?> hectares
            </li>
        </ul>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form
            method="post"
            action="index.php?action=parcelle_add&id_exp=<?= e($exploitation['id_exp']) ?>"
            class="js-validate"
            novalidate
        >

            <?= csrfField() ?>

            <div class="form-group">
                <label for="content_parc">Parcelle Description</label>

                <input
                    type="text"
                    id="content_parc"
                    name="content_parc"
                    class="form-control"
                    maxlength="100"
                    value="<?= e($content_parc) ?>"
                    placeholder="Describe your parcel"
                    data-label="Description"
                    data-validate="requis|longueur:1:100"
                >
            </div>

            <div class="form-group">
                <label for="taille_parc">Size (hectares)</label>

                <input
                    type="number"
                    id="taille_parc"
                    name="taille_parc"
                    class="form-control"
                    min="1"
                    step="1"
                    value="<?= e($taille_parc) ?>"
                    placeholder="Enter parcel size"
                    data-label="Parcel size"
                    data-validate="requis|entierPositif"
                >

                <p class="form-hint">
                    You have <?= e($sizeSummary['taille_restante']) ?> hectares available.
                    The parcel size cannot exceed the remaining exploitation area.
                </p>
            </div>

            <button type="submit" class="btn btn-primary">
                Add Parcelle
            </button>

            <a
                href="index.php?action=parcelle_list&id_exp=<?= e($exploitation['id_exp']) ?>"
                class="btn btn-outline"
            >
                Cancel
            </a>

        </form>

    </div>

</div>

<?php

$content = ob_get_clean();
$title = 'Add Parcelle';

require __DIR__ . '/layout.php';

