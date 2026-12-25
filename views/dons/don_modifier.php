<link rel="stylesheet" href="public/libs/leaflet/leaflet.css">
<link rel="stylesheet" href="public/css/dons.css?v=3">

<section class="container section module-dons">

<div class="card">
    <h2>Modifier mon don</h2>
    <p class="intro">Corrigez le produit, le stock, la date limite ou la photo.</p>


    <form method="post" action="index.php?action=don_modifier&amp;id=<?= htmlspecialchars($id) ?>" class="js-validate" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-grid">
            <div>
                <label for="produit">Produit</label>
                <input type="text" class="form-control" id="produit" name="produit"
                       data-label="Le produit" data-validate="requis|longueur:2:100|lettres"
                       value="<?= htmlspecialchars($old['produit'] ?? '') ?>">
                <?php if (isset($erreurs['produit'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['produit']) ?></div>
                <?php } ?>
            </div>

            <div>
                <label for="quantite_kg">Quantité (kg)</label>
                <input type="text" class="form-control" id="quantite_kg" name="quantite_kg"
                       data-label="La quantité" data-validate="requis|nombrePositif"
                       value="<?= htmlspecialchars($old['quantite_kg'] ?? '') ?>">
                <?php if (isset($erreurs['quantite_kg'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['quantite_kg']) ?></div>
                <?php } ?>
            </div>

            <div>
                <label for="date_limite">Date limite</label>
                <input type="date" class="form-control" id="date_limite" name="date_limite"
                       data-label="La date limite" data-validate="requis|date|dateNonPassee"
                       value="<?= htmlspecialchars($old['date_limite'] ?? '') ?>">
                <?php if (isset($erreurs['date_limite'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['date_limite']) ?></div>
                <?php } ?>
            </div>

            <div>
                <label for="image">Nouvelle photo (facultatif)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png"
                       data-label="L'image" data-validate="fichier:2">
                <div class="aide">JPG ou PNG, 2 Mo maximum. Laissez vide pour garder l'image actuelle.</div>
                <?php if (!empty($don['image'])) { ?>
                    <div class="apercu"><?php require __DIR__ . '/_image.php'; ?></div>
                <?php } ?>
                <?php if (isset($erreurs['image'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['image']) ?></div>
                <?php } ?>
            </div>
        </div>

        <div class="bloc-carte-saisie">
            <div class="carte-entete">
                <div>
                    <label>Localisation du don (facultatif)</label>
                    <div id="etat-position" class="aide">
                        <?php if (isset($old['latitude'], $old['longitude']) && $old['latitude'] !== '' && $old['latitude'] !== null && $old['longitude'] !== '' && $old['longitude'] !== null) { ?>
                            Position enregistrée : <?= htmlspecialchars((string) $old['latitude']) ?>, <?= htmlspecialchars((string) $old['longitude']) ?>
                        <?php } else { ?>
                            Aucune position choisie (cliquez sur la carte pour placer votre point).
                        <?php } ?>
                    </div>
                </div>
                <button type="button" id="effacer-position" class="btn btn-outline btn-sm">Effacer la position</button>
            </div>
            <input type="hidden" id="latitude" name="latitude" value="<?= htmlspecialchars((string) ($old['latitude'] ?? '')) ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?= htmlspecialchars((string) ($old['longitude'] ?? '')) ?>">
            <div id="carte-saisie-don" class="carte-don"></div>
            <?php if (isset($erreurs['coordonnees'])) { ?>
                <div class="invalid-feedback"><?= htmlspecialchars($erreurs['coordonnees']) ?></div>
            <?php } ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            <a class="btn btn-outline" href="index.php?action=don_suivi">Annuler</a>
        </div>
    </form>
</div>

</section>
