<?php
$libellesStatut = [
    'disponible' => 'Disponible',
    'epuise' => 'Épuisé',
    'expire' => 'Expiré',
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'retiree' => 'Retirée'
];
?>
<link rel="stylesheet" href="public/css/dons.css">

<section class="module-dons">

<div class="card">
    <div class="dons-entete">
        <div>
            <h2>Anti-gaspillage : tous les dons</h2>
            <?php if (!empty($statsResume)) { ?>
                <p class="intro">
                    <?= htmlspecialchars(number_format((float) $statsResume['kg_sauves'], 2, ',', ' ')) ?> kg sauvés ·
                    <?= htmlspecialchars(number_format((float) $statsResume['kg_disponibles'], 2, ',', ' ')) ?> kg disponibles ·
                    <?= htmlspecialchars((string) $statsResume['nb_acceptees']) ?>/<?= htmlspecialchars((string) $statsResume['nb_demandes']) ?> demandes acceptées
                </p>
            <?php } ?>
        </div>
        <div class="dons-outils">
            <form method="post" action="index.php?action=admin_dons_alertes" class="form-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <button type="submit" class="btn btn-primary btn-sm">Alerter les agriculteurs</button>
            </form>
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons_stats">Statistiques</a>
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons_export_csv&amp;type=dons">CSV Dons</a>
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons_export_csv&amp;type=demandes">CSV Demandes</a>
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons_export_pdf">Rapport PDF</a>
        </div>
    </div>
    <div class="table-wrapper">
    <table class="table">
        <tr><th></th><th>Produit</th><th>Stock (kg)</th><th>Date limite</th><th>Agriculteur</th><th>Statut</th><th></th></tr>
        <?php foreach ($dons as $don) { ?>
            <tr>
                <td><?php require __DIR__ . '/_image.php'; ?></td>
                <td><?= htmlspecialchars($don['produit']) ?></td>
                <td><?= htmlspecialchars(number_format((float) $don['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($don['date_limite']))) ?></td>
                <td><?= htmlspecialchars($don['agriculteur']) ?></td>
                <td><span class="statut statut-<?= htmlspecialchars($don['statut']) ?>"><?= htmlspecialchars($libellesStatut[$don['statut']] ?? $don['statut']) ?></span></td>
                <td>
                    <form method="post" action="index.php?action=admin_don_delete" class="js-confirm"
                          data-confirm="Voulez-vous vraiment supprimer le don « <?= htmlspecialchars($don['produit']) ?> » et toutes ses demandes ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($don['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Toutes les demandes</h2>
    <div class="table-wrapper">
    <table class="table">
        <tr><th>Produit</th><th>Association</th><th>Quantité (kg)</th><th>Statut</th><th></th></tr>
        <?php foreach ($demandes as $demande) { ?>
            <tr>
                <td><?= htmlspecialchars($demande['produit']) ?></td>
                <td><?= htmlspecialchars($demande['association']) ?></td>
                <td><?= htmlspecialchars(number_format((float) $demande['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                <td><span class="statut statut-<?= htmlspecialchars($demande['statut']) ?>"><?= htmlspecialchars($libellesStatut[$demande['statut']] ?? $demande['statut']) ?></span></td>
                <td>
                    <form method="post" action="index.php?action=admin_demande_delete" class="js-confirm"
                          data-confirm="Voulez-vous vraiment supprimer la demande de <?= htmlspecialchars($demande['association']) ?> ?">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($demande['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
    </div>
</div>

</section>

<script src="public/js/confirmation.js"></script>
