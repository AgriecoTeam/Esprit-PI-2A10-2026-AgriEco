
<?php

require_once __DIR__ . '/../../partials/helpers.php';

$title = 'Modifier une parcelle';
$activePage = 'parcelle';

ob_start();

?>

<div class="page-header">
    <div>
        <h1>Modifier une parcelle</h1>
        <p>Modifier les informations d'une parcelle existante.</p>
    </div>

    <a href="index.php?action=admin_parcelles" class="btn btn-secondary">
        Retour
    </a>
</div>

<div class="section">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">
                Parcelle #<?= e($parcelle['id_parc']) ?>
            </h2>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="alert alert-info">
            <p>
                <strong>Exploitation :</strong>
                <?= e($parcelle['adresse']) ?>
            </p>

            <p>
                <strong>Agriculteur :</strong>
                <?= e($parcelle['name'] . ' ' . $parcelle['fam_name']) ?>
            </p>

            <p>
                <strong>Surface totale de l'exploitation :</strong>
                <?= e($sizeSummary['taille_exp']) ?>
            </p>

            <p>
                <strong>Surface restante actuelle :</strong>
                <?= e($sizeSummary['taille_restante']) ?>
            </p>
        </div>

        <form
            method="post"
            action="index.php?action=admin_parcelle_edit&id=<?= e($parcelle['id_parc']) ?>"
        >
            <?= csrfField() ?>

            <div class="form-group">
                <label for="taille_parc">Surface de la parcelle</label>

                <input
                    type="number"
                    name="taille_parc"
                    id="taille_parc"
                    class="form-control"
                    min="1"
                    step="1"
                    value="<?= e($parcelle['taille_parc']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="content_parc">Contenu de la parcelle</label>

                <input
                    type="text"
                    name="content_parc"
                    id="content_parc"
                    class="form-control"
                    maxlength="100"
                    value="<?= e($parcelle['content_parc']) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Enregistrer les modifications
            </button>
        </form>
    </div>
</div>

<?php

$content = ob_get_clean();

require __DIR__ . '/../../layout_admin.php';

