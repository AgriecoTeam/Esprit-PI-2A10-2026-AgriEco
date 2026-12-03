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
        $sql = "INSERT INTO non_vendu (produit, quantite_kg, date_limite, statut, id_agriculteur)
                VALUES (:produit, :quantite_kg, :date_limite, :statut, :id_agriculteur)";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'produit' => $nonVendu->getProduit(),
                'quantite_kg' => $nonVendu->getQuantiteKg(),
                'date_limite' => $nonVendu->getDateLimite(),
                'statut' => $nonVendu->getStatut(),
                'id_agriculteur' => $nonVendu->getIdAgriculteur()
            ]);
        } catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
        }
    }

    // 4. Modifier un don
    public function updateNonVendu($nonVendu, $id)
    {
        $sql = "UPDATE non_vendu
                SET produit = :produit, quantite_kg = :quantite_kg,
                    date_limite = :date_limite, statut = :statut
                WHERE id = :id";
        $db = Database::getInstance()->getConnection();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'produit' => $nonVendu->getProduit(),
                'quantite_kg' => $nonVendu->getQuantiteKg(),
                'date_limite' => $nonVendu->getDateLimite(),
                'statut' => $nonVendu->getStatut(),
                'id' => $id
            ]);
        } catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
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
            echo 'Erreur : ' . $e->getMessage();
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
            echo 'Erreur : ' . $e->getMessage();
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
            echo 'Erreur : ' . $e->getMessage();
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

        if (!$don || $don['statut'] !== 'disponible') {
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
            $req = $db->prepare($sql);
            $req->execute([
                'reste' => max($reste, 0),
                'statut' => $statut,
                'id' => $don['id']
            ]);
            $req = $db->prepare($sql2);
            $req->execute(['id' => $demande['id']]);
        } catch (Exception $e) {
            echo 'Erreur : ' . $e->getMessage();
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
            echo 'Erreur : ' . $e->getMessage();
        }
    }

    
}
