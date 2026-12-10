<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

class Module4Model
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // =========================================================
    // PARCELLES (Compatibilité douce avec le module de Leith)
    // =========================================================
    public function listAvailableParcelles(?int $farmerId = null): array
    {
        try {
            $check = $this->db->query("SHOW TABLES LIKE 'parcelle'");
            if (!$check || !$check->fetch()) {
                return [];
            }

            if ($farmerId !== null) {
                $expCheck = $this->db->query("SHOW TABLES LIKE 'exploitation'");
                if ($expCheck && $expCheck->fetch()) {
                    $stmt = $this->db->prepare(
                        "SELECT p.id_parc, p.id_exp, p.taille_parc, p.content_parc
                         FROM parcelle p
                         INNER JOIN exploitation e ON p.id_exp = e.id_exp
                         WHERE e.id_agr = :uid
                         ORDER BY p.id_parc DESC"
                    );
                    $stmt->execute(['uid' => $farmerId]);
                    return $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }

            $stmt = $this->db->query(
                "SELECT id_parc, id_exp, taille_parc, content_parc
                 FROM parcelle
                 ORDER BY id_parc DESC"
            );
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function findParcelleById(int $idParc): ?array
    {
        try {
            $check = $this->db->query("SHOW TABLES LIKE 'parcelle'");
            if (!$check || !$check->fetch()) {
                return null;
            }
            $stmt = $this->db->prepare(
                "SELECT id_parc, id_exp, taille_parc, content_parc
                 FROM parcelle
                 WHERE id_parc = :id_parc
                 LIMIT 1"
            );
            $stmt->execute(['id_parc' => $idParc]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    // =========================================================
    // ENTITÉ 1 : TRAITEMENT PRODUIT (Méthodes de culture)
    // =========================================================
    public function listMethodes(?int $farmerId = null): array
    {
        $sql = "SELECT t.*, u.username AS agriculteur
                FROM traitement_produit t
                INNER JOIN users u ON u.id = t.id_agriculteur";
        $params = [];
        if ($farmerId !== null) {
            $sql .= " WHERE t.id_agriculteur = :uid";
            $params['uid'] = $farmerId;
        }
        $sql .= " ORDER BY t.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findMethod(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM traitement_produit WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function saveMethod(array $d, ?int $id, ?int $ownerId): void
    {
        $params = [
            'uid'          => $d['id_agriculteur'],
            'parcelle_id'  => $d['parcelle_id'],
            'parcelle_lib' => $d['parcelle_libelle'],
            'nom'          => $d['nom_methode'],
            'description'  => $d['description'],
            'frequence'    => $d['frequence_arrosage'],
            'duree'        => $d['duree_developpement_jours'],
            'periode'      => $d['periode_culture'],
            'debut'        => $d['date_debut'],
            'fin'          => $d['date_fin'],
        ];

        if ($id === null) {
            $sql = "INSERT INTO traitement_produit
                    (id_agriculteur, parcelle_id, parcelle_libelle, nom_methode, description,
                     frequence_arrosage, duree_developpement_jours, periode_culture, date_debut, date_fin)
                    VALUES (:uid, :parcelle_id, :parcelle_lib, :nom, :description,
                            :frequence, :duree, :periode, :debut, :fin)";
        } else {
            $sql = "UPDATE traitement_produit
                    SET id_agriculteur = :uid,
                        parcelle_id = :parcelle_id,
                        parcelle_libelle = :parcelle_lib,
                        nom_methode = :nom,
                        description = :description,
                        frequence_arrosage = :frequence,
                        duree_developpement_jours = :duree,
                        periode_culture = :periode,
                        date_debut = :debut,
                        date_fin = :fin
                    WHERE id = :id";
            $params['id'] = $id;
            if ($ownerId !== null) {
                $sql .= " AND id_agriculteur = :owner";
                $params['owner'] = $ownerId;
            }
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    public function deleteMethod(int $id, ?int $ownerId): bool
    {
        $sql = "DELETE FROM traitement_produit WHERE id = :id";
        $params = ['id' => $id];
        if ($ownerId !== null) {
            $sql .= " AND id_agriculteur = :uid";
            $params['uid'] = $ownerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    // =========================================================
    // ENTITÉ 2 : PRODUIT CHIMIQUE (Catalogue + Déclarations + Score Éco)
    // =========================================================
    public function listProducts(bool $activeOnly = false): array
    {
        $sql = "SELECT * FROM produit_chimique";
        if ($activeOnly) {
            $sql .= " WHERE actif = 1";
        }
        $sql .= " ORDER BY coefficient_toxicite ASC, nom ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findProduct(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM produit_chimique WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function saveProduct(array $d, ?int $id = null): void
    {
        if ($id === null) {
            $stmt = $this->db->prepare(
                "INSERT INTO produit_chimique (nom, type, coefficient_toxicite, unite, actif)
                 VALUES (:nom, :type, :coef, :unite, :actif)"
            );
        } else {
            $stmt = $this->db->prepare(
                "UPDATE produit_chimique
                 SET nom = :nom, type = :type, coefficient_toxicite = :coef, unite = :unite, actif = :actif
                 WHERE id = :id"
            );
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        }

        $stmt->bindValue(':nom', $d['nom']);
        $stmt->bindValue(':type', $d['type']);
        $stmt->bindValue(':coef', $d['coefficient_toxicite']);
        $stmt->bindValue(':unite', $d['unite']);
        $stmt->bindValue(':actif', $d['actif'], PDO::PARAM_INT);
        $stmt->execute();
    }

    public function deleteProduct(int $id): bool
    {
        try {
            $stmt = $this->db->prepare("DELETE FROM produit_chimique WHERE id = :id");
            $stmt->execute(['id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    public function createDeclaration(int $farmerId, array $d, array $items): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO declaration_chimique
                 (id_agriculteur, parcelle_id, parcelle_libelle, nom_produit_agricole, surface_ha, date_declaration, justificatif)
                 VALUES (:uid, :pid, :lib, :prod_agri, :surface, :date, :file)"
            );
            $stmt->execute([
                'uid'       => $farmerId,
                'pid'       => $d['parcelle_id'],
                'lib'       => $d['parcelle_libelle'],
                'prod_agri' => $d['nom_produit_agricole'],
                'surface'   => $d['surface_ha'],
                'date'      => $d['date_declaration'],
                'file'      => $d['justificatif'],
            ]);
            $declId = (int) $this->db->lastInsertId();

            $insertLine = $this->db->prepare(
                "INSERT INTO declaration_chimique_ligne
                 (declaration_id, produit_id, quantite, coefficient_applique, unite)
                 SELECT :decl, p.id, :q, p.coefficient_toxicite, p.unite
                 FROM produit_chimique p
                 WHERE p.id = :pid AND p.actif = 1"
            );

            foreach ($items as $item) {
                $insertLine->execute([
                    'decl' => $declId,
                    'q'    => $item['quantite'],
                    'pid'  => $item['produit_id'],
                ]);
                if ($insertLine->rowCount() !== 1) {
                    throw new RuntimeException("Produit chimique indisponible.");
                }
            }

            $this->db->commit();
            return $declId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function listDeclarations(?int $farmerId = null, bool $prioritizeBestGrade = false, bool $validatedOnly = false): array
    {
        $sql = "SELECT d.*, u.username AS agriculteur,
                       COUNT(l.id) AS nb_produits,
                       GROUP_CONCAT(CONCAT(p.nom, ' (', l.quantite, ' ', l.unite, ')') SEPARATOR ', ') AS details_produits
                FROM declaration_chimique d
                INNER JOIN users u ON u.id = d.id_agriculteur
                LEFT JOIN declaration_chimique_ligne l ON l.declaration_id = d.id
                LEFT JOIN produit_chimique p ON p.id = l.produit_id";

        $conditions = [];
        $params = [];
        if ($farmerId !== null) {
            $conditions[] = "d.id_agriculteur = :uid";
            $params['uid'] = $farmerId;
        }
        if ($validatedOnly) {
            $conditions[] = "d.statut = 'valide'";
        }
        if ($conditions !== []) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $sql .= " GROUP BY d.id ";

        if ($prioritizeBestGrade) {
            $sql .= " ORDER BY FIELD(COALESCE(d.note_eco, 'Z'), 'A', 'B', 'C', 'D', 'E', 'Z') ASC, COALESCE(d.score, 999999) ASC, d.created_at DESC";
        } else {
            $sql .= " ORDER BY d.created_at DESC";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function deleteDeclaration(int $id, ?int $farmerId = null): bool
    {
        $sql = "DELETE FROM declaration_chimique WHERE id = :id";
        $params = ['id' => $id];
        if ($farmerId !== null) {
            $sql .= " AND id_agriculteur = :uid AND statut = 'en_attente'";
            $params['uid'] = $farmerId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    public function calculateAndValidateScore(int $declarationId, int $adminId, array $seuils): bool
    {
        $stmt = $this->db->prepare("SELECT id, surface_ha FROM declaration_chimique WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $declarationId]);
        $decl = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$decl || (float) $decl['surface_ha'] <= 0) {
            return false;
        }

        $sumStmt = $this->db->prepare(
            "SELECT COALESCE(SUM(quantite * coefficient_applique), 0) AS total_charge
             FROM declaration_chimique_ligne
             WHERE declaration_id = :id"
        );
        $sumStmt->execute(['id' => $declarationId]);
        $charge = (float) $sumStmt->fetchColumn();

        $score = round($charge / (float) $decl['surface_ha'], 4);
        $note = $this->computeNote($score, $seuils);

        $upd = $this->db->prepare(
            "UPDATE declaration_chimique
             SET score = :score,
                 note_eco = :note,
                 statut = 'valide',
                 motif_refus = NULL,
                 calcule_par = :admin_id,
                 calcule_le = NOW()
             WHERE id = :id"
        );
        return $upd->execute([
            'score'    => $score,
            'note'     => $note,
            'admin_id' => $adminId,
            'id'       => $declarationId,
        ]);
    }

    public function refuseDeclaration(int $declarationId, int $adminId, string $motif): bool
    {
        $upd = $this->db->prepare(
            "UPDATE declaration_chimique
             SET statut = 'refuse',
                 motif_refus = :motif,
                 score = NULL,
                 note_eco = NULL,
                 calcule_par = :admin_id,
                 calcule_le = NOW()
             WHERE id = :id"
        );
        return $upd->execute([
            'motif'    => $motif !== '' ? $motif : 'Déclaration non conforme.',
            'admin_id' => $adminId,
            'id'       => $declarationId,
        ]);
    }

    private function computeNote(float $score, array $seuils): string
    {
        if ($score <= (float) ($seuils['A'] ?? 1.0)) {
            return 'A';
        }
        if ($score <= (float) ($seuils['B'] ?? 3.0)) {
            return 'B';
        }
        if ($score <= (float) ($seuils['C'] ?? 6.0)) {
            return 'C';
        }
        if ($score <= (float) ($seuils['D'] ?? 10.0)) {
            return 'D';
        }
        return 'E';
    }
}
