<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/NonVenduModel.php';
require_once __DIR__ . '/../models/DemandeModel.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../services/MailService.php';

class DonController
{
    // 1. Tous les dons, avec le nom de l'agriculteur (jointure)
    public function listeNonVendus()
    {
        $sql = "SELECT non_vendu.*, users.username AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                ORDER BY non_vendu.created_at DESC";
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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
        $sql = "INSERT INTO non_vendu (produit, quantite_kg, date_limite, statut, id_agriculteur, image, latitude, longitude)
                VALUES (:produit, :quantite_kg, :date_limite, :statut, :id_agriculteur, :image, :latitude, :longitude)";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'produit' => $nonVendu->getProduit(),
                'quantite_kg' => $nonVendu->getQuantiteKg(),
                'date_limite' => $nonVendu->getDateLimite(),
                'statut' => $nonVendu->getStatut(),
                'id_agriculteur' => $nonVendu->getIdAgriculteur(),
                'image' => $nonVendu->getImage(),
                'latitude' => $nonVendu->getLatitude(),
                'longitude' => $nonVendu->getLongitude()
            ]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 4. Modifier un don (si la date limite change, l'alerte d'expiration pourra être renvoyée)
    public function updateNonVendu($nonVendu, $id)
    {
        $sql = "UPDATE non_vendu
                SET alerte_envoyee = CASE WHEN date_limite = :nouvelle_date THEN alerte_envoyee ELSE 0 END,
                    produit = :produit, quantite_kg = :quantite_kg,
                    date_limite = :date_limite, statut = :statut, image = :image,
                    latitude = :latitude, longitude = :longitude
                WHERE id = :id";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'produit' => $nonVendu->getProduit(),
                'quantite_kg' => $nonVendu->getQuantiteKg(),
                'nouvelle_date' => $nonVendu->getDateLimite(),
                'date_limite' => $nonVendu->getDateLimite(),
                'statut' => $nonVendu->getStatut(),
                'image' => $nonVendu->getImage(),
                'latitude' => $nonVendu->getLatitude(),
                'longitude' => $nonVendu->getLongitude(),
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
        $db = Database::getConnexion();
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
        $sql = "SELECT demande.*, non_vendu.produit, users.username AS association
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON demande.id_association = users.id
                ORDER BY demande.date_demande DESC";
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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
        $erreurs = $v->getErreurs();

        $erreurCoord = $this->validerCoordonnees($donnees, 'latitude', 'longitude');
        if ($erreurCoord !== '') {
            $erreurs['coordonnees'] = $erreurCoord;
        }
        return $erreurs;
    }

    // ---------------------------------------------------------------- Règles métier

