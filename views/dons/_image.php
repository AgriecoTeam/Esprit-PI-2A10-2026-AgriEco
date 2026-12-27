<?php if (!empty($don['image'])) { ?>
    <img class="vignette" src="public/uploads/<?= htmlspecialchars($don['image']) ?>"
         alt="<?= htmlspecialchars($don['produit']) ?>">
<?php } else { ?>
    <span class="sans-image">pas d'image</span>
<?php } ?>
