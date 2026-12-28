<?php
$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$url = BASE_URL . '/index.php?action=';
?>
<div class="container page-wrap">
    <div class="page-header">
        <div>
            <h1>My Farms</h1>
            <p class="text-muted">Manage your farms and their parcels.</p>
        </div>
        <?php if ($canWrite): ?>
            <a class="btn btn-primary btn-sm" href="<?= $url ?>exploitation_add">+ Add Farm</a>
        <?php endif; ?>
    </div>

    <?php if (!$canWrite): ?>
        <div class="alert alert-warning mb-3" role="alert">Your account is in read-only mode. Adding, editing and deleting are disabled.</div>
    <?php endif; ?>

    <?php if (!$farms): ?>
        <div class="card"><p class="text-muted mb-0">You have no farms yet.</p></div>
    <?php else: ?>
        <div class="grid grid-3">
            <?php foreach ($farms as $farm): ?>
                <article class="card">
                    <div class="card-header"><h2 class="card-title"><?= $esc($farm['adresse']) ?></h2></div>
                    <dl class="meta-list">
                        <dt>Total size</dt><dd><?= $esc($farm['taille_exp']) ?> ha</dd>
                        <dt>Parcels</dt><dd><?= $esc($farm['nombre_parc']) ?></dd>
                    </dl>
                    <div class="ae-actions-row">
                        <a class="btn btn-primary btn-sm" href="<?= $url ?>parcelle_list&amp;id_exp=<?= (int) $farm['id_exp'] ?>">View parcels</a>
                        <?php if ($canWrite): ?>
                            <a class="btn btn-outline btn-sm" href="<?= $url ?>exploitation_edit&amp;id=<?= (int) $farm['id_exp'] ?>">Edit</a>
                            <?php $kind = 'farm'; $rowId = (int) $farm['id_exp']; $name = $farm['adresse']; require __DIR__ . '/_delete.php'; ?>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
