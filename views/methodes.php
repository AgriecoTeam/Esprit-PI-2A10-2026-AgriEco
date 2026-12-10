<?php
$esc = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$admin = (bool) ($admin ?? false);
$edit = $edit ?? null;
$methodes = $methodes ?? [];
$parcelles = $parcelles ?? [];
$saveAction = $admin ? 'admin_traitement_save' : 'traitement_save';
$listAction = $admin ? 'admin_traitements' : 'traitement_list';
$deleteAction = $admin ? 'admin_traitement_delete' : 'traitement_delete';
?>
<div class="<?= $admin ? '' : 'container section' ?>">
    <div class="flex flex-between mb-3">
        <div>
            <h1 class="mb-0"><?= $admin ? 'Gestion des méthodes de culture (Back Office)' : 'Mes méthodes de culture (Traitement Produit)' ?></h1>
            <p class="text-muted mb-0">
                Définissez les pratiques culturales par parcelle : fréquence d'arrosage, durée de développement et période de croissance.
            </p>
        </div>
    </div>

    <article class="card mb-3">
        <h2><?= $edit ? 'Modifier une méthode de culture' : 'Ajouter une méthode de culture' ?></h2>
        <form id="methode-form" method="post" action="<?= BASE_URL ?>/index.php?action=<?= $saveAction ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
            <?php endif; ?>

            <?php if ($admin): ?>
                <div class="form-group">
                    <label for="id_agriculteur">ID Agriculteur propriétaire</label>
                    <input type="number" id="id_agriculteur" min="1" name="id_agriculteur" class="form-control" required value="<?= $esc($edit['id_agriculteur'] ?? '') ?>">
                </div>
            <?php endif; ?>

            <?php if (!empty($parcelles)): ?>
                <div class="form-group">
                    <label for="parcelle_id_select">Associer à une parcelle du module Parcelles (Leith)</label>
                    <select id="parcelle_id_select" name="parcelle_id" class="form-control">
                        <option value="">-- Choisir une parcelle existante (optionnel) --</option>
                        <?php foreach ($parcelles as $parc): ?>
                            <?php $label = 'Parcelle #' . (int) $parc['id_parc'] . ' (' . $parc['content_parc'] . ' - ' . $parc['taille_parc'] . ' ha)'; ?>
                            <option
                                value="<?= (int) $parc['id_parc'] ?>"
                                data-label="<?= $esc($label) ?>"
                                <?= (isset($edit['parcelle_id']) && (int) $edit['parcelle_id'] === (int) $parc['id_parc']) ? ' selected' : '' ?>
                            >
                                <?= $esc($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <input type="hidden" name="parcelle_id" value="<?= $esc($edit['parcelle_id'] ?? '') ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="parcelle_libelle">Parcelle concernée (nom ou référence)</label>
                    <input type="text" id="parcelle_libelle" name="parcelle_libelle" class="form-control" maxlength="150" required value="<?= $esc($edit['parcelle_libelle'] ?? '') ?>" placeholder="Ex: Parcelle A - Verger">
                </div>
                <div class="form-group">
                    <label for="nom_methode">Nom de la méthode / culture</label>
                    <input type="text" id="nom_methode" name="nom_methode" class="form-control" maxlength="120" required value="<?= $esc($edit['nom_methode'] ?? '') ?>" placeholder="Ex: Irrigation goutte-à-goutte Tomates">
                </div>
            </div>

            <div class="form-group">
                <label for="description">Description détaillée des soins</label>
                <textarea id="description" name="description" class="form-control" rows="3" placeholder="Ex: Taille des gourmands, paillage organique..."><?= $esc($edit['description'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="frequence_arrosage">Fréquence d'arrosage</label>
                    <input type="text" id="frequence_arrosage" name="frequence_arrosage" class="form-control" maxlength="120" value="<?= $esc($edit['frequence_arrosage'] ?? '') ?>" placeholder="Ex: 2 fois par jour (matin et soir)">
                </div>
                <div class="form-group">
                    <label for="duree_developpement_jours">Durée de développement (jours)</label>
                    <input type="number" id="duree_developpement_jours" min="1" max="3650" name="duree_developpement_jours" class="form-control" value="<?= $esc($edit['duree_developpement_jours'] ?? '') ?>" placeholder="Ex: 75">
                </div>
                <div class="form-group">
                    <label for="periode_culture">Période de développement</label>
                    <input type="text" id="periode_culture" name="periode_culture" class="form-control" maxlength="120" value="<?= $esc($edit['periode_culture'] ?? '') ?>" placeholder="Ex: Mars - Juin (Printemps)">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="date_debut">Date de début</label>
                    <input type="date" id="date_debut" name="date_debut" class="form-control" value="<?= $esc($edit['date_debut'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="date_fin">Date de fin prévue</label>
                    <input type="date" id="date_fin" name="date_fin" class="form-control" value="<?= $esc($edit['date_fin'] ?? '') ?>">
                </div>
            </div>

            <div class="flex">
                <button class="btn btn-primary" type="submit"><?= $edit ? 'Enregistrer les modifications' : 'Ajouter la méthode' ?></button>
                <?php if ($edit): ?>
                    <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=<?= $listAction ?>">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </article>

    <article class="card">
        <h2>Liste des méthodes enregistrées</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Parcelle</th>
                        <th>Méthode</th>
                        <th>Arrosage</th>
                        <th>Durée (j)</th>
                        <th>Période</th>
                        <?php if ($admin): ?><th>Agriculteur</th><?php endif; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($methodes as $m): ?>
                        <tr>
                            <td>
                                <strong><?= $esc($m['parcelle_libelle']) ?></strong>
                                <?php if (!empty($m['parcelle_id'])): ?>
                                    <br><small class="text-muted">ID Parcelle: #<?= (int) $m['parcelle_id'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= $esc($m['nom_methode']) ?></strong>
                                <?php if (!empty($m['description'])): ?>
                                    <br><small class="text-muted"><?= $esc($m['description']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $esc($m['frequence_arrosage'] ?: '—') ?></td>
                            <td><?= $m['duree_developpement_jours'] !== null ? (int) $m['duree_developpement_jours'] . ' j' : '—' ?></td>
                            <td><?= $esc($m['periode_culture'] ?: '—') ?></td>
                            <?php if ($admin): ?>
                                <td><?= $esc($m['agriculteur']) ?> (ID <?= (int) $m['id_agriculteur'] ?>)</td>
                            <?php endif; ?>
                            <td class="flex">
                                <a class="btn btn-outline" href="<?= BASE_URL ?>/index.php?action=<?= $listAction ?>&edit=<?= (int) $m['id'] ?>">Modifier</a>
                                <form method="post" action="<?= BASE_URL ?>/index.php?action=<?= $deleteAction ?>" onsubmit="return confirm('Supprimer cette méthode de culture ?');">
                                    <input type="hidden" name="csrf_token" value="<?= $esc($csrfToken ?? '') ?>">
                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <button type="submit" class="btn btn-outline">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($methodes)): ?>
                        <tr><td colspan="<?= $admin ? 7 : 6 ?>">Aucune méthode enregistrée.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</div>
<script src="<?= BASE_URL ?>/assets/js/module4.js" defer></script>
