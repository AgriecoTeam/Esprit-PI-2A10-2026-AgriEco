<?php ob_start(); ?>

<div class="card">
    <h2>Dons disponibles</h2>
    <?php require __DIR__ . '/_message.php'; ?>

    <?php if (empty($dons)) { ?>
        <p>Aucun don disponible pour le moment.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Produit</th>
                <th>Stock (kg)</th>
                <th>Date limite</th>
                <th>Agriculteur</th>
                <th>Demander</th>
            </tr>
            <?php foreach ($dons as $don) { ?>
                <tr>
                    <td><?= htmlspecialchars($don['produit']) ?></td>
                    <td><?= htmlspecialchars($don['quantite_kg']) ?></td>
                    <td><?= htmlspecialchars($don['date_limite']) ?></td>
                    <td><?= htmlspecialchars($don['agriculteur']) ?></td>
                    <td>
                        <form method="post" action="index.php?action=don_demande" class="js-validate" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id_non_vendu" value="<?= htmlspecialchars($don['id']) ?>">
                            <input type="text" name="quantite_kg" size="5"
                                   data-label="La quantité" data-validate="requis|nombrePositif">
                            <button type="submit">Demander</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</div>

<script src="public/js/validation.js"></script>

<?php
$content = ob_get_clean();
$title = 'Dons disponibles';
require __DIR__ . '/../layout.php';
