<?php
ob_start();
$libellesStatut = [
    'disponible' => 'Disponible',
    'epuise' => 'Épuisé',
    'expire' => 'Expiré',
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée'
];
?>
<link rel="stylesheet" href="public/css/dons.css">

<div class="card">
    <h2>Mes dons</h2>
    <?php require __DIR__ . '/_message.php'; ?>
    <p><a class="lien-action" href="index.php?action=don_propose">+ Proposer un nouveau don</a></p>

    <div class="table-wrap">
    <table>
        <tr><th></th><th>Produit</th><th>Stock (kg)</th><th>Date limite</th><th>Statut</th><th></th></tr>
        <?php foreach ($mesDons as $don) { ?>
            <tr>
                <td><?php require __DIR__ . '/_image.php'; ?></td>
                <td><?= htmlspecialchars($don['produit']) ?></td>
                <td><?= htmlspecialchars(number_format((float) $don['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($don['date_limite']))) ?></td>
                <td><span class="statut statut-<?= htmlspecialchars($don['statut']) ?>"><?= htmlspecialchars($libellesStatut[$don['statut']] ?? $don['statut']) ?></span></td>
                <td><a class="lien-action" href="index.php?action=don_modifier&amp;id=<?= htmlspecialchars($don['id']) ?>">Modifier</a></td>
            </tr>
        <?php } ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Demandes reçues</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Produit</th><th>Association</th><th>Quantité (kg)</th><th>Statut</th><th>Réponse</th></tr>
        <?php foreach ($demandesRecues as $demande) { ?>
            <tr>
                <td><?= htmlspecialchars($demande['produit']) ?></td>
                <td><?= htmlspecialchars($demande['association']) ?></td>
                <td><?= htmlspecialchars(number_format((float) $demande['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                <td><span class="statut statut-<?= htmlspecialchars($demande['statut']) ?>"><?= htmlspecialchars($libellesStatut[$demande['statut']] ?? $demande['statut']) ?></span></td>
                <td>
                    <?php if ($demande['statut'] === 'en_attente') { ?>
                        <form method="post" action="index.php?action=don_suivi" class="form-inline">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id_demande" value="<?= htmlspecialchars($demande['id']) ?>">
                            <button type="submit" name="reponse" value="acceptee">Accepter</button>
                            <button type="submit" name="reponse" value="refusee" class="btn-danger">Refuser</button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
    </div>
</div>

<?php
$content = ob_get_clean();
$title = 'Mes dons';
require __DIR__ . '/../layout.php';