    // 10. Dons visibles par les associations : disponibles et avec du stock
    public function listeDonsDisponibles()
    {
        $sql = "SELECT non_vendu.*, users.username AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE non_vendu.statut = 'disponible' AND non_vendu.quantite_kg > 0
                  AND non_vendu.date_limite >= CURDATE()
                ORDER BY non_vendu.date_limite ASC";
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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
        $sql = "SELECT demande.*, non_vendu.produit, users.username AS association
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON demande.id_association = users.id
                WHERE non_vendu.id_agriculteur = :id
                ORDER BY demande.date_demande DESC";
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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

    // 16. Règle : accepter retire la quantité du stock, génère le code de retrait ; à 0 kg, le don est épuisé
    public function accepterDemande($demande, $don)
    {
        $reste = (float) $don['quantite_kg'] - (float) $demande['quantite_kg'];
        $statut = $reste <= 0 ? 'epuise' : 'disponible';
        $codeRetrait = strtoupper(bin2hex(random_bytes(4)));
        $sql = "UPDATE non_vendu SET quantite_kg = :reste, statut = :statut
                WHERE id = :id";
        $sql2 = "UPDATE demande SET statut = 'acceptee', code_retrait = :code WHERE id = :id";
        $db = Database::getConnexion();
        try {
            $db->beginTransaction();
            $req = $db->prepare($sql);
            $req->execute([
                'reste' => max($reste, 0),
                'statut' => $statut,
                'id' => $don['id']
            ]);
            $req = $db->prepare($sql2);
            $req->execute([
                'code' => $codeRetrait,
                'id' => $demande['id']
            ]);
            $db->commit();
            return $codeRetrait;
        } catch (Exception $e) {
            $db->rollBack();
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 17. Refuser une demande
    public function refuserDemande($id)
    {
        $sql = "UPDATE demande SET statut = 'refusee' WHERE id = :id";
        $db = Database::getConnexion();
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
        $db = Database::getConnexion();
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
        $sql = "SELECT non_vendu.*, users.username AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE LOWER(non_vendu.produit) = LOWER(:produit)
                  AND non_vendu.statut = 'disponible'
                  AND non_vendu.quantite_kg > 0
                  AND non_vendu.date_limite >= CURDATE()
                  AND non_vendu.id NOT IN (SELECT id_non_vendu FROM demande
                                           WHERE id_association = :asso AND statut = 'en_attente')
                ORDER BY non_vendu.date_limite ASC, non_vendu.quantite_kg DESC";
        $db = Database::getConnexion();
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
                'id_agriculteur' => $don['id_agriculteur'],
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
        $db = Database::getConnexion();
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
                       users.username AS agriculteur
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE demande.id_association = :id
                ORDER BY demande.date_demande DESC";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $idAssociation]);
            return $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- Recherche, filtre et tri

    // 27. Contrôle des filtres de recherche sur la liste des dons disponibles
    public function validerFiltresDons($donnees)
    {
        $v = new Validator($donnees);
        $v->longueur('recherche', 1, 100, 'La recherche');
        $v->nombrePositifOuNul('stock_min', 'Le stock minimum');
        $v->date('date_max', 'La date limite maximale');

        $tri = trim((string) ($donnees['tri'] ?? ''));
        if ($tri !== '') {
            $v->dansListe('tri', ['date_asc', 'date_desc', 'stock_desc', 'stock_asc', 'produit_asc', 'distance_asc'], 'Le tri');
        }
        $erreurs = $v->getErreurs();

        $erreurCoord = $this->validerCoordonnees($donnees, 'ma_lat', 'ma_lng');
        if ($erreurCoord !== '') {
            $erreurs['coordonnees'] = $erreurCoord;
        }
        return $erreurs;
    }

    // 28. Dons disponibles filtrés et triés (requête préparée + liste blanche pour ORDER BY)
    public function rechercherDonsDisponibles($filtres = [])
    {
        $sql = "SELECT non_vendu.*, users.username AS agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE non_vendu.statut = 'disponible'
                  AND non_vendu.quantite_kg > 0
                  AND non_vendu.date_limite >= CURDATE()";
        $params = [];

        $recherche = trim((string) ($filtres['recherche'] ?? ''));
        if ($recherche !== '') {
            $sql .= " AND (LOWER(non_vendu.produit) LIKE LOWER(:recherche_produit)
                           OR LOWER(users.username) LIKE LOWER(:recherche_agriculteur))";
            $motif = '%' . $recherche . '%';
            $params['recherche_produit'] = $motif;
            $params['recherche_agriculteur'] = $motif;
        }

        $stockMin = trim((string) ($filtres['stock_min'] ?? ''));
        if ($stockMin !== '') {
            $sql .= " AND non_vendu.quantite_kg >= :stock_min";
            $params['stock_min'] = (float) str_replace(',', '.', $stockMin);
        }

        $dateMax = trim((string) ($filtres['date_max'] ?? ''));
        if ($dateMax !== '') {
            $sql .= " AND non_vendu.date_limite <= :date_max";
            $params['date_max'] = $dateMax;
        }

        $trisAutorises = [
            'date_asc' => 'non_vendu.date_limite ASC',
            'date_desc' => 'non_vendu.date_limite DESC',
            'stock_desc' => 'non_vendu.quantite_kg DESC',
            'stock_asc' => 'non_vendu.quantite_kg ASC',
            'produit_asc' => 'non_vendu.produit ASC',
            'distance_asc' => 'non_vendu.date_limite ASC'
        ];
        $tri = trim((string) ($filtres['tri'] ?? 'date_asc'));
        $ordre = $trisAutorises[$tri] ?? $trisAutorises['date_asc'];
        $sql .= " ORDER BY " . $ordre;

        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute($params);
            $dons = $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }

        $maLatTexte = trim((string) ($filtres['ma_lat'] ?? ''));
        $maLngTexte = trim((string) ($filtres['ma_lng'] ?? ''));
        $aPosition = ($maLatTexte !== '' && $maLngTexte !== ''
            && is_numeric(str_replace(',', '.', $maLatTexte))
            && is_numeric(str_replace(',', '.', $maLngTexte)));

        if ($aPosition) {
            $maLat = (float) str_replace(',', '.', $maLatTexte);
            $maLng = (float) str_replace(',', '.', $maLngTexte);

            foreach ($dons as &$don) {
                if ($don['latitude'] !== null && $don['longitude'] !== null && $don['latitude'] !== '' && $don['longitude'] !== '') {
                    $don['distance_km'] = $this->calculerDistanceKm($maLat, $maLng, (float) $don['latitude'], (float) $don['longitude']);
                } else {
                    $don['distance_km'] = null;
                }
            }
            unset($don);

            if ($tri === 'distance_asc') {
                usort($dons, function ($a, $b) {
                    if ($a['distance_km'] === null && $b['distance_km'] === null) {
                        return 0;
                    }
                    if ($a['distance_km'] === null) {
                        return 1; // les dons sans position vont à la fin
                    }
                    if ($b['distance_km'] === null) {
                        return -1;
                    }
                    return $a['distance_km'] <=> $b['distance_km'];
                });
            }
        }

        return $dons;
    }

    // ---------------------------------------------------------------- Statistiques anti-gaspillage

    // 29. Indicateurs globaux : kg sauvés, stock disponible, compteurs de dons et demandes
    public function statsResume()
    {
        $sqlDons = "SELECT COUNT(*) AS nb_dons,
                           COALESCE(SUM(CASE
                               WHEN statut = 'disponible' AND quantite_kg > 0 AND date_limite >= CURDATE()
                               THEN quantite_kg ELSE 0
                           END), 0) AS kg_disponibles
                    FROM non_vendu";
        $sqlDemandes = "SELECT COUNT(*) AS nb_demandes,
                               COALESCE(SUM(CASE WHEN statut IN ('acceptee', 'retiree') THEN quantite_kg ELSE 0 END), 0) AS kg_sauves,
                               COALESCE(SUM(CASE WHEN statut IN ('acceptee', 'retiree') THEN 1 ELSE 0 END), 0) AS nb_acceptees,
                               COALESCE(SUM(CASE WHEN statut = 'retiree' THEN 1 ELSE 0 END), 0) AS nb_retirees,
                               COALESCE(SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END), 0) AS nb_en_attente,
                               COALESCE(SUM(CASE WHEN statut = 'refusee' THEN 1 ELSE 0 END), 0) AS nb_refusees
                        FROM demande";
        $db = Database::getConnexion();
        try {
            $reqDons = $db->query($sqlDons);
            $dons = $reqDons->fetch(PDO::FETCH_ASSOC);

            $reqDemandes = $db->query($sqlDemandes);
            $demandes = $reqDemandes->fetch(PDO::FETCH_ASSOC);

            $nbDemandes = (int) ($demandes['nb_demandes'] ?? 0);
            $nbAcceptees = (int) ($demandes['nb_acceptees'] ?? 0);
            $taux = $nbDemandes > 0 ? round(($nbAcceptees / $nbDemandes) * 100, 1) : 0;

            return [
                'nb_dons' => (int) ($dons['nb_dons'] ?? 0),
                'kg_disponibles' => (float) ($dons['kg_disponibles'] ?? 0),
                'nb_demandes' => $nbDemandes,
                'kg_sauves' => (float) ($demandes['kg_sauves'] ?? 0),
                'nb_acceptees' => $nbAcceptees,
                'nb_en_attente' => (int) ($demandes['nb_en_attente'] ?? 0),
                'nb_refusees' => (int) ($demandes['nb_refusees'] ?? 0),
                'taux_acceptation' => $taux
            ];
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 30. Kg sauvés regroupés par produit (demandes acceptées ou retirées)
    public function statsParProduit()
    {
        $sql = "SELECT LOWER(non_vendu.produit) AS produit,
                       SUM(demande.quantite_kg) AS kg_sauves,
                       COUNT(demande.id) AS nb_demandes
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                WHERE demande.statut IN ('acceptee', 'retiree')
                GROUP BY LOWER(non_vendu.produit)
                ORDER BY kg_sauves DESC";
        $db = Database::getConnexion();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 31. Kg sauvés regroupés par agriculteur (double jointure + GROUP BY)
    public function statsParAgriculteur()
    {
        $sql = "SELECT users.username AS agriculteur,
                       SUM(demande.quantite_kg) AS kg_sauves,
                       COUNT(demande.id) AS nb_demandes
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE demande.statut IN ('acceptee', 'retiree')
                GROUP BY users.id, users.username
                ORDER BY kg_sauves DESC";
        $db = Database::getConnexion();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 32. Kg sauvés regroupés par association
    public function statsParAssociation()
    {
        $sql = "SELECT users.username AS association,
                       SUM(demande.quantite_kg) AS kg_sauves,
                       COUNT(demande.id) AS nb_demandes
                FROM demande
                JOIN users ON demande.id_association = users.id
                WHERE demande.statut IN ('acceptee', 'retiree')
                GROUP BY users.id, users.username
                ORDER BY kg_sauves DESC";
        $db = Database::getConnexion();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- Export CSV et PDF

    // 33. Nettoie une cellule CSV contre l'injection de formule Excel
    private function celluleCsv($valeur)
    {
        $texte = (string) $valeur;
        if ($texte !== '' && in_array($texte[0], ['=', '+', '-', '@'], true)) {
            return "'" . $texte;
        }
        return $texte;
    }

    // 34. Export CSV des dons ou des demandes (BOM UTF-8 + séparateur ;)
    public function exporterCsv($type)
    {
        $estDemandes = ($type === 'demandes');
        $nomFichier = ($estDemandes ? 'agrieco_demandes_' : 'agrieco_dons_') . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');

        $sortie = fopen('php://output', 'w');
        fwrite($sortie, "\xEF\xBB\xBF");

        if ($estDemandes) {
            fputcsv($sortie, ['ID', 'Produit', 'Association', 'Quantite (kg)', 'Statut', 'Date demande'], ';');
            foreach ($this->listeDemandes() as $demande) {
                fputcsv($sortie, [
                    $demande['id'],
                    $this->celluleCsv($demande['produit']),
                    $this->celluleCsv($demande['association']),
                    number_format((float) $demande['quantite_kg'], 2, ',', ''),
                    $demande['statut'],
                    $demande['date_demande']
                ], ';');
            }
        } else {
            fputcsv($sortie, ['ID', 'Produit', 'Stock (kg)', 'Date limite', 'Agriculteur', 'Statut'], ';');
            foreach ($this->listeNonVendus() as $don) {
                fputcsv($sortie, [
                    $don['id'],
                    $this->celluleCsv($don['produit']),
                    number_format((float) $don['quantite_kg'], 2, ',', ''),
                    $don['date_limite'],
                    $this->celluleCsv($don['agriculteur']),
                    $don['statut']
                ], ';');
            }
        }

        fclose($sortie);
    }

    // 35. Convertit un texte UTF-8 en Windows-1252 pour les accents dans FPDF
    private function pdfTexte($texte)
    {
        $converti = iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $texte);
        return $converti !== false ? $converti : (string) $texte;
    }

    // 36. Génère le rapport PDF anti-gaspillage (FPDF sans Composer)
    public function exporterPdf($destination = 'D')
    {
        require_once __DIR__ . '/../libs/fpdf/fpdf.php';

        $stats = $this->statsResume();
        $dons = $this->listeNonVendus();
        $demandes = $this->listeDemandes();

        $libellesStatut = [
            'disponible' => 'Disponible',
            'epuise' => 'Épuisé',
            'expire' => 'Expiré',
            'en_attente' => 'En attente',
            'acceptee' => 'Acceptée',
            'refusee' => 'Refusée',
            'retiree' => 'Retirée'
        ];

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(true, 15);
        $pdf->AddPage();

        // En-tête
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->SetTextColor(39, 107, 64);
        $pdf->Cell(0, 10, $this->pdfTexte('AgriEco - Rapport Anti-gaspillage'), 0, 1, 'L');
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(0, 6, $this->pdfTexte('Généré le ' . date('d/m/Y à H:i')), 0, 1, 'L');
        $pdf->Ln(4);

        // Résumé des statistiques
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 8, $this->pdfTexte('Résumé des indicateurs'), 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(95, 7, $this->pdfTexte('Quantité sauvée : ' . number_format($stats['kg_sauves'], 2, ',', ' ') . ' kg'), 1, 0);
        $pdf->Cell(95, 7, $this->pdfTexte('Stock disponible : ' . number_format($stats['kg_disponibles'], 2, ',', ' ') . ' kg'), 1, 1);
        $pdf->Cell(95, 7, $this->pdfTexte('Nombre de dons : ' . $stats['nb_dons']), 1, 0);
        $pdf->Cell(95, 7, $this->pdfTexte('Demandes : ' . $stats['nb_demandes'] . ' (' . $stats['taux_acceptation'] . ' % acceptées)'), 1, 1);
        $pdf->Ln(6);

        // Tableau des dons
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 8, $this->pdfTexte('Liste des dons'), 0, 1);
        $pdf->SetFillColor(228, 239, 231);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(55, 7, $this->pdfTexte('Produit'), 1, 0, 'L', true);
        $pdf->Cell(30, 7, $this->pdfTexte('Stock (kg)'), 1, 0, 'R', true);
        $pdf->Cell(30, 7, $this->pdfTexte('Date limite'), 1, 0, 'C', true);
        $pdf->Cell(45, 7, $this->pdfTexte('Agriculteur'), 1, 0, 'L', true);
        $pdf->Cell(30, 7, $this->pdfTexte('Statut'), 1, 1, 'C', true);

        $pdf->SetFont('Helvetica', '', 9);
        if (empty($dons)) {
            $pdf->Cell(190, 7, $this->pdfTexte('Aucun don enregistré.'), 1, 1, 'C');
        } else {
            foreach ($dons as $don) {
                $statut = $libellesStatut[$don['statut']] ?? $don['statut'];
                $pdf->Cell(55, 7, $this->pdfTexte($don['produit']), 1, 0);
                $pdf->Cell(30, 7, $this->pdfTexte(number_format((float) $don['quantite_kg'], 2, ',', ' ')), 1, 0, 'R');
                $pdf->Cell(30, 7, $this->pdfTexte(date('d/m/Y', strtotime($don['date_limite']))), 1, 0, 'C');
                $pdf->Cell(45, 7, $this->pdfTexte($don['agriculteur']), 1, 0);
                $pdf->Cell(30, 7, $this->pdfTexte($statut), 1, 1, 'C');
            }
        }
        $pdf->Ln(6);

        // Tableau des demandes
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 8, $this->pdfTexte('Liste des demandes'), 0, 1);
        $pdf->SetFillColor(228, 239, 231);
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->Cell(55, 7, $this->pdfTexte('Produit'), 1, 0, 'L', true);
        $pdf->Cell(50, 7, $this->pdfTexte('Association'), 1, 0, 'L', true);
        $pdf->Cell(30, 7, $this->pdfTexte('Quantité (kg)'), 1, 0, 'R', true);
        $pdf->Cell(25, 7, $this->pdfTexte('Statut'), 1, 0, 'C', true);
        $pdf->Cell(30, 7, $this->pdfTexte('Date'), 1, 1, 'C', true);

        $pdf->SetFont('Helvetica', '', 9);
        if (empty($demandes)) {
            $pdf->Cell(190, 7, $this->pdfTexte('Aucune demande enregistrée.'), 1, 1, 'C');
        } else {
            foreach ($demandes as $demande) {
                $statut = $libellesStatut[$demande['statut']] ?? $demande['statut'];
                $pdf->Cell(55, 7, $this->pdfTexte($demande['produit']), 1, 0);
                $pdf->Cell(50, 7, $this->pdfTexte($demande['association']), 1, 0);
                $pdf->Cell(30, 7, $this->pdfTexte(number_format((float) $demande['quantite_kg'], 2, ',', ' ')), 1, 0, 'R');
                $pdf->Cell(25, 7, $this->pdfTexte($statut), 1, 0, 'C');
                $pdf->Cell(30, 7, $this->pdfTexte(date('d/m/Y', strtotime($demande['date_demande']))), 1, 1, 'C');
            }
        }

        $nomFichier = 'agrieco_rapport_dons_' . date('Y-m-d') . '.pdf';
        return $pdf->Output($destination, $nomFichier);
    }

    // ---------------------------------------------------------------- Bon de retrait et QR code

    // 37. Génère l'image PNG du QR code en mémoire (octets PNG, sans envoyer d'en-tête HTTP)
    public function genererQrPng($texte)
    {
        require_once __DIR__ . '/../libs/phpqrcode/phpqrcode.php';
        $flux = fopen('php://memory', 'w+b');
        QRcode::png((string) $texte, $flux, QR_ECLEVEL_M, 5, 2);
        rewind($flux);
        $png = stream_get_contents($flux);
        fclose($flux);
        return $png;
    }

    // 38. Contrôle du formulaire « Confirmer un retrait »
    public function validerCodeRetrait($donnees)
    {
        $v = new Validator($donnees);
        $v->requis('code_retrait', 'Le code de retrait')
          ->longueur('code_retrait', 8, 12, 'Le code de retrait')
          ->identifiant('code_retrait', 'Le code de retrait');
        return $v->getErreurs();
    }

    // 39. Cherche une demande par son code de retrait, avec le don associé (jointure)
    public function getDemandeParCode($code)
    {
        $sql = "SELECT demande.*, non_vendu.id_agriculteur, non_vendu.produit
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                WHERE demande.code_retrait = :code";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['code' => strtoupper(trim((string) $code))]);
            return $req->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 40. Confirme le retrait physique d'une demande acceptée (code utilisable une seule fois)
    public function confirmerRetrait($code, $idAgriculteur)
    {
        $demande = $this->getDemandeParCode($code);

        if (!$demande) {
            return ['succes' => false, 'message' => 'Code de retrait introuvable.'];
        }
        if ((int) $demande['id_agriculteur'] !== (int) $idAgriculteur) {
            return ['succes' => false, 'message' => "Ce code correspond au don d'un autre agriculteur."];
        }
        if ($demande['statut'] === 'retiree') {
            return ['succes' => false, 'message' => 'Ce code de retrait a déjà été utilisé.'];
        }
        if ($demande['statut'] !== 'acceptee') {
            return ['succes' => false, 'message' => "Cette demande n'est pas au statut acceptée."];
        }

        $sql = "UPDATE demande
                SET statut = 'retiree', date_retrait = NOW()
                WHERE id = :id AND statut = 'acceptee'";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $demande['id']]);
            return [
                'succes' => true,
                'message' => 'Retrait confirmé pour ' . $demande['quantite_kg'] . ' kg de ' . $demande['produit'] . '.'
            ];
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------- Notifications par e-mail (PHPMailer)

    // 41. Détails complets d'une demande (produit, association, agriculteur et e-mail) pour notification
    public function getDetailsNotificationDemande($idDemande)
    {
        $sql = "SELECT demande.*, non_vendu.produit, non_vendu.date_limite,
                       asso.username AS association, asso.email AS email_association,
                       agri.username AS agriculteur
                FROM demande
                JOIN non_vendu ON demande.id_non_vendu = non_vendu.id
                JOIN users AS asso ON demande.id_association = asso.id
                JOIN users AS agri ON non_vendu.id_agriculteur = agri.id
                WHERE demande.id = :id";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $idDemande]);
            return $req->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 42. Envoie l'e-mail d'acceptation à l'association avec le code et le QR code en pièce jointe
    public function notifierAcceptation($idDemande, $codeRetrait, $mailService = null)
    {
        $details = $this->getDetailsNotificationDemande($idDemande);
        if (!$details || empty($details['email_association'])) {
            return false;
        }

        $association = htmlspecialchars((string) $details['association'], ENT_QUOTES, 'UTF-8');
        $produit = htmlspecialchars((string) $details['produit'], ENT_QUOTES, 'UTF-8');
        $quantite = htmlspecialchars(number_format((float) $details['quantite_kg'], 2, ',', ' '), ENT_QUOTES, 'UTF-8');
        $agriculteur = htmlspecialchars((string) $details['agriculteur'], ENT_QUOTES, 'UTF-8');
        $dateLimite = htmlspecialchars(date('d/m/Y', strtotime($details['date_limite'])), ENT_QUOTES, 'UTF-8');
        $code = htmlspecialchars((string) $codeRetrait, ENT_QUOTES, 'UTF-8');

        $html = '<p>Bonjour <strong>' . $association . '</strong>,</p>'
            . '<p>Votre demande de don a été <strong>acceptée</strong> sur AgriEco :</p>'
            . '<ul>'
            . '<li>Produit : <strong>' . $produit . '</strong></li>'
            . '<li>Quantité : <strong>' . $quantite . ' kg</strong></li>'
            . '<li>Agriculteur : <strong>' . $agriculteur . '</strong></li>'
            . '<li>À retirer avant le : <strong>' . $dateLimite . '</strong></li>'
            . '<li>Code de retrait : <strong>' . $code . '</strong></li>'
            . '</ul>'
            . '<p>Présentez ce code ou le QR code en pièce jointe à l\'agriculteur lors du retrait.</p>'
            . '<p>Cordialement,<br>L\'équipe AgriEco</p>';

        $piecesJointes = [];
        try {
            $png = $this->genererQrPng($codeRetrait);
            if (!empty($png)) {
                $piecesJointes[] = [
                    'contenu' => $png,
                    'nom' => 'bon-retrait-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $codeRetrait) . '.png',
                    'mime' => 'image/png'
                ];
            }
        } catch (\Throwable $e) {
            // Si la génération du QR échoue, on envoie quand même l'e-mail avec le code texte
        }

        $service = $mailService ?? new MailService();
        return $service->envoyer(
            $details['email_association'],
            'AgriEco : votre demande de don a été acceptée',
            $html,
            $piecesJointes
        );
    }

    // 43. Envoie l'e-mail de refus à l'association
    public function notifierRefus($idDemande, $mailService = null)
    {
        $details = $this->getDetailsNotificationDemande($idDemande);
        if (!$details || empty($details['email_association'])) {
            return false;
        }

        $association = htmlspecialchars((string) $details['association'], ENT_QUOTES, 'UTF-8');
        $produit = htmlspecialchars((string) $details['produit'], ENT_QUOTES, 'UTF-8');
        $quantite = htmlspecialchars(number_format((float) $details['quantite_kg'], 2, ',', ' '), ENT_QUOTES, 'UTF-8');
        $agriculteur = htmlspecialchars((string) $details['agriculteur'], ENT_QUOTES, 'UTF-8');

        $html = '<p>Bonjour <strong>' . $association . '</strong>,</p>'
            . '<p>Votre demande de <strong>' . $quantite . ' kg</strong> de <strong>' . $produit . '</strong> '
            . 'auprès de <strong>' . $agriculteur . '</strong> n\'a pas pu être acceptée.</p>'
            . '<p>Vous pouvez consulter les autres dons disponibles dans votre espace AgriEco.</p>'
            . '<p>Cordialement,<br>L\'équipe AgriEco</p>';

        $service = $mailService ?? new MailService();
        return $service->envoyer(
            $details['email_association'],
            'AgriEco : réponse à votre demande de don',
            $html
        );
    }

    // 44. Dons disponibles qui expirent dans 2 jours ou moins et n'ont pas encore été alertés
    public function donsProchesExpiration()
    {
        $sql = "SELECT non_vendu.*, users.username AS agriculteur, users.email AS email_agriculteur
                FROM non_vendu
                JOIN users ON non_vendu.id_agriculteur = users.id
                WHERE non_vendu.statut = 'disponible'
                  AND non_vendu.quantite_kg > 0
                  AND non_vendu.alerte_envoyee = 0
                  AND non_vendu.date_limite >= CURDATE()
                  AND non_vendu.date_limite <= DATE_ADD(CURDATE(), INTERVAL 2 DAY)
                ORDER BY users.id ASC, non_vendu.date_limite ASC";
        $db = Database::getConnexion();
        try {
            $liste = $db->query($sql);
            return $liste->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 45. Marque les dons alertés (alerte_envoyee = 1) pour ne jamais alerter deux fois le même don
    public function marquerDonsAlertes(array $idsDons)
    {
        if (empty($idsDons)) {
            return;
        }
        $sql = "UPDATE non_vendu SET alerte_envoyee = 1 WHERE id = :id";
        $db = Database::getConnexion();
        try {
            $db->beginTransaction();
            $req = $db->prepare($sql);
            foreach ($idsDons as $idDon) {
                $req->execute(['id' => (int) $idDon]);
            }
            $db->commit();
        } catch (Exception $e) {
            $db->rollBack();
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 46. Envoie à chaque agriculteur la liste de ses dons proches de l'expiration
    public function envoyerAlertesExpiration($mailService = null)
    {
        $dons = $this->donsProchesExpiration();
        if (empty($dons)) {
            return ['nb_dons' => 0, 'nb_envoyes' => 0, 'nb_echecs' => 0];
        }

        $parAgriculteur = [];
        foreach ($dons as $don) {
            $idAgri = (int) $don['id_agriculteur'];
            if (!isset($parAgriculteur[$idAgri])) {
                $parAgriculteur[$idAgri] = [
                    'nom' => $don['agriculteur'],
                    'email' => $don['email_agriculteur'],
                    'dons' => []
                ];
            }
            $parAgriculteur[$idAgri]['dons'][] = $don;
        }

        $service = $mailService ?? new MailService();
        $nbEnvoyes = 0;
        $nbEchecs = 0;

        foreach ($parAgriculteur as $groupe) {
            $nom = htmlspecialchars((string) $groupe['nom'], ENT_QUOTES, 'UTF-8');
            $lignesHtml = '';
            $ids = [];

            foreach ($groupe['dons'] as $don) {
                $ids[] = (int) $don['id'];
                $produit = htmlspecialchars((string) $don['produit'], ENT_QUOTES, 'UTF-8');
                $quantite = htmlspecialchars(number_format((float) $don['quantite_kg'], 2, ',', ' '), ENT_QUOTES, 'UTF-8');
                $dateLimite = htmlspecialchars(date('d/m/Y', strtotime($don['date_limite'])), ENT_QUOTES, 'UTF-8');
                $lignesHtml .= '<li><strong>' . $produit . '</strong> : ' . $quantite . ' kg (date limite : ' . $dateLimite . ')</li>';
            }

            $html = '<p>Bonjour <strong>' . $nom . '</strong>,</p>'
                . '<p>Les dons suivants arrivent à expiration dans 2 jours ou moins sur AgriEco :</p>'
                . '<ul>' . $lignesHtml . '</ul>'
                . '<p>Pensez à vérifier vos demandes reçues dans votre espace agriculteur.</p>'
                . '<p>Cordialement,<br>L\'équipe AgriEco</p>';

            if ($service->envoyer($groupe['email'], 'AgriEco : alerte sur vos dons proches de l\'expiration', $html)) {
                $this->marquerDonsAlertes($ids);
                $nbEnvoyes++;
            } else {
                $nbEchecs++;
            }
        }

        return [
            'nb_dons' => count($dons),
            'nb_envoyes' => $nbEnvoyes,
            'nb_echecs' => $nbEchecs
        ];
    }

    // ---------------------------------------------------------------- Carte des dons et tri par distance

    // 47. Contrôle d'une paire de coordonnées GPS facultatives (latitude -90..90, longitude -180..180)
    public function validerCoordonnees($donnees, $champLat = 'latitude', $champLng = 'longitude')
    {
        $latTexte = trim((string) ($donnees[$champLat] ?? ''));
        $lngTexte = trim((string) ($donnees[$champLng] ?? ''));

        if ($latTexte === '' && $lngTexte === '') {
            return '';
        }
        if ($latTexte === '' || $lngTexte === '') {
            return 'La latitude et la longitude doivent être renseignées ensemble.';
        }

        $latNorm = str_replace(',', '.', $latTexte);
        $lngNorm = str_replace(',', '.', $lngTexte);
        if (!is_numeric($latNorm) || !is_numeric($lngNorm)) {
            return 'Les coordonnées GPS doivent être des nombres valides.';
        }

        $lat = (float) $latNorm;
        $lng = (float) $lngNorm;
        if ($lat < -90 || $lat > 90) {
            return 'La latitude doit être comprise entre -90 et 90.';
        }
        if ($lng < -180 || $lng > 180) {
            return 'La longitude doit être comprise entre -180 et 180.';
        }

        return '';
    }

    // 48. Calcule la distance en kilomètres entre deux points GPS (formule de Haversine)
    //     Rayon moyen de la Terre R = 6371 km. Convertit les degrés en radians avec deg2rad(),
    //     puis calcule l'angle central c = 2 * atan2(sqrt(a), sqrt(1 - a)) et renvoie R * c.
    public function calculerDistanceKm($lat1, $lng1, $lat2, $lng2)
    {
        $rayonTerreKm = 6371.0;
        $dLat = deg2rad((float) $lat2 - (float) $lat1);
        $dLng = deg2rad((float) $lng2 - (float) $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
           + cos(deg2rad((float) $lat1)) * cos(deg2rad((float) $lat2))
           * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($rayonTerreKm * $c, 2);
    }

    // 49. Prépare les données des marqueurs JSON pour les dons ayant une position GPS
    public function preparerMarqueursCarte(array $dons)
    {
        $marqueurs = [];
        foreach ($dons as $don) {
            if ($don['latitude'] !== null && $don['longitude'] !== null && $don['latitude'] !== '' && $don['longitude'] !== '') {
                $marqueurs[] = [
                    'id' => (int) $don['id'],
                    'produit' => (string) $don['produit'],
                    'quantite_kg' => number_format((float) $don['quantite_kg'], 2, ',', ' '),
                    'date_limite' => date('d/m/Y', strtotime($don['date_limite'])),
                    'agriculteur' => (string) $don['agriculteur'],
                    'latitude' => (float) $don['latitude'],
                    'longitude' => (float) $don['longitude'],
                    'distance_km' => isset($don['distance_km']) && $don['distance_km'] !== null
                        ? number_format((float) $don['distance_km'], 1, ',', ' ')
                        : null
                ];
            }
        }
        return $marqueurs;
    }
}
