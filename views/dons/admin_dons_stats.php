<link rel="stylesheet" href="public/css/dons.css?v=3">

<section class="module-dons">

<div class="card">
    <div class="dons-entete">
        <div>
            <h2>Statistiques anti-gaspillage</h2>
            <p class="intro">Suivi des quantités sauvées grâce aux demandes acceptées.</p>
        </div>
        <div class="dons-outils">
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons">Retour aux dons</a>
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons_export_csv&amp;type=dons">Export CSV Dons</a>
            <a class="btn btn-outline btn-sm" href="index.php?action=admin_dons_export_csv&amp;type=demandes">Export CSV Demandes</a>
            <a class="btn btn-primary btn-sm" href="index.php?action=admin_dons_export_pdf">Rapport PDF</a>
        </div>
    </div>

    <div class="stats-grille">
        <div class="stat-carte">
            <span class="stat-libelle">Quantité sauvée</span>
            <strong class="stat-valeur"><?= htmlspecialchars(number_format((float) $statsResume['kg_sauves'], 2, ',', ' ')) ?> kg</strong>
        </div>
        <div class="stat-carte">
            <span class="stat-libelle">Stock disponible</span>
            <strong class="stat-valeur"><?= htmlspecialchars(number_format((float) $statsResume['kg_disponibles'], 2, ',', ' ')) ?> kg</strong>
        </div>
        <div class="stat-carte">
            <span class="stat-libelle">Dons enregistrés</span>
            <strong class="stat-valeur"><?= htmlspecialchars((string) $statsResume['nb_dons']) ?></strong>
        </div>
        <div class="stat-carte">
            <span class="stat-libelle">Taux d'acceptation</span>
            <strong class="stat-valeur"><?= htmlspecialchars(number_format((float) $statsResume['taux_acceptation'], 1, ',', ' ')) ?> %</strong>
            <span class="stat-detail"><?= htmlspecialchars((string) $statsResume['nb_acceptees']) ?> acceptées / <?= htmlspecialchars((string) $statsResume['nb_demandes']) ?> demandes</span>
        </div>
    </div>
</div>

<div class="card">
    <h2>Quantités sauvées par produit</h2>
    <?php if (empty($statsParProduit)) { ?>
        <p>Aucune demande acceptée pour le moment.</p>
    <?php } else { ?>
        <?php $maxProduit = max(array_map(function ($ligne) { return (float) $ligne['kg_sauves']; }, $statsParProduit)); ?>
        <div class="stats-barres">
            <?php foreach ($statsParProduit as $ligne) { ?>
                <?php $largeur = $maxProduit > 0 ? round(((float) $ligne['kg_sauves'] / $maxProduit) * 100, 1) : 0; ?>
                <div class="barre-ligne">
                    <div class="barre-entete">
                        <span><?= htmlspecialchars(ucfirst($ligne['produit'])) ?></span>
                        <strong><?= htmlspecialchars(number_format((float) $ligne['kg_sauves'], 2, ',', ' ')) ?> kg (<?= htmlspecialchars((string) $ligne['nb_demandes']) ?>)</strong>
                    </div>
                    <div class="barre-piste">
                        <div class="barre-remplissage" style="width: <?= htmlspecialchars((string) $largeur) ?>%;"></div>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</div>

<div class="stats-deux-colonnes">
    <div class="card">
        <h2>Par agriculteur</h2>
        <?php if (empty($statsParAgriculteur)) { ?>
            <p>Aucune donnée disponible.</p>
        <?php } else { ?>
            <?php $maxAgri = max(array_map(function ($ligne) { return (float) $ligne['kg_sauves']; }, $statsParAgriculteur)); ?>
            <div class="stats-barres">
                <?php foreach ($statsParAgriculteur as $ligne) { ?>
                    <?php $largeur = $maxAgri > 0 ? round(((float) $ligne['kg_sauves'] / $maxAgri) * 100, 1) : 0; ?>
                    <div class="barre-ligne">
                        <div class="barre-entete">
                            <span><?= htmlspecialchars($ligne['agriculteur']) ?></span>
                            <strong><?= htmlspecialchars(number_format((float) $ligne['kg_sauves'], 2, ',', ' ')) ?> kg (<?= htmlspecialchars((string) $ligne['nb_demandes']) ?>)</strong>
                        </div>
                        <div class="barre-piste">
                            <div class="barre-remplissage" style="width: <?= htmlspecialchars((string) $largeur) ?>%;"></div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>

    <div class="card">
        <h2>Par association</h2>
        <?php if (empty($statsParAssociation)) { ?>
            <p>Aucune donnée disponible.</p>
        <?php } else { ?>
            <?php $maxAsso = max(array_map(function ($ligne) { return (float) $ligne['kg_sauves']; }, $statsParAssociation)); ?>
            <div class="stats-barres">
                <?php foreach ($statsParAssociation as $ligne) { ?>
                    <?php $largeur = $maxAsso > 0 ? round(((float) $ligne['kg_sauves'] / $maxAsso) * 100, 1) : 0; ?>
                    <div class="barre-ligne">
                        <div class="barre-entete">
                            <span><?= htmlspecialchars($ligne['association']) ?></span>
                            <strong><?= htmlspecialchars(number_format((float) $ligne['kg_sauves'], 2, ',', ' ')) ?> kg (<?= htmlspecialchars((string) $ligne['nb_demandes']) ?>)</strong>
                        </div>
                        <div class="barre-piste">
                            <div class="barre-remplissage barre-secondaire" style="width: <?= htmlspecialchars((string) $largeur) ?>%;"></div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>

</section>
