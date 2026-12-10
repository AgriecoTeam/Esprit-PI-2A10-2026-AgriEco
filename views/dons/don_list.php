<link rel="stylesheet" href="public/css/dons.css">

<section class="container section module-dons">

<div class="card bloc-groupe">
    <h2>Demander une quantité</h2>
    <p class="intro">Choisissez un produit et la quantité voulue : si un seul agriculteur n'en a pas assez, la demande est répartie sur plusieurs agriculteurs (les dons les plus urgents d'abord).</p>


    <?php if (empty($produits)) { ?>
        <p>Aucun produit disponible pour le moment.</p>
    <?php } else { ?>
        <form method="post" action="index.php?action=don_demande_groupee" class="form-inline js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div>
                <label for="produit">Produit</label>
                <select class="form-control" id="produit" name="produit" data-label="Le produit" data-validate="requis">
                    <option value="">Choisir un produit</option>
                    <?php foreach ($produits as $produit) { ?>
                        <option value="<?= htmlspecialchars($produit['produit']) ?>">
                            <?= htmlspecialchars(ucfirst($produit['produit'])) ?> (<?= htmlspecialchars(number_format((float) $produit['total'], 2, ',', ' ')) ?> kg disponibles)
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="quantite_groupee">Quantité (kg)</label>
                <input type="text" class="form-control" id="quantite_groupee" name="quantite_kg"
                       data-label="La quantité" data-validate="requis|nombrePositif">
            </div>
            <button type="submit" class="btn btn-primary">Demander</button>
        </form>
    <?php } ?>
</div>

<div class="card">
    <h2>Dons disponibles</h2>
    <p class="intro">Vous pouvez aussi demander une quantité sur un don précis.
        <a class="lien-action" href="index.php?action=don_mes_demandes">Voir mes demandes</a></p>

    <?php if (empty($dons)) { ?>
        <p>Aucun don disponible pour le moment.</p>
    <?php } else { ?>
        <div class="table-wrapper">
        <table class="table">
            <tr>
                <th></th>
                <th>Produit</th>
                <th>Stock (kg)</th>
                <th>Date limite</th>
                <th>Agriculteur</th>
                <th>Demander</th>
            </tr>
            <?php foreach ($dons as $don) { ?>
                <tr>
                    <td><?php require __DIR__ . '/_image.php'; ?></td>
                    <td><?= htmlspecialchars($don['produit']) ?></td>
                    <td><?= htmlspecialchars(number_format((float) $don['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($don['date_limite']))) ?></td>
                    <td><?= htmlspecialchars($don['agriculteur']) ?></td>
                    <td>
                        <form method="post" action="index.php?action=don_demande" class="form-inline js-validate" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="id_non_vendu" value="<?= htmlspecialchars($don['id']) ?>">
                            <input type="text" class="form-control" name="quantite_kg" size="5"
                                   data-label="La quantité" data-validate="requis|nombrePositif">
                            <button type="submit" class="btn btn-primary btn-sm">Demander</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
        </div>
    <?php } ?>
</div>

</section>

<script src="public/js/validation.js"></script>
