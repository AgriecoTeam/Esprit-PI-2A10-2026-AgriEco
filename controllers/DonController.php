<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/NonVenduModel.php';
require_once __DIR__ . '/../models/DemandeModel.php';
require_once __DIR__ . '/../core/Validator.php';

class DonController
{
    // 1. Tous les dons, avec le nom de l'agriculteur (jointure)
    public function listeNonVendus()
    {
        $sql = "SELECT non_vendu.*, users.name AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                ORDER BY non_vendu.created_at DESC";
        $db = Database::getInstance()->getConnection();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 2. Un seul don
    public function getNonVendu($id)
    {
        $sql = "SELECT * FROM non_vendu WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id]);
            return $req->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 3. Ajouter un don
    public function addNonVendu($nonVendu)
    {
        $sql = "INSERT INTO non_vendu (produit, quantite_kg, date_limite, statut, id_agriculteur, image)
                VALUES (:produit, :quantite_kg, :date_limite, :statut, :id_agriculteur, :image)";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'produit' => $nonVendu->getProduit(),
                'quantite_kg' => $nonVendu->getQuantiteKg(),
                'date_limite' => $nonVendu->getDateLimite(),
                'statut' => $nonVendu->getStatut(),
                'id_agriculteur' => $nonVendu->getIdAgriculteur(),
                'image' => $nonVendu->getImage()
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 4. Modifier un don
    public function updateNonVendu($nonVendu, $id)
    {
        $sql = "UPDATE non_vendu
                SET produit = :produit, quantite_kg = :quantite_kg,
                    date_limite = :date_limite, statut = :statut, image = :image
                WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'produit' => $nonVendu->getProduit(),
                'quantite_kg' => $nonVendu->getQuantiteKg(),
                'date_limite' => $nonVendu->getDateLimite(),
                'statut' => $nonVendu->getStatut(),
                'image' => $nonVendu->getImage(),
                'id' => $id
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 5. Supprimer un don (ses demandes partent avec : ON DELETE CASCADE)
    public function deleteNonVendu($id)
    {
        $sql = "DELETE FROM non_vendu WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 6. Toutes les demandes, avec le produit et l'association (double jointure)
    public function listeDemandes()
    {
        $sql = "SELECT demande.*, non_vendu.produit, users.name AS association
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON demande.id_association = users.id
                ORDER BY demande.date_demande DESC";
        $db = Database::getInstance()->getConnection();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 7. Ajouter une demande
    public function addDemande($demande)
    {
        $sql = "INSERT INTO demande (quantite_kg, statut, id_non_vendu, id_association)
                VALUES (:quantite_kg, :statut, :id_non_vendu, :id_association)";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'quantite_kg' => $demande->getQuantiteKg(),
                'statut' => $demande->getStatut(),
                'id_non_vendu' => $demande->getIdNonVendu(),
                'id_association' => $demande->getIdAssociation()
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 8. Supprimer une demande
    public function deleteDemande($id)
    {
        $sql = "DELETE FROM demande WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 9. Contrôle du formulaire « Proposer un don » (côté serveur)
    public function validerNonVendu($donnees)
    {
        $v = new Validator($donnees);
        $v->requis('produit', 'Le produit')
          ->longueur('produit', 2, 100, 'Le produit')
          ->lettres('produit', 'Le produit');
        $v->requis('quantite_kg', 'La quantité')
          ->nombrePositif('quantite_kg', 'La quantité');
        $v->requis('date_limite', 'La date limite')
          ->date('date_limite', 'La date limite')
          ->dateNonPassee('date_limite', 'La date limite');
        return $v->getErreurs();
    }

    // ---------------------------------------------------------------- Règles métier

    // 10. Dons visibles par les associations : disponibles et avec du stock
    public function listeDonsDisponibles()
    {
        $sql = "SELECT non_vendu.*, users.name AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE non_vendu.statut = 'disponible' AND non_vendu.quantite_kg > 0
                  AND non_vendu.date_limite >= CURDATE()
                ORDER BY non_vendu.date_limite ASC";
        $db = Database::getInstance()->getConnection();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 11. Les dons d'un agriculteur
    public function listeDonsAgriculteur($idAgriculteur)
    {
        $sql = "SELECT * FROM non_vendu WHERE id_agriculteur = :id ORDER BY created_at DESC";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $idAgriculteur]);
            return $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 12. Les demandes reçues sur les dons d'un agriculteur (double jointure + WHERE)
    public function listeDemandesRecues($idAgriculteur)
    {
        $sql = "SELECT demande.*, non_vendu.produit, users.name AS association
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON demande.id_association = users.id
                WHERE non_vendu.id_agriculteur = :id
                ORDER BY demande.date_demande DESC";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $idAgriculteur]);
            return $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 13. Une seule demande
    public function getDemande($id)
    {
        $sql = "SELECT * FROM demande WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id]);
            return $req->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 14. Règle : pas deux demandes en attente de la même association sur le même don
    public function aDejaUneDemandeEnAttente($idNonVendu, $idAssociation)
    {
        $sql = "SELECT COUNT(*) FROM demande
                WHERE id_non_vendu = :don AND id_association = :asso
                AND statut = 'en_attente'";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['don' => $idNonVendu, 'asso' => $idAssociation]);
            return $req->fetchColumn() > 0;
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 15. Contrôle d'une demande : quantité valide, don disponible, pas plus que le stock
    public function validerDemande($donnees, $don)
    {
        $v = new Validator($donnees);
        $v->requis('quantite_kg', 'La quantité')
          ->nombrePositif('quantite_kg', 'La quantité');
        $erreurs = $v->getErreurs();

        if (!$don || $don['statut'] !== 'disponible'
            || $don['date_limite'] < date('Y-m-d')) {
            $erreurs['id_non_vendu'] = "Ce don n'est plus disponible.";
        } elseif (!isset($erreurs['quantite_kg'])) {
            $quantite = (float) str_replace(',', '.', $donnees['quantite_kg']);
            if ($quantite > (float) $don['quantite_kg']) {
                $erreurs['quantite_kg'] = 'La quantité demandée dépasse le stock ('
                    . $don['quantite_kg'] . ' kg).';
            }
        }
        return $erreurs;
    }

    // 16. Règle : accepter retire la quantité du stock ; à 0 kg, le don est épuisé
    public function accepterDemande($demande, $don)
    {
        $reste = (float) $don['quantite_kg'] - (float) $demande['quantite_kg'];
        $statut = $reste <= 0 ? 'epuise' : 'disponible';
        $sql = "UPDATE non_vendu SET quantite_kg = :reste, statut = :statut
                WHERE id = :id";
        $sql2 = "UPDATE demande SET statut = 'acceptee' WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();
            $req = $db->prepare($sql);
            $req->execute([
                'reste' => max($reste, 0),
                'statut' => $statut,
                'id' => $don['id']
            ]);
            $req = $db->prepare($sql2);
            $req->execute(['id' => $demande['id']]);
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 17. Refuser une demande
    public function refuserDemande($id)
    {
        $sql = "UPDATE demande SET statut = 'refusee' WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- Image du produit

    // 18. L'image envoyée est-elle correcte ? '' si tout va bien (ou si aucune image), sinon le message
    public function controlerImage($champ)
    {
        $fichier = $_FILES[$champ] ?? null;

        if ($fichier === null || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return '';
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            return "L'envoi de l'image a échoué, veuillez réessayer.";
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {
            return "L'image ne doit pas dépasser 2 Mo.";
        }
        // le vrai type est lu dans le contenu du fichier, pas dans son nom
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        if (!in_array($finfo->file($fichier['tmp_name']), ['image/jpeg', 'image/png'], true)) {
            return "L'image doit être au format JPG ou PNG.";
        }
        return '';
    }

    // 19. Range l'image dans public/uploads sous un nom aléatoire ; renvoie ce nom (null si pas d'image)
    public function enregistrerImage($champ)
    {
        $fichier = $_FILES[$champ] ?? null;

        if ($fichier === null || $fichier['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $extension = $finfo->file($fichier['tmp_name']) === 'image/png' ? 'png' : 'jpg';
        $nom = bin2hex(random_bytes(8)) . '.' . $extension;
        $dossier = __DIR__ . '/../public/uploads/';

        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        move_uploaded_file($fichier['tmp_name'], $dossier . $nom);
        return $nom;
    }

    // 20. Supprime l'ancienne image quand on la remplace
    public function supprimerImage($nom)
    {
        if ($nom) {
            $chemin = __DIR__ . '/../public/uploads/' . basename($nom);
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }
    }

    // ---------------------------------------------------------------- Demande groupée (plusieurs agriculteurs)

    // 21. Les produits disponibles avec le stock total (liste du menu déroulant)
    public function produitsDisponibles()
    {
        $sql = "SELECT LOWER(produit) AS produit, SUM(quantite_kg) AS total
                FROM non_vendu
                WHERE statut = 'disponible' AND quantite_kg > 0 AND date_limite >= CURDATE()
                GROUP BY LOWER(produit)
                ORDER BY produit ASC";
        $db = Database::getInstance()->getConnection();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 22. Les dons d'un produit qui peuvent servir, du plus urgent (date limite proche) au moins urgent.
    //     On écarte les dons pour lesquels cette association a déjà une demande en attente.
    public function donsPourRepartition($produit, $idAssociation)
    {
        $sql = "SELECT non_vendu.*, users.name AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE LOWER(non_vendu.produit) = LOWER(:produit)
                  AND non_vendu.statut = 'disponible'
                  AND non_vendu.quantite_kg > 0
                  AND non_vendu.date_limite >= CURDATE()
                  AND non_vendu.id NOT IN (SELECT id_non_vendu FROM demande
                                           WHERE id_association = :asso AND statut = 'en_attente')
                ORDER BY non_vendu.date_limite ASC, non_vendu.quantite_kg DESC";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['produit' => $produit, 'asso' => $idAssociation]);
            return $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 23. Contrôle du formulaire « demander une quantité d'un produit »
    public function validerDemandeGroupee($donnees)
    {
        $v = new Validator($donnees);
        $v->requis('produit', 'Le produit')
          ->longueur('produit', 2, 100, 'Le produit');
        $v->requis('quantite_kg', 'La quantité')
          ->nombrePositif('quantite_kg', 'La quantité');
        return $v->getErreurs();
    }

    // 24. L'ALGORITHME : répartit la quantité demandée sur plusieurs dons (aucun accès à la base ici).
    //     On parcourt les dons dans l'ordre reçu (le plus urgent d'abord) et on prend, à chaque don,
    //     le plus petit des deux : ce qu'il reste à trouver, ou le stock du don.
    //     Renvoie les parts prises et le manque (0 si la demande est entièrement couverte).
    public function repartir($dons, $quantiteDemandee)
    {
        $reste = round((float) $quantiteDemandee, 2);
        $parts = [];

        foreach ($dons as $don) {
            if ($reste <= 0) {
                break;
            }
            $prise = min($reste, (float) $don['quantite_kg']);
            $parts[] = [
                'id_non_vendu' => $don['id'],
                'agriculteur' => $don['agriculteur'],
                'quantite_kg' => $prise
            ];
            $reste = round($reste - $prise, 2);
        }
        return ['parts' => $parts, 'manque' => $reste];
    }

    // 25. Enregistre toutes les parts, ou aucune : une transaction évite une demande à moitié créée
    public function creerDemandesGroupees($parts, $idAssociation)
    {
        $sql = "INSERT INTO demande (quantite_kg, statut, id_non_vendu, id_association)
                VALUES (:quantite_kg, 'en_attente', :id_non_vendu, :id_association)";
        $db = Database::getInstance()->getConnection();
        try {
            $db->beginTransaction();
            $req = $db->prepare($sql);
            foreach ($parts as $part) {
                $req->execute([
                    'quantite_kg' => $part['quantite_kg'],
                    'id_non_vendu' => $part['id_non_vendu'],
                    'id_association' => $idAssociation
                ]);
            }
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 26. Les demandes envoyées par UNE association, avec le produit et l'agriculteur (double jointure)
    public function listeDemandesAssociation($idAssociation)
    {
        $sql = "SELECT demande.*, non_vendu.produit, non_vendu.date_limite,
                       users.name AS agriculteur
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE demande.id_association = :id
                ORDER BY demande.date_demande DESC";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $idAssociation]);
            return $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }
}
