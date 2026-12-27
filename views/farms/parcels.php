<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$url = BASE_URL . '/index.php?action=';
?>
<div class="container page-wrap">
    <div class="page-header">
        <div>
            <h1>My Parcels</h1>
            <p class="text-muted"><?= $esc($farm['adresse']) ?>: <?= $esc($summary['taille_utilisee']) ?> of <?= $esc($farm['taille_exp']) ?> ha used, <?= $esc($summary['taille_restante']) ?> ha free.</p>
        </div>
        <div class="flex">
            <a class="btn btn-outline btn-sm" href="<?= $url ?>exploitation_list">Back to farms</a>
            <?php if ($canWrite): ?>
                <a class="btn btn-primary btn-sm" href="<?= $url ?>parcelle_add&amp;id_exp=<?= (int) $farm['id_exp'] ?>">+ Add Parcel</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$parcels): ?>
        <div class="card"><p class="text-muted mb-0">This farm has no parcels yet.</p></div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($parcels as $parcel): ?>
                <article class="card">
                    <div class="card-header"><h2 class="card-title"><?= $esc($parcel['content_parc']) ?></h2></div>
                    <dl class="meta-list">
                        <dt>Size</dt><dd><?= $esc($parcel['taille_parc']) ?> ha</dd>
                        <?php if (!empty($parcel['rating_parc'])): ?><dt>Rating</dt><dd><?= $esc($parcel['rating_parc']) ?></dd><?php endif; ?>
                    </dl>
                    <?php if ($canWrite): ?>
                        <div class="ae-actions-row">
                            <a class="btn btn-outline btn-sm" href="<?= $url ?>parcelle_edit&amp;id=<?= (int) $parcel['id_parc'] ?>">Edit</a>
                            <?php $kind = 'parcel'; $rowId = (int) $parcel['id_parc']; $name = $parcel['content_parc']; require __DIR__ . '/_delete.php'; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
