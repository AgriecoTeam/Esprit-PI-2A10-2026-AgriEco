<?php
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

<section class="container section module-dons">

<div class="card">
    <h2>Mes demandes</h2>
    <p class="intro">Suivez la réponse de chaque agriculteur. Une demande encore en attente peut être annulée.</p>
    <p><a class="lien-action" href="index.php?action=don_list">+ Faire une nouvelle demande</a></p>

    <?php if (empty($mesDemandes)) { ?>
        <p>Vous n'avez encore envoyé aucune demande.</p>
    <?php } else { ?>
        <div class="table-wrapper">
        <table class="table">
            <tr>
                <th>Date</th><th>Produit</th><th>Agriculteur</th>
                <th>Quantité (kg)</th><th>Statut</th><th></th>
            </tr>
            <?php foreach ($mesDemandes as $demande) { ?>
                <tr>
                    <td><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($demande['date_demande']))) ?></td>
                    <td><?= htmlspecialchars($demande['produit']) ?></td>
                    <td><?= htmlspecialchars($demande['agriculteur']) ?></td>
                    <td><?= htmlspecialchars(number_format((float) $demande['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                    <td><span class="statut statut-<?= htmlspecialchars($demande['statut']) ?>"><?= htmlspecialchars($libellesStatut[$demande['statut']] ?? $demande['statut']) ?></span></td>
                    <td>
                        <?php if ($demande['statut'] === 'en_attente') { ?>
                            <form method="post" action="index.php?action=don_mes_demandes" class="js-confirm"
                                  data-confirm-titre="Annuler la demande"
                                  data-confirm-bouton="Oui, annuler la demande"
                                  data-confirm="Voulez-vous vraiment annuler votre demande de <?= htmlspecialchars(number_format((float) $demande['quantite_kg'], 2, ',', ' ')) ?> kg de <?= htmlspecialchars($demande['produit']) ?> ?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="id_demande" value="<?= htmlspecialchars($demande['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                            </form>
                        <?php } else { ?>
                            <span class="tiret">—</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
        </div>
    <?php } ?>
</div>

</section>

<script src="public/js/confirmation.js"></script>
