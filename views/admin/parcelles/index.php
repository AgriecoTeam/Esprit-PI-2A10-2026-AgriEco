
<?php

require_once __DIR__ . '/../../partials/helpers.php';

$title = 'Gestion des parcelles';
$activePage = 'parcelles';

ob_start();

?>

<div class="page-header">
    <div>
        <h1>Gestion des parcelles</h1>
        <p>Consulter et gérer les parcelles de toutes les exploitations.</p>
    </div>

    <a href="index.php?action=admin_parcelle_add" class="btn btn-primary">
        Ajouter une parcelle
    </a>
</div>

<div class="section">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Liste des parcelles</h2>
        </div>

        <?php if (empty($parcelles)): ?>

            <p>Aucune parcelle n'a été trouvée.</p>

        <?php else: ?>

            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Agriculteur</th>
                            <th>Exploitation</th>
                            <th>Surface exploitation</th>
                            <th>Surface parcelle</th>
                            <th>Contenu</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($parcelles as $parcelle): ?>
                            <tr>
                                <td><?= e($parcelle['id_parc']) ?></td>

                                <td>
                                    <?= e($parcelle['name'] . ' ' . $parcelle['fam_name']) ?>
                                </td>

                                <td><?= e($parcelle['adresse']) ?></td>

                                <td><?= e($parcelle['taille_exp']) ?></td>

                                <td><?= e($parcelle['taille_parc']) ?></td>

                                <td><?= e($parcelle['content_parc']) ?></td>

                                <td>
                                    <a
                                        href="index.php?action=admin_parcelle_edit&id=<?= e($parcelle['id_parc']) ?>"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Modifier
                                    </a>

                                    <form
                                        method="post"
                                        action="index.php?action=admin_parcelle_delete"
                                        class="inline-form"
                                        data-confirm="Voulez-vous vraiment supprimer cette parcelle ?"
                                    >
                                        <?= csrfField() ?>

                                        <input
                                            type="hidden"
                                            name="id_parc"
                                            value="<?= e($parcelle['id_parc']) ?>"
                                        >

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Supprimer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </div>
</div>

<?php

$content = ob_get_clean();

require __DIR__ . '/../../layout_admin.php';

