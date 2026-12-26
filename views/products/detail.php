<?php

declare(strict_types=1);

/** @var ProductModel $product */
$pid = (int) $product->getId();
$inStock = $product->getQuantity() > 0;
$eco = strtolower($product->getEcoScore());
$imgFile = $product->getImage();
$csrfToken = (string) ($csrfToken ?? '');
$isLoggedIn = (bool) ($isLoggedIn ?? false);
$cartCount = (int) ($cartCount ?? 0);
$ecoRatingAvg = isset($ecoRatingAvg) && $ecoRatingAvg !== null ? round((float) $ecoRatingAvg, 1) : null;
$ecoRatingCount = (int) ($ecoRatingCount ?? 0);
$userEcoRating = isset($userEcoRating) && $userEcoRating !== null ? (int) $userEcoRating : 0;
$userEcoComment = (string) ($userEcoComment ?? '');
$ecoRatingErrors = $ecoRatingErrors ?? [];
$ecoRatingSuccess = (string) ($ecoRatingSuccess ?? '');
$ecoRatings = $ecoRatings ?? [];
?>
<section class="container section product-detail-page">
    <div class="page-header flex flex-between">
        <div>
            <a href="index.php?action=products&category_id=<?= (int) $product->getCategoryId() ?>" class="btn btn-outline btn-sm mb-2">
                &larr; Back to <?= htmlspecialchars((string) ($product->getCategoryName() ?? 'Category'), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <h1><?= htmlspecialchars($product->getLabel(), ENT_QUOTES, 'UTF-8') ?></h1>
        </div>
        <?php if ($cartCount > 0): ?>
            <span class="badge badge-write">Cart: <?= $cartCount ?> item(s)</span>
        <?php endif; ?>
    </div>

    <div class="card product-detail-card">
        <div class="grid grid-2" style="align-items: start; gap: 2rem;">
            <div class="product-detail-media">
                <?php if ($imgFile !== null): ?>
                    <img
                        src="<?= BASE_URL ?>/assets/ProdPics/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($product->getLabel(), ENT_QUOTES, 'UTF-8') ?>"
                    >
                <?php else: ?>
                    <span class="product-detail-emoji" aria-hidden="true">🌾</span>
                <?php endif; ?>
            </div>

            <div>
                <div class="flex mb-2">
                    <span class="badge badge-role-agriculteur">
                        <?= htmlspecialchars((string) ($product->getCategoryName() ?? 'Uncategorized'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="eco-badge eco-<?= htmlspecialchars($eco, ENT_QUOTES, 'UTF-8') ?>">
                        Éco <?= htmlspecialchars($product->getEcoScore(), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <span class="stock-pill <?= $inStock ? 'in-stock' : 'out-stock' ?>">
                        <?= $inStock ? 'In Stock (' . (int) $product->getQuantity() . ')' : 'Out of Stock' ?>
                    </span>
                </div>

                <div class="price-tag price-tag-lg mb-3">
                    <?= htmlspecialchars(number_format($product->getPrice(), 2), ENT_QUOTES, 'UTF-8') ?> TND
                </div>

                <p class="product-detail-desc">
                    <?= htmlspecialchars((string) ($product->getDescription() ?? 'No description provided for this item.'), ENT_QUOTES, 'UTF-8') ?>
                </p>

                <dl class="meta-list mb-3">
                    <dt>Seller</dt>
                    <dd><?= htmlspecialchars((string) ($product->getSellerUsername() ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Availability</dt>
                    <dd><?= $inStock ? (int) $product->getQuantity() . ' available' : 'Currently out of stock' ?></dd>
                    <dt>Eco Rating</dt>
                    <dd>
                        <?php if ($ecoRatingCount > 0 && $ecoRatingAvg !== null): ?>
                            <strong><?= htmlspecialchars(number_format($ecoRatingAvg, 1), ENT_QUOTES, 'UTF-8') ?> / 5</strong>
                            <span class="text-muted">(<?= $ecoRatingCount ?> rating<?= $ecoRatingCount > 1 ? 's' : '' ?>)</span>
                        <?php else: ?>
                            <span class="text-muted">No eco ratings yet</span>
                        <?php endif; ?>
                    </dd>
                </dl>

                <?php if (!$isLoggedIn): ?>
                    <div class="alert alert-warning mt-2">
                        You need to log in to add items to your cart or place a command.
                    </div>
                    <div class="flex mt-2">
                        <a href="index.php?action=login" class="btn btn-primary">Log In to Order</a>
                        <a href="index.php?action=register" class="btn btn-outline">Create Account</a>
                    </div>
                <?php elseif (!$inStock): ?>
                    <div class="alert alert-error mt-2">
                        This product is currently out of stock.
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label for="cmd_qty">Quantity</label>
                        <input
                            id="cmd_qty"
                            type="number"
                            name="quantity"
                            form="command-form"
                            min="1"
                            max="<?= (int) $product->getQuantity() ?>"
                            value="1"
                            class="form-control"
                            style="max-width: 140px;"
                        >
                    </div>

                    <div class="flex">
                        <form method="post" action="index.php?action=cart_add" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-outline">Add to Cart</button>
                        </form>

                        <form id="command-form" method="post" action="index.php?action=place_command" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                            <button type="submit" class="btn btn-primary">Place a Command</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card mt-3">
        <div class="flex flex-between mb-2">
            <h2 class="card-title mb-0">Eco Rating</h2>
            <?php if ($ecoRatingCount > 0 && $ecoRatingAvg !== null): ?>
                <span class="badge badge-write">
                    Avg: <?= htmlspecialchars(number_format($ecoRatingAvg, 1), ENT_QUOTES, 'UTF-8') ?>/5 (<?= $ecoRatingCount ?>)
                </span>
            <?php endif; ?>
        </div>

        <?php if ($ecoRatingSuccess !== ''): ?>
            <div class="alert alert-success mb-2"><?= htmlspecialchars($ecoRatingSuccess, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($ecoRatingErrors !== []): ?>
            <div class="alert alert-error mb-2">
                <ul>
                    <?php foreach ($ecoRatingErrors as $err): ?>
                        <li><?= htmlspecialchars((string) $err, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($isLoggedIn): ?>
            <form method="post" action="index.php?action=product_eco_rate" class="mb-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="product_id" value="<?= $pid ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="eco_rating">Your Eco Rating (1 to 5)</label>
                        <select id="eco_rating" name="eco_rating" class="form-control" required>
                            <?php for ($r = 5; $r >= 1; $r--): ?>
                                <option value="<?= $r ?>" <?= $userEcoRating === $r ? 'selected' : '' ?>>
                                    <?= $r ?> / 5
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group" style="flex: 2;">
                        <label for="eco_comment">Note on eco practices (optional)</label>
                        <input
                            id="eco_comment"
                            type="text"
                            name="eco_comment"
                            maxlength="500"
                            class="form-control"
                            placeholder="Local harvest, low packaging, clean farming..."
                            value="<?= htmlspecialchars($userEcoComment, ENT_QUOTES, 'UTF-8') ?>"
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">
                    <?= $userEcoRating > 0 ? 'Update Eco Rating' : 'Submit Eco Rating' ?>
                </button>
            </form>
        <?php else: ?>
            <p class="text-muted mb-3">
                <a href="index.php?action=login">Log in</a> to submit an eco rating for this product.
            </p>
        <?php endif; ?>

        <?php if ($ecoRatings !== []): ?>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Rating</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ecoRatings as $entry): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars((string) ($entry['username'] ?? 'User'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= (int) ($entry['rating'] ?? 0) ?> / 5</td>
                                <td><?= htmlspecialchars((string) ($entry['comment'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>