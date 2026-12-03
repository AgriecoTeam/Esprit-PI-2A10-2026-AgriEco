<?php ob_start(); ?>

<div class="card">
    <h2>Anti-gaspillage : tous les dons</h2>
    <?php require __DIR__ . '/_message.php'; ?>
    <table>
        <tr><th>Produit</th><th>Stock (kg)</th><th>Date limite</th><th>Agriculteur</th><th>Statut</th><th></th></tr>
        <?php foreach ($dons as $don) { ?>
            <tr>
                <td><?= htmlspecialchars($don['produit']) ?></td>
                <td><?= htmlspecialchars($don['quantite_kg']) ?></td>
                <td><?= htmlspecialchars($don['date_limite']) ?></td>
                <td><?= htmlspecialchars($don['agriculteur']) ?></td>
                <td><?= htmlspecialchars($don['statut']) ?></td>
                <td>
                    <form method="post" action="index.php?action=admin_don_delete" class="js-confirm"
                          data-confirm="Voulez-vous vraiment supprimer le don « <?= htmlspecialchars($don['produit']) ?> » et toutes ses demandes ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($don['id']) ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<div class="card">
    <h2>Toutes les demandes</h2>
    <table>
        <tr><th>Produit</th><th>Association</th><th>Quantité (kg)</th><th>Statut</th><th></th></tr>
        <?php foreach ($demandes as $demande) { ?>
            <tr>
                <td><?= htmlspecialchars($demande['produit']) ?></td>
                <td><?= htmlspecialchars($demande['association']) ?></td>
                <td><?= htmlspecialchars($demande['quantite_kg']) ?></td>
                <td><?= htmlspecialchars($demande['statut']) ?></td>
                <td>
                    <form method="post" action="index.php?action=admin_demande_delete" class="js-confirm"
                          data-confirm="Voulez-vous vraiment supprimer la demande de <?= htmlspecialchars($demande['association']) ?> ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($demande['id']) ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<script src="public/js/confirmation.js"></script>

<?php
$content = ob_get_clean();
$title = 'Anti-gaspillage';
$activePage = 'dons';
require __DIR__ . '/../layout_admin.php';
