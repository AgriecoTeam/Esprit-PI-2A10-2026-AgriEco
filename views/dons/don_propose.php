<?php ob_start(); ?>
<link rel="stylesheet" href="public/css/dons.css">

<div class="card">
    <h2>Proposer un don</h2>
    <p class="intro">Un invendu encore bon : indiquez le produit, le stock et la date limite.</p>

    <?php require __DIR__ . '/_message.php'; ?>

    <form method="post" action="index.php?action=don_propose" class="js-validate" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-grid">
            <div>
                <label for="produit">Produit</label>
                <input type="text" id="produit" name="produit"
                       data-label="Le produit" data-validate="requis|longueur:2:100|lettres"
                       value="<?= htmlspecialchars($old['produit'] ?? '') ?>">
                <?php if (isset($erreurs['produit'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['produit']) ?></div>
                <?php } ?>
            </div>

            <div>
                <label for="quantite_kg">Quantité (kg)</label>
                <input type="text" id="quantite_kg" name="quantite_kg"
                       data-label="La quantité" data-validate="requis|nombrePositif"
                       value="<?= htmlspecialchars($old['quantite_kg'] ?? '') ?>">
                <?php if (isset($erreurs['quantite_kg'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['quantite_kg']) ?></div>
                <?php } ?>
            </div>

            <div>
                <label for="date_limite">Date limite</label>
                <input type="date" id="date_limite" name="date_limite"
                       data-label="La date limite" data-validate="requis|date|dateNonPassee"
                       value="<?= htmlspecialchars($old['date_limite'] ?? '') ?>">
                <?php if (isset($erreurs['date_limite'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['date_limite']) ?></div>
                <?php } ?>
            </div>

            <div>
                <label for="image">Photo du produit (facultatif)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png"
                       data-label="L'image" data-validate="fichier:2">
                <div class="aide">JPG ou PNG, 2 Mo maximum.</div>
                <?php if (isset($erreurs['image'])) { ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($erreurs['image']) ?></div>
                <?php } ?>
            </div>
        </div>

        <div class="actions">
            <button type="submit">Proposer le don</button>
            <a class="lien-retour" href="index.php?action=don_suivi">Voir mes dons</a>
        </div>
    </form>
</div>

<script src="public/js/validation.js"></script>

<?php
$content = ob_get_clean();
$title = 'Proposer un don';
require __DIR__ . '/../layout.php';
