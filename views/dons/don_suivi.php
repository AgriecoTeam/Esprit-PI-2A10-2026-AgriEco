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

<div class="card bloc-retrait">
    <h2>Confirmer un retrait</h2>
    <p class="intro">Saisissez le code du bon de retrait présenté par l'association lors de la remise du don.</p>
    <form method="post" action="index.php?action=don_retrait" class="form-inline js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div>
            <label for="code_retrait">Code de retrait</label>
            <input type="text" class="form-control champ-code-retrait" id="code_retrait" name="code_retrait"
                   placeholder="Ex. A1B2C3D4"
                   data-label="Le code de retrait" data-validate="requis|longueur:8:12|identifiant">
        </div>
        <button type="submit" class="btn btn-primary">Confirmer le retrait</button>
    </form>
</div>

<div class="card">
    <div class="dons-entete">
        <h2>Mes dons</h2>
        <a class="btn btn-primary" href="index.php?action=don_propose">+ Proposer un don</a>
    </div>

    <div class="table-wrapper">
    <table class="table">
        <tr><th></th><th>Produit</th><th>Stock (kg)</th><th>Date limite</th><th>Statut</th><th></th></tr>
        <?php foreach ($mesDons as $don) { ?>
            <tr>
                <td><?php require __DIR__ . '/_image.php'; ?></td>
                <td><?= htmlspecialchars($don['produit']) ?></td>
                <td><?= htmlspecialchars(number_format((float) $don['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($don['date_limite']))) ?></td>
                <td><span class="statut statut-<?= htmlspecialchars($don['statut']) ?>"><?= htmlspecialchars($libellesStatut[$don['statut']] ?? $don['statut']) ?></span></td>
                <td><a class="btn btn-outline btn-sm" href="index.php?action=don_modifier&amp;id=<?= htmlspecialchars($don['id']) ?>">Modifier</a></td>
            </tr>
        <?php } ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Demandes reçues</h2>
    <div class="table-wrapper">
    <table class="table">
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
                            <button type="submit" name="reponse" value="acceptee" class="btn btn-primary btn-sm">Accepter</button>
                            <button type="submit" name="reponse" value="refusee" class="btn btn-danger btn-sm">Refuser</button>
                        </form>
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
</div>

</section>
