
<?php

require_once __DIR__ . '/../../partials/helpers.php';

$title = 'Ajouter une parcelle';
$activePage = 'parcelles';

ob_start();

?>

<div class="page-header">
    <div>
        <h1>Ajouter une parcelle</h1>
        <p>Créer une parcelle dans une exploitation existante.</p>
    </div>

    <a href="index.php?action=admin_parcelles" class="btn btn-secondary">
        Retour
    </a>
</div>

<div class="section">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informations de la parcelle</h2>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="index.php?action=admin_parcelle_add">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="id_exp">Exploitation</label>

                <select
                    name="id_exp"
                    id="id_exp"
                    class="form-control"
                    required
                >
                    <option value="">Choisir une exploitation</option>

                    <?php foreach ($exploitations as $exploitation): ?>
                        <option
                            value="<?= e($exploitation['id_exp']) ?>"
                            <?= (string) $id_exp === (string) $exploitation['id_exp'] ? 'selected' : '' ?>
                        >
                            <?= e(
                                $exploitation['adresse'] .
                                ' - ' .
                                $exploitation['name'] .
                                ' ' .
                                $exploitation['fam_name'] .
                                ' - ' .
                                $exploitation['taille_exp']
                            ) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <p class="form-hint">
                    Sélectionnez l'exploitation à laquelle cette parcelle appartient.
                </p>
            </div>

            <div class="form-group">
                <label for="taille_parc">Surface de la parcelle</label>

                <input
                    type="number"
                    name="taille_parc"
                    id="taille_parc"
                    class="form-control"
                    min="1"
                    step="1"
                    value="<?= e($taille_parc) ?>"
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
                    value="<?= e($content_parc) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Ajouter la parcelle
            </button>
        </form>
    </div>
</div>

<?php

$content = ob_get_clean();

require __DIR__ . '/../../layout_admin.php';

