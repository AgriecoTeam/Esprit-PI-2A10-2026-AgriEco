<link rel="stylesheet" href="public/libs/leaflet/leaflet.css">
<link rel="stylesheet" href="public/css/dons.css?v=3">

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
    <div class="carte-entete">
        <div>
            <h2>Carte des dons disponibles</h2>
            <p class="intro" id="etat-localisation">
                <?php if (!empty($positionFournie)) { ?>
                    Distances calculées depuis votre position (<?= htmlspecialchars($filtres['ma_lat']) ?>, <?= htmlspecialchars($filtres['ma_lng']) ?>).
                <?php } else { ?>
                    Cliquez sur un marqueur pour voir le détail du don, ou localisez-vous pour trier par proximité.
                <?php } ?>
            </p>
        </div>
        <button type="button" id="btn-me-localiser" class="btn btn-outline btn-sm">Me localiser</button>
    </div>
    <?php if (isset($erreursFiltres['coordonnees'])) { ?>
        <div class="invalid-feedback"><?= htmlspecialchars($erreursFiltres['coordonnees']) ?></div>
    <?php } ?>
    <div id="carte-liste-dons" class="carte-don carte-liste"
         data-dons="<?= htmlspecialchars(json_encode($marqueursCarte ?? []), ENT_QUOTES, 'UTF-8') ?>"
         data-ma-lat="<?= htmlspecialchars($positionFournie ? ($filtres['ma_lat'] ?? '') : '') ?>"
         data-ma-lng="<?= htmlspecialchars($positionFournie ? ($filtres['ma_lng'] ?? '') : '') ?>"></div>
</div>

<div class="card">
    <div class="dons-entete">
        <div>
            <h2>Dons disponibles</h2>
            <p class="intro">Vous pouvez aussi demander une quantité sur un don précis.</p>
        </div>
        <a class="btn btn-outline" href="index.php?action=don_mes_demandes">Voir mes demandes</a>
    </div>

    <form method="get" action="index.php" id="form-filtres-dons" class="filtres-dons js-validate" novalidate>
        <input type="hidden" name="action" value="don_list">
        <input type="hidden" id="ma_lat" name="ma_lat" value="<?= htmlspecialchars($filtres['ma_lat'] ?? '') ?>">
        <input type="hidden" id="ma_lng" name="ma_lng" value="<?= htmlspecialchars($filtres['ma_lng'] ?? '') ?>">
        <div>
            <label for="recherche">Produit ou agriculteur</label>
            <input type="text" class="form-control" id="recherche" name="recherche"
                   placeholder="Ex. tomates, ali..."
                   data-label="La recherche" data-validate="longueur:1:100"
                   value="<?= htmlspecialchars($filtres['recherche'] ?? '') ?>">
            <?php if (isset($erreursFiltres['recherche'])) { ?>
                <div class="invalid-feedback"><?= htmlspecialchars($erreursFiltres['recherche']) ?></div>
            <?php } ?>
        </div>
        <div>
            <label for="stock_min">Stock minimum (kg)</label>
            <input type="text" class="form-control" id="stock_min" name="stock_min"
                   placeholder="Ex. 10"
                   data-label="Le stock minimum" data-validate="nombrePositifOuNul"
                   value="<?= htmlspecialchars($filtres['stock_min'] ?? '') ?>">
            <?php if (isset($erreursFiltres['stock_min'])) { ?>
                <div class="invalid-feedback"><?= htmlspecialchars($erreursFiltres['stock_min']) ?></div>
            <?php } ?>
        </div>
        <div>
            <label for="date_max">Date limite max (AAAA-MM-JJ)</label>
            <input type="text" class="form-control" id="date_max" name="date_max"
                   placeholder="Ex. 2026-12-31"
                   data-label="La date limite maximale" data-validate="date"
                   value="<?= htmlspecialchars($filtres['date_max'] ?? '') ?>">
            <?php if (isset($erreursFiltres['date_max'])) { ?>
                <div class="invalid-feedback"><?= htmlspecialchars($erreursFiltres['date_max']) ?></div>
            <?php } ?>
        </div>
        <div>
            <label for="tri">Trier par</label>
            <select class="form-control" id="tri" name="tri"
                    data-label="Le tri" data-validate="dansListe:date_asc,date_desc,stock_desc,stock_asc,produit_asc,distance_asc">
                <?php $triActuel = $filtres['tri'] ?? 'date_asc'; ?>
                <option value="date_asc" <?= $triActuel === 'date_asc' ? 'selected' : '' ?>>Date limite (plus urgent)</option>
                <option value="date_desc" <?= $triActuel === 'date_desc' ? 'selected' : '' ?>>Date limite (plus loin)</option>
                <option value="stock_desc" <?= $triActuel === 'stock_desc' ? 'selected' : '' ?>>Stock (décroissant)</option>
                <option value="stock_asc" <?= $triActuel === 'stock_asc' ? 'selected' : '' ?>>Stock (croissant)</option>
                <option value="produit_asc" <?= $triActuel === 'produit_asc' ? 'selected' : '' ?>>Produit (A à Z)</option>
                <option value="distance_asc" <?= $triActuel === 'distance_asc' ? 'selected' : '' ?>>Plus proche d'abord</option>
            </select>
            <?php if (isset($erreursFiltres['tri'])) { ?>
                <div class="invalid-feedback"><?= htmlspecialchars($erreursFiltres['tri']) ?></div>
            <?php } ?>
        </div>
        <div class="filtres-actions">
            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
            <a class="btn btn-outline btn-sm" href="index.php?action=don_list">Réinitialiser</a>
        </div>
    </form>

    <?php if (empty($dons)) { ?>
        <p>Aucun don disponible ne correspond à vos critères.</p>
    <?php } else { ?>
        <div class="table-wrapper">
        <table class="table">
            <tr>
                <th></th>
                <th>Produit</th>
                <th>Stock (kg)</th>
                <th>Date limite</th>
                <th>Agriculteur</th>
                <?php if (!empty($positionFournie)) { ?>
                    <th>Distance</th>
                <?php } ?>
                <th>Demander</th>
            </tr>
            <?php foreach ($dons as $don) { ?>
                <tr>
                    <td><?php require __DIR__ . '/_image.php'; ?></td>
                    <td><?= htmlspecialchars($don['produit']) ?></td>
                    <td><?= htmlspecialchars(number_format((float) $don['quantite_kg'], 2, ',', ' ')) ?> kg</td>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($don['date_limite']))) ?></td>
                    <td><?= htmlspecialchars($don['agriculteur']) ?></td>
                    <?php if (!empty($positionFournie)) { ?>
                        <td>
                            <?php if (isset($don['distance_km']) && $don['distance_km'] !== null) { ?>
                                <?= htmlspecialchars(number_format((float) $don['distance_km'], 1, ',', ' ')) ?> km
                            <?php } else { ?>
                                <span class="tiret">—</span>
                            <?php } ?>
                        </td>
                    <?php } ?>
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
