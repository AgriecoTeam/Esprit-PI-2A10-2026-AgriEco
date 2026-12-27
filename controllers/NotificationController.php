<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/NotificationModel.php';

// Notifications affichées dans le site (cloche du menu). Utilisable par tous les modules.
class NotificationController
{
    // 1. Ajouter une notification
    //    Pas de die() ici : une notification qui échoue ne doit pas bloquer l'action principale
    public function addNotification($notification)
    {
        $sql = "INSERT INTO notification (message, page, id_user)
                VALUES (:message, :page, :id_user)";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute([
                'message' => $notification->getMessage(),
                'page' => $notification->getPage(),
                'id_user' => $notification->getIdUser()
            ]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    // 2. Les 50 dernières notifications d'UN utilisateur, les plus récentes d'abord
    public function listeNotifications($idUser)
    {
        $sql = "SELECT * FROM notification
                WHERE id_user = :id_user
                ORDER BY date_creation DESC, id DESC
                LIMIT 50";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id_user' => $idUser]);
            return $req->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 3. Nombre de notifications non lues (chiffre affiché sur la cloche)
    //    Appelée sur toutes les pages : en cas d'erreur on renvoie 0, le site continue de marcher
    public function compterNonLues($idUser)
    {
        $sql = "SELECT COUNT(*) FROM notification WHERE id_user = :id_user AND lue = 0";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id_user' => $idUser]);
            return (int) $req->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    // 4. Une notification, seulement si elle appartient à l'utilisateur
    public function getNotification($id, $idUser)
    {
        $sql = "SELECT * FROM notification WHERE id = :id AND id_user = :id_user";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id, 'id_user' => $idUser]);
            return $req->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 5. Marquer une notification comme lue
    public function marquerLue($id, $idUser)
    {
        $sql = "UPDATE notification SET lue = 1 WHERE id = :id AND id_user = :id_user";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id' => $id, 'id_user' => $idUser]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // 6. Tout marquer comme lu
    public function marquerToutesLues($idUser)
    {
        $sql = "UPDATE notification SET lue = 1 WHERE id_user = :id_user AND lue = 0";
        $db = Database::getConnexion();
        try {
            $req = $db->prepare($sql);
            $req->execute(['id_user' => $idUser]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }
}
