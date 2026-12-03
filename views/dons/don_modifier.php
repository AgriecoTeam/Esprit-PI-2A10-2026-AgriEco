<?php ob_start(); ?>

<div class="card">
    <h2>Modifier mon don</h2>

    <?php require __DIR__ . '/_message.php'; ?>

    <form method="post" action="index.php?action=don_modifier&amp;id=<?= htmlspecialchars($id) ?>" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <label for="produit">Produit</label>
        <input type="text" id="produit" name="produit"
               data-label="Le produit" data-validate="requis|longueur:2:100|lettres"
               value="<?= htmlspecialchars($old['produit'] ?? '') ?>">
        <?php if (isset($erreurs['produit'])) { ?>
            <div class="invalid-feedback" style="display:block"><?= htmlspecialchars($erreurs['produit']) ?></div>
        <?php } ?>

        <label for="quantite_kg">Quantité (kg)</label>
        <input type="text" id="quantite_kg" name="quantite_kg"
               data-label="La quantité" data-validate="requis|nombrePositif"
               value="<?= htmlspecialchars($old['quantite_kg'] ?? '') ?>">
        <?php if (isset($erreurs['quantite_kg'])) { ?>
            <div class="invalid-feedback" style="display:block"><?= htmlspecialchars($erreurs['quantite_kg']) ?></div>
        <?php } ?>

        <label for="date_limite">Date limite (AAAA-MM-JJ)</label>
        <input type="text" id="date_limite" name="date_limite"
               data-label="La date limite" data-validate="requis|date|dateNonPassee"
               value="<?= htmlspecialchars($old['date_limite'] ?? '') ?>">
        <?php if (isset($erreurs['date_limite'])) { ?>
            <div class="invalid-feedback" style="display:block"><?= htmlspecialchars($erreurs['date_limite']) ?></div>
        <?php } ?>

        <button type="submit">Enregistrer les modifications</button>
    </form>
</div>

<script src="public/js/validation.js"></script>

<?php
$content = ob_get_clean();
$title = 'Modifier mon don';
require __DIR__ . '/../layout.php';
