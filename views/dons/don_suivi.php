<?php ob_start(); ?>

<div class="card">
    <h2>Mes dons</h2>
    <?php require __DIR__ . '/_message.php'; ?>
    <p><a href="index.php?action=don_propose">Proposer un nouveau don</a></p>

    <table>
        <tr><th>Produit</th><th>Stock (kg)</th><th>Date limite</th><th>Statut</th><th></th></tr>
        <?php foreach ($mesDons as $don) { ?>
            <tr>
                <td><?= htmlspecialchars($don['produit']) ?></td>
                <td><?= htmlspecialchars($don['quantite_kg']) ?></td>
                <td><?= htmlspecialchars($don['date_limite']) ?></td>
                <td><?= htmlspecialchars($don['statut']) ?></td>
                <td><a href="index.php?action=don_modifier&amp;id=<?= htmlspecialchars($don['id']) ?>">Modifier</a></td>
            </tr>
        <?php } ?>
    </table>
</div>

<div class="card">
    <h2>Demandes reçues</h2>
    <table>
        <tr><th>Produit</th><th>Association</th><th>Quantité (kg)</th><th>Statut</th><th>Réponse</th></tr>
        <?php foreach ($demandesRecues as $demande) { ?>
            <tr>
                <td><?= htmlspecialchars($demande['produit']) ?></td>
                <td><?= htmlspecialchars($demande['association']) ?></td>
                <td><?= htmlspecialchars($demande['quantite_kg']) ?></td>
                <td><?= htmlspecialchars($demande['statut']) ?></td>
                <td>
                    <?php if ($demande['statut'] === 'en_attente') { ?>
                        <form method="post" action="index.php?action=don_suivi">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id_demande" value="<?= htmlspecialchars($demande['id']) ?>">
                            <button type="submit" name="reponse" value="acceptee">Accepter</button>
                            <button type="submit" name="reponse" value="refusee">Refuser</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
</div>

<?php
$content = ob_get_clean();
$title = 'Mes dons';
require __DIR__ . '/../layout.php';
