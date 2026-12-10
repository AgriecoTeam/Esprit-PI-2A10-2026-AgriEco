<?php
$esc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$produits = $produits ?? [];
$declarations = $declarations ?? [];
$parcelles = $parcelles ?? [];
?>
<section class="container section">
    <div class="flex flex-between mb-3">
        <div>
            <h1 class="mb-0">Produits chimiques &amp; Score Éco</h1>
            <p class="text-muted mb-0">
                Déclarez les intrants chimiques utilisés sur vos cultures. L'administrateur calcule votre score Éco et met en avant les meilleures notes (A, B...).
            </p>
        </div>
        <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=vitrine_eco">Voir le classement Éco</a>
    </div>

    <article class="card mb-3">
        <h2>Nouvelle déclaration chimique</h2>
        <form id="declaration-form" method="post" enctype="multipart/form-data" action="<?= BASE_URL ?>/index.php?action=declaration_create" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">

            <?php if (!empty($parcelles)): ?>
                <div class="form-group">
                    <label for="parcelle_id_select">Sélectionner une parcelle existante (optionnel)</label>
                    <select id="parcelle_id_select" name="parcelle_id" class="form-control">
                        <option value="">-- Saisie manuelle ou choisir une parcelle --</option>
                        <?php foreach ($parcelles as $parc): ?>
                            <?php $label = 'Parcelle #' . (int) $parc['id_parc'] . ' (' . $parc['content_parc'] . ')'; ?>
                            <option
                                value="<?= (int) $parc['id_parc'] ?>"
                                data-label="<?= $esc($label) ?>"
                                data-surface="<?= $esc($parc['taille_parc']) ?>"
                            >
                                <?= $esc($label) ?> — <?= $esc($parc['taille_parc']) ?> ha
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="parcelle_id" value="">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="nom_produit_agricole">Aliment / Récolte concernée</label>
                    <input type="text" id="nom_produit_agricole" name="nom_produit_agricole" class="form-control" maxlength="120" placeholder="Ex: Tomates bio, Olives, Fraises" required>
                </div>
                <div class="form-group">
                    <label for="parcelle_libelle">Parcelle (nom ou référence)</label>
                    <input type="text" id="parcelle_libelle" name="parcelle_libelle" class="form-control" maxlength="150" placeholder="Ex: Parcelle Nord - Serre 1" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="surface_ha">Surface cultivée (hectares)</label>
                    <input type="number" id="surface_ha" name="surface_ha" class="form-control" min="0.001" step="0.001" placeholder="Ex: 1.500" required>
                </div>
                <div class="form-group">
                    <label for="date_declaration">Date d'application / déclaration</label>
                    <input type="date" id="date_declaration" name="date_declaration" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                </div>
            </div>

            <h3>Produits chimiques appliqués</h3>
            <div id="chemical-lines">
                <div class="chemical-line form-row mb-2" style="align-items:flex-end;">
                    <div class="form-group mb-0">
                        <label>Produit chimique</label>
                        <select name="produit_id[]" class="form-control" required>
                            <option value="">-- Choisir un produit --</option>
                            <?php foreach ($produits as $p): ?>
                                <option value="<?= (int) $p['id'] ?>">
                                    <?= $esc($p['nom']) ?> [<?= $esc($p['type']) ?>] (<?= $esc($p['unite']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label>Quantité utilisée</label>
                        <input type="number" name="quantite[]" class="form-control" min="0.001" step="0.001" placeholder="Ex: 2.5" required>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline remove-chemical" style="display:none;">Retirer</button>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <button type="button" class="btn btn-outline" id="add-chemical">+ Ajouter un autre produit</button>
            </div>

            <div class="form-group">
                <label for="justificatif">Justificatif (PDF, JPG ou PNG — 2 Mo max, optionnel)</label>
                <input type="file" id="justificatif" name="justificatif" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
            </div>

            <button type="submit" class="btn btn-primary">Envoyer au Back Office pour évaluation</button>
        </form>
    </article>

    <article class="card">
        <h2>Mes déclarations (triées par meilleure note Éco)</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Aliment / Récolte</th>
                        <th>Parcelle</th>
                        <th>Surface</th>
                        <th>Produits utilisés</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Score</th>
                        <th>Note Éco</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($declarations as $d): ?>
                        <tr>
                            <td><strong><?= $esc($d['nom_produit_agricole'] ?? 'Production') ?></strong></td>
                            <td><?= $esc($d['parcelle_libelle']) ?></td>
                            <td><?= $esc($d['surface_ha']) ?> ha</td>
                            <td><?= $esc($d['details_produits'] ?? ($d['nb_produits'] . ' produit(s)')) ?></td>
                            <td><?= $esc($d['date_declaration']) ?></td>
                            <td>
                                <?php if ($d['statut'] === 'valide'): ?>
                                    <span class="badge badge-write">Validé</span>
                                <?php elseif ($d['statut'] === 'refuse'): ?>
                                    <span class="badge badge-readonly">Refusé</span>
                                    <?php if (!empty($d['motif_refus'])): ?>
                                        <br><small class="text-muted"><?= $esc($d['motif_refus']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge">En attente</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $d['score'] !== null ? $esc($d['score']) : '—' ?></td>
                            <td>
                                <?php if (!empty($d['note_eco'])): ?>
                                    <span class="badge badge-role-agriculteur">Note <?= $esc($d['note_eco']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted">En cours</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d['statut'] === 'en_attente'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/index.php?action=declaration_delete" onsubmit="return confirm('Annuler cette déclaration en attente ?');">
                                        <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                                        <button type="submit" class="btn btn-outline">Annuler</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($declarations)): ?>
                        <tr><td colspan="9">Aucune déclaration chimique enregistrée pour le moment.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>
<script src="<?= BASE_URL ?>/assets/js/module4.js" defer></script>
