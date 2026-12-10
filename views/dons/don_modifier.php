<link rel="stylesheet" href="public/css/dons.css">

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

        <div class="actions">
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            <a class="btn btn-outline" href="index.php?action=don_suivi">Annuler</a>
        </div>
    </form>
</div>

</section>

<script src="public/js/validation.js"></script>
