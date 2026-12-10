
<?php

require_once __DIR__ . '/../config/database.php';

class ParcelleRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllByExploitation($idExp, $farmerId)
    {
        $sql = "SELECT parcelle.*
                FROM parcelle
                INNER JOIN exploitation
                ON parcelle.id_exp = exploitation.id_exp
                WHERE parcelle.id_exp = :id_exp
                AND exploitation.id_agr = :id_agr
                ORDER BY parcelle.id_parc DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_exp' => $idExp,
            'id_agr' => $farmerId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById($idParc, $farmerId)
    {
        $sql = "SELECT parcelle.*
                FROM parcelle
                INNER JOIN exploitation
                ON parcelle.id_exp = exploitation.id_exp
                WHERE parcelle.id_parc = :id_parc
                AND exploitation.id_agr = :id_agr";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_parc' => $idParc,
            'id_agr' => $farmerId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getSizeSummary($idExp, $farmerId)
    {
        $sql = "SELECT exploitation.taille_exp,
                COALESCE(SUM(parcelle.taille_parc), 0) AS taille_utilisee
                FROM exploitation
                LEFT JOIN parcelle
                ON exploitation.id_exp = parcelle.id_exp
                WHERE exploitation.id_exp = :id_exp
                AND exploitation.id_agr = :id_agr
                GROUP BY exploitation.id_exp";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_exp' => $idExp,
            'id_agr' => $farmerId
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return false;
        }

        $result['taille_restante'] =
            $result['taille_exp'] - $result['taille_utilisee'];

        return $result;
    }

    public function create($idExp, $farmerId, $tailleParc, $contentParc)
    {
        $this->db->beginTransaction();

        try {
            $check = $this->db->prepare(
                "SELECT taille_exp FROM exploitation
                 WHERE id_exp = :id_exp
                 AND id_agr = :id_agr
                 FOR UPDATE"
            );

            $check->execute([
                'id_exp' => $idExp,
                'id_agr' => $farmerId
            ]);

            $exploitation = $check->fetch(PDO::FETCH_ASSOC);

            if (!$exploitation) {
                $this->db->rollBack();
                return false;
            }

            $summary = $this->getSizeSummary($idExp, $farmerId);

            if ($summary['taille_utilisee'] + $tailleParc > $exploitation['taille_exp']) {
                $this->db->rollBack();
                return false;
            }

            $sql = "INSERT INTO parcelle
                    (id_exp, taille_parc, content_parc)
                    VALUES (:id_exp, :taille_parc, :content_parc)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'id_exp' => $idExp,
                'taille_parc' => $tailleParc,
                'content_parc' => $contentParc
            ]);

            $this->db->commit();

            return true;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function update($idParc, $farmerId, $tailleParc, $contentParc)
    {
        $this->db->beginTransaction();

        try {
            $check = $this->db->prepare(
                "SELECT exploitation.id_exp, exploitation.taille_exp
                 FROM parcelle
                 INNER JOIN exploitation
                 ON parcelle.id_exp = exploitation.id_exp
                 WHERE parcelle.id_parc = :id_parc
                 AND exploitation.id_agr = :id_agr
                 FOR UPDATE"
            );

            $check->execute([
                'id_parc' => $idParc,
                'id_agr' => $farmerId
            ]);

            $parcelle = $check->fetch(PDO::FETCH_ASSOC);

            if (!$parcelle) {
                $this->db->rollBack();
                return false;
            }

            $summary = $this->getSizeSummary(
                $parcelle['id_exp'],
                $farmerId
            );

            $newTotal = $summary['taille_utilisee']
                - $this->getCurrentSize($idParc)
                + $tailleParc;

            if ($newTotal > $parcelle['taille_exp']) {
                $this->db->rollBack();
                return false;
            }

            $sql = "UPDATE parcelle
                    SET taille_parc = :taille_parc,
                        content_parc = :content_parc
                    WHERE id_parc = :id_parc";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'taille_parc' => $tailleParc,
                'content_parc' => $contentParc,
                'id_parc' => $idParc
            ]);

            $this->db->commit();

            return true;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    private function getCurrentSize($idParc)
    {
        $stmt = $this->db->prepare(
            "SELECT taille_parc FROM parcelle WHERE id_parc = :id_parc"
        );

        $stmt->execute([
            'id_parc' => $idParc
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function delete($idParc, $farmerId)
    {
        $sql = "DELETE parcelle
                FROM parcelle
                INNER JOIN exploitation
                ON parcelle.id_exp = exploitation.id_exp
                WHERE parcelle.id_parc = :id_parc
                AND exploitation.id_agr = :id_agr";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id_parc' => $idParc,
            'id_agr' => $farmerId
        ]);
    }

    public function getAllForAdmin()
    {
        $sql = "SELECT parcelle.*,
                exploitation.adresse,
                exploitation.taille_exp,
                users.name,
                users.fam_name,
                users.mail
                FROM parcelle
                INNER JOIN exploitation
                ON parcelle.id_exp = exploitation.id_exp
                INNER JOIN users
                ON exploitation.id_agr = users.id
                ORDER BY parcelle.id_parc DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByIdForAdmin($idParc)
    {
        $sql = "SELECT parcelle.*,
                exploitation.adresse,
                exploitation.taille_exp,
                exploitation.id_agr,
                users.name,
                users.fam_name,
                users.mail
                FROM parcelle
                INNER JOIN exploitation
                ON parcelle.id_exp = exploitation.id_exp
                INNER JOIN users
                ON exploitation.id_agr = users.id
                WHERE parcelle.id_parc = :id_parc";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_parc' => $idParc
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getSizeSummaryForAdmin($idExp)
    {
        $sql = "SELECT exploitation.taille_exp,
                COALESCE(SUM(parcelle.taille_parc), 0) AS taille_utilisee
                FROM exploitation
                LEFT JOIN parcelle
                ON exploitation.id_exp = parcelle.id_exp
                WHERE exploitation.id_exp = :id_exp
                GROUP BY exploitation.id_exp";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_exp' => $idExp
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return false;
        }

        $result['taille_restante'] =
            $result['taille_exp'] - $result['taille_utilisee'];

        return $result;
    }

    public function createForAdmin($idExp, $tailleParc, $contentParc)
    {
        $this->db->beginTransaction();

        try {
            $check = $this->db->prepare(
                "SELECT taille_exp FROM exploitation
                 WHERE id_exp = :id_exp
                 FOR UPDATE"
            );

            $check->execute([
                'id_exp' => $idExp
            ]);

            $exploitation = $check->fetch(PDO::FETCH_ASSOC);

            if (!$exploitation) {
                $this->db->rollBack();
                return false;
            }

            $summary = $this->getSizeSummaryForAdmin($idExp);

            if ($summary['taille_utilisee'] + $tailleParc > $exploitation['taille_exp']) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "INSERT INTO parcelle
                 (id_exp, taille_parc, content_parc)
                 VALUES (:id_exp, :taille_parc, :content_parc)"
            );

            $stmt->execute([
                'id_exp' => $idExp,
                'taille_parc' => $tailleParc,
                'content_parc' => $contentParc
            ]);

            $this->db->commit();

            return true;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function updateForAdmin($idParc, $tailleParc, $contentParc)
    {
        $this->db->beginTransaction();

        try {
            $check = $this->db->prepare(
                "SELECT exploitation.id_exp, exploitation.taille_exp
                 FROM parcelle
                 INNER JOIN exploitation
                 ON parcelle.id_exp = exploitation.id_exp
                 WHERE parcelle.id_parc = :id_parc
                 FOR UPDATE"
            );

            $check->execute([
                'id_parc' => $idParc
            ]);

            $parcelle = $check->fetch(PDO::FETCH_ASSOC);

            if (!$parcelle) {
                $this->db->rollBack();
                return false;
            }

            $summary = $this->getSizeSummaryForAdmin($parcelle['id_exp']);

            $newTotal = $summary['taille_utilisee']
                - $this->getCurrentSize($idParc)
                + $tailleParc;

            if ($newTotal > $parcelle['taille_exp']) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare(
                "UPDATE parcelle
                 SET taille_parc = :taille_parc,
                     content_parc = :content_parc
                 WHERE id_parc = :id_parc"
            );

            $stmt->execute([
                'taille_parc' => $tailleParc,
                'content_parc' => $contentParc,
                'id_parc' => $idParc
            ]);

            $this->db->commit();

            return true;

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    public function deleteForAdmin($idParc)
    {
        $stmt = $this->db->prepare(
            "DELETE FROM parcelle WHERE id_parc = :id_parc"
        );

        return $stmt->execute([
            'id_parc' => $idParc
        ]);
    }
}

