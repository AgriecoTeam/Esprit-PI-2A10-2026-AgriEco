<?php
$esc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$produits = $produits ?? [];
$declarations = $declarations ?? [];
$editProduct = $editProduct ?? null;
?>
<div class="flex flex-between mb-3">
    <div>
        <h1 class="mb-0">Produits chimiques &amp; Calcul Score Éco</h1>
        <p class="text-muted mb-0">
            Gérez le catalogue des coefficients de toxicité et évaluez les déclarations des agriculteurs (Formule : &Sigma;(quantité &times; coef) / surface_ha).
        </p>
    </div>
</div>

<article class="card mb-3">
    <h2><?= $editProduct ? 'Modifier un produit chimique' : 'Ajouter un produit chimique au catalogue' ?></h2>
    <form id="produit-chimique-form" method="post" action="<?= BASE_URL ?>/index.php?action=admin_produit_chimique_save" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
        <?php if ($editProduct): ?>
            <input type="hidden" name="id" value="<?= (int) $editProduct['id'] ?>">
        <?php endif; ?>

        <div class="form-row">
            <div class="form-group">
                <label for="nom">Nom du produit chimique</label>
                <input type="text" id="nom" name="nom" class="form-control" maxlength="100" value="<?= $esc($editProduct['nom'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="type">Catégorie</label>
                <select id="type" name="type" class="form-control">
                    <?php foreach (['engrais', 'pesticide', 'fongicide', 'herbicide', 'insecticide', 'autre'] as $t): ?>
                        <option value="<?= $t ?>"<?= ($editProduct['type'] ?? '') === $t ? ' selected' : '' ?>><?= ucfirst($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="coefficient_toxicite">Coefficient de toxicité</label>
                <input type="number" id="coefficient_toxicite" name="coefficient_toxicite" class="form-control" min="0" step="0.001" value="<?= $esc($editProduct['coefficient_toxicite'] ?? '1.000') ?>" required>
            </div>
            <div class="form-group">
                <label for="unite">Unité</label>
                <select id="unite" name="unite" class="form-control">
                    <?php foreach (['kg', 'g', 'L', 'mL', 'unite'] as $u): ?>
                        <option value="<?= $u ?>"<?= ($editProduct['unite'] ?? '') === $u ? ' selected' : '' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="display:flex;align-items:center;padding-top:1.5rem;">
                <label>
                    <input type="checkbox" name="actif" <?= !$editProduct || (int) $editProduct['actif'] === 1 ? 'checked' : '' ?>>
                    Produit actif dans le Front Office
                </label>
            </div>
        </div>

        <div class="flex">
            <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Mettre à jour' : 'Ajouter au catalogue' ?></button>
            <?php if ($editProduct): ?>
                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=admin_produits_chimiques">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</article>

<article class="card mb-3">
    <h2>Catalogue des produits chimiques</h2>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Coefficient</th>
                    <th>Unité</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produits as $p): ?>
                    <tr>
                        <td><strong><?= $esc($p['nom']) ?></strong></td>
                        <td><?= $esc($p['type']) ?></td>
                        <td><?= $esc($p['coefficient_toxicite']) ?></td>
                        <td><?= $esc($p['unite']) ?></td>
                        <td><?= (int) $p['actif'] === 1 ? '<span class="badge badge-write">Actif</span>' : '<span class="badge badge-readonly">Inactif</span>' ?></td>
                        <td class="flex">
                            <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=admin_produits_chimiques&edit_prod=<?= (int) $p['id'] ?>">Modifier</a>
                            <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_produit_chimique_delete" onsubmit="return confirm('Supprimer ce produit chimique ?');">
                                <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="btn btn-outline">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($produits)): ?>
                    <tr><td colspan="6">Aucun produit chimique enregistré.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</article>

<article class="card">
    <h2>Déclarations des agriculteurs à évaluer</h2>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Agriculteur</th>
                    <th>Aliment</th>
                    <th>Parcelle</th>
                    <th>Surface</th>
                    <th>Détails produits</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Score / Note</th>
                    <th>Validation Admin</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($declarations as $d): ?>
                    <tr>
                        <td><?= $esc($d['agriculteur']) ?></td>
                        <td><strong><?= $esc($d['nom_produit_agricole'] ?? 'Production') ?></strong></td>
                        <td><?= $esc($d['parcelle_libelle']) ?></td>
                        <td><?= $esc($d['surface_ha']) ?> ha</td>
                        <td><?= $esc($d['details_produits'] ?? ($d['nb_produits'] . ' produit(s)')) ?></td>
                        <td><?= $esc($d['date_declaration']) ?></td>
                        <td><?= $esc($d['statut']) ?></td>
                        <td>
                            <?= $d['score'] !== null ? $esc($d['score']) : '—' ?> /
                            <strong><?= $esc($d['note_eco'] ?? '—') ?></strong>
                        </td>
                        <td>
                            <div class="flex">
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_score_calculate">
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                    <button type="submit" class="btn btn-primary">Calculer &amp; Publier</button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=admin_score_refuse">
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                    <input type="hidden" name="motif_refus" value="Justificatif ou doses non conformes.">
                                    <button type="submit" class="btn btn-outline">Refuser</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($declarations)): ?>
                    <tr><td colspan="9">Aucune déclaration reçue.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</article>
<script src="<?= BASE_URL ?>/assets/js/module4.js" defer></script>
