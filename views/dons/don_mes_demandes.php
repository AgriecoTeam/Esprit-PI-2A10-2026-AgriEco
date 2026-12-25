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
<link rel="stylesheet" href="public/css/dons.css?v=3">

<section class="container section module-dons">

<div class="card">
    <div class="dons-entete">
        <div>
            <h2>Mes demandes</h2>
            <p class="intro">Suivez la réponse de chaque agriculteur. Une demande encore en attente peut être annulée.</p>
        </div>
        <a class="btn btn-primary" href="index.php?action=don_list">+ Nouvelle demande</a>
    </div>

    <?php if (empty($mesDemandes)) { ?>
        <p>Vous n'avez encore envoyé aucune demande.</p>
    <?php } else { ?>
        <div class="table-wrapper">
        <table class="table">
            <tr>
                <th>Date</th><th>Produit</th><th>Agriculteur</th>
                <th>Quantité (kg)</th><th>Statut</th><th>Action / Bon de retrait</th>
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
                        <?php } elseif ($demande['statut'] === 'acceptee' && !empty($demande['code_retrait'])) { ?>
                            <div class="bon-retrait">
                                <img class="qr-vignette" src="index.php?action=don_qr&amp;id=<?= htmlspecialchars((string) $demande['id']) ?>"
                                     alt="QR code de retrait">
                                <div class="bon-retrait-texte">
                                    <strong class="code-retrait"><?= htmlspecialchars($demande['code_retrait']) ?></strong>
                                    <span class="aide">Présentez ce code à l'agriculteur</span>
                                </div>
                            </div>
                        <?php } elseif ($demande['statut'] === 'retiree' && !empty($demande['date_retrait'])) { ?>
                            <span class="aide">Retirée le <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($demande['date_retrait']))) ?></span>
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

