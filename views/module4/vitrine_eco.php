<?php
$esc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$declarations = $declarations ?? [];
?>
<section class="container section">
    <div class="mb-3">
        <h1 class="mb-0">Vitrine Éco — Produits classés par impact environnemental</h1>
        <p class="text-muted mb-0">
            Les productions ayant obtenu les meilleures notes Éco (A, B...) sont mises sur le devant de la scène.
        </p>
    </div>

    <?php if (empty($declarations)): ?>
        <article class="card">
            <p class="mb-0">Aucune évaluation Éco validée n'est encore publiée.</p>
        </article>
    <?php else: ?>
        <div class="grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.25rem;">
            <?php foreach ($declarations as $index => $d): ?>
                <?php $note = (string) ($d['note_eco'] ?? 'E'); ?>
                <article class="card">
                    <div class="flex flex-between mb-2">
                        <span class="badge badge-role-agriculteur">Note Éco : <?= $esc($note) ?></span>
                        <?php if ($index === 0 || $note === 'A'): ?>
                            <span class="badge badge-write">Mis en avant</span>
                        <?php endif; ?>
                    </div>
                    <h3 class="mb-1"><?= $esc($d['nom_produit_agricole'] ?? 'Production agricole') ?></h3>
                    <p class="text-muted mb-2">Producteur : <strong><?= $esc($d['agriculteur']) ?></strong></p>
                    <p class="mb-1"><strong>Parcelle :</strong> <?= $esc($d['parcelle_libelle']) ?> (<?= $esc($d['surface_ha']) ?> ha)</p>
                    <p class="mb-1"><strong>Score de toxicité :</strong> <?= $esc($d['score']) ?> / ha</p>
                    <p class="text-muted mb-0"><small>Évalué le <?= $esc($d['date_declaration']) ?></small></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
