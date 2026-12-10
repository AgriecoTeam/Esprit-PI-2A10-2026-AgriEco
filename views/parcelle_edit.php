
<?php
require_once __DIR__ . '/partials/helpers.php';

$idExp = (int) $parcelle['id_exp'];
$tailleParc = $taille_parc ?? $parcelle['taille_parc'];
$contentParc = $content_parc ?? $parcelle['content_parc'];
$tailleDisponible = $sizeSummary['taille_restante'] + (int) $parcelle['taille_parc'];
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1>Edit parcel</h1>
            <p>Modify the information of this parcel.</p>
        </div>
        <a href="index.php?action=parcelle_list&id_exp=<?= $idExp ?>" class="btn btn-secondary">
            Back to parcels
        </a>
    </div>

    <section class="section">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Parcel information</h2>
            </div>

            <div class="meta-list">
                <p><strong>Total exploitation size:</strong> <?= e($sizeSummary['taille_exp']) ?> hectares</p>
                <p><strong>Available size for this parcel:</strong> <?= e($tailleDisponible) ?> hectares</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST"
                  action="index.php?action=parcelle_edit&id=<?= (int) $parcelle['id_parc'] ?>"
                  class="js-validate"
                  novalidate>

                <?= csrfField() ?>

                <div class="form-group">
                    <label for="content_parc">Parcel description</label>
                    <input
                        type="text"
                        id="content_parc"
                        name="content_parc"
                        class="form-control"
                        value="<?= e($contentParc) ?>"
                        data-label="Parcel description"
                        data-validate="requis|longueur:1:100"
                    >
                </div>

                <div class="form-group">
                    <label for="taille_parc">Parcel size (hectares)</label>
                    <input
                        type="number"
                        id="taille_parc"
                        name="taille_parc"
                        class="form-control"
                        value="<?= e($tailleParc) ?>"
                        min="1"
                        step="1"
                        data-label="Parcel size"
                        data-validate="requis|entierPositif"
                    >
                    <p class="form-hint">
                        The parcel cannot exceed <?= e($tailleDisponible) ?> hectares.
                    </p>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save changes
                </button>

                <a href="index.php?action=parcelle_list&id_exp=<?= $idExp ?>"
                   class="btn btn-secondary">
                    Cancel
                </a>
            </form>
        </div>
    </section>
</div>

