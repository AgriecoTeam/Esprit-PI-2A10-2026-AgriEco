<?php

ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}

session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

header(
    "Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; img-src 'self' data:;"
);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/controllers/AccessControl.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DonController.php';

$timeout = 1800;

if (isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $timeout) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        session_start();
        session_regenerate_id(true);

        $_SESSION['message'] = "Your session has expired. Please login again.";
    }
}

$_SESSION['last_activity'] = time();

requireCsrf();

$db = Database::getInstance()->getConnection();

AccessControl::syncRoleFromDb($db);

$controller = new AuthController();
$donController = new DonController();

$action = $_GET['action'] ?? 'home';

if (!is_string($action)) {
    $action = 'home';
}

AccessControl::guard($action);

switch ($action) {

    case 'home':

        if (AccessControl::isAuthenticated()) {
            $role = AccessControl::currentRole();

            if ($role === 'admin') {
                header('Location: index.php?action=admin');
            } else {
                header('Location: index.php?action=dashboard');
            }
        } else {
            header('Location: index.php?action=login');
        }

        exit;

    case 'register':

        $controller->register();
        break;

    case 'login':

        $controller->login();
        break;

    case 'dashboard':

        AccessControl::requireAuth();

        $user = $controller->findById((int) $_SESSION['user_id']);

        if (!$user) {
            $_SESSION = [];
            session_regenerate_id(true);

            header('Location: index.php?action=login');
            exit;
        }

        require __DIR__ . '/views/user_space.php';
        break;

    case 'admin':

        AccessControl::requireRole('admin');

        $user = $controller->findById((int) $_SESSION['user_id']);

        if (!$user) {
            $_SESSION = [];
            session_regenerate_id(true);

            header('Location: index.php?action=login');
            exit;
        }

        $allUsers = $controller->getAllUsers();
        $totalUsers = $controller->countAllUsers();
        $totalAdmins = $controller->countByRole('admin');
        $totalRegular = $controller->countByRole('user');
        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/admin_space.php';
        break;

    case 'addUser':

        AccessControl::requireRole('admin');

        $error = '';
        $old = [
            'name' => '',
            'fam_name' => '',
            'phone_num' => '',
            'address' => '',
            'mail' => '',
            'role' => 'user',
            'user_type' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $controller->createUser($_POST);

                $_SESSION['message'] = 'User created successfully.';
                header('Location: index.php?action=admin');
                exit;
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
                $old = $_POST;
            }
        }

        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/user_add.php';
        break;

    case 'editUser':

        AccessControl::requireRole('admin');

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        }

        if (!$id || $id <= 0) {
            http_response_code(400);
            exit('Invalid user ID.');
        }

        $editUser = $controller->findById($id);

        if (!$editUser) {
            http_response_code(404);
            exit('User not found.');
        }

        $error = '';
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $controller->updateUser($id, $_POST);

                $_SESSION['message'] = 'User updated successfully.';
                header('Location: index.php?action=admin');
                exit;
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
                $old = $_POST;
            }
        }

        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/user_edit.php';
        break;

    case 'deleteUser':

        AccessControl::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            http_response_code(400);
            exit('Invalid user ID.');
        }

        if ($id === (int) $_SESSION['user_id']) {
            $_SESSION['message'] = 'You cannot delete your own account.';
            header('Location: index.php?action=admin');
            exit;
        }

        try {
            $controller->deleteUser($id);
            $_SESSION['message'] = 'User deleted successfully.';
        } catch (InvalidArgumentException $e) {
            $_SESSION['message'] = $e->getMessage();
        }

        header('Location: index.php?action=admin');
        exit;

    case 'don_list':

        $dons = $donController->listeDonsDisponibles();
        $produits = $donController->produitsDisponibles();
        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/dons/don_list.php';
        break;

    case 'don_propose':

        $erreurs = [];
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $donController->validerNonVendu($_POST);
            $erreurImage = $donController->controlerImage('image');
            if ($erreurImage !== '') {
                $erreurs['image'] = $erreurImage;
            }
            $old = $_POST;

            if (empty($erreurs)) {
                $nonVendu = new NonVenduModel(
                    null,
                    trim($_POST['produit']),
                    (float) str_replace(',', '.', $_POST['quantite_kg']),
                    trim($_POST['date_limite']),
                    'disponible',
                    (int) $_SESSION['user_id'],
                    $donController->enregistrerImage('image')
                );

                $donController->addNonVendu($nonVendu);
                $_SESSION['message'] = 'Votre don a bien été proposé.';
                header('Location: index.php?action=don_propose');
                exit;
            }
        }

        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/dons/don_propose.php';
        break;

    case 'don_demande':

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=don_list');
            exit;
        }

        $idDon = (int) ($_POST['id_non_vendu'] ?? 0);
        $idAssociation = (int) $_SESSION['user_id'];
        $don = $donController->getNonVendu($idDon);

        $erreurs = $donController->validerDemande($_POST, $don);

        if (empty($erreurs) && $donController->aDejaUneDemandeEnAttente($idDon, $idAssociation)) {
            $erreurs['doublon'] = 'Vous avez déjà une demande en attente pour ce don.';
        }

        if (empty($erreurs)) {
            $demande = new DemandeModel(
                null,
                (float) str_replace(',', '.', $_POST['quantite_kg']),
                'en_attente',
                '',
                $idDon,
                $idAssociation
            );
            $donController->addDemande($demande);
            $_SESSION['message'] = 'Votre demande a bien été envoyée.';
        } else {
            $_SESSION['message'] = implode(' ', $erreurs);
        }

        header('Location: index.php?action=don_list');
        exit;

    case 'don_demande_groupee':

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=don_list');
            exit;
        }

        $idAssociation = (int) $_SESSION['user_id'];
        $erreurs = $donController->validerDemandeGroupee($_POST);

        if (empty($erreurs)) {
            $produit = trim($_POST['produit']);
            $quantite = (float) str_replace(',', '.', $_POST['quantite_kg']);

            $dons = $donController->donsPourRepartition($produit, $idAssociation);
            $resultat = $donController->repartir($dons, $quantite);

            if (empty($resultat['parts'])) {
                $_SESSION['message'] = 'Aucun don disponible pour « ' . $produit . ' » (ou vous avez déjà une demande en attente sur ces dons).';
            } else {
                $donController->creerDemandesGroupees($resultat['parts'], $idAssociation);

                $details = [];
                foreach ($resultat['parts'] as $part) {
                    $details[] = $part['quantite_kg'] . ' kg chez ' . $part['agriculteur'];
                }
                $_SESSION['message'] = 'Demande envoyée : ' . implode(', ', $details) . '.';

                if ($resultat['manque'] > 0) {
                    $_SESSION['message'] .= ' Il manque ' . $resultat['manque'] . ' kg : pas assez de stock disponible.';
                }
            }
        } else {
            $_SESSION['message'] = implode(' ', $erreurs);
        }

        header('Location: index.php?action=don_list');
        exit;

    case 'don_mes_demandes':     // association : suivre ses demandes, annuler une demande en attente

        $idAssociation = (int) $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $demande = $donController->getDemande((int) ($_POST['id_demande'] ?? 0));

            // règle : seulement MA demande, et seulement si elle est encore en attente
            if (!$demande || (int) $demande['id_association'] !== $idAssociation
                || $demande['statut'] !== 'en_attente') {
                $_SESSION['message'] = 'Cette demande ne peut pas être annulée.';
            } else {
                $donController->deleteDemande($demande['id']);
                $_SESSION['message'] = 'Votre demande a été annulée.';
            }
            header('Location: index.php?action=don_mes_demandes');
            exit;
        }

        $mesDemandes = $donController->listeDemandesAssociation($idAssociation);
        $csrfToken = getCsrfToken();
        require __DIR__ . '/views/dons/don_mes_demandes.php';
        break;

    case 'don_suivi':

        $idAgriculteur = (int) $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $demande = $donController->getDemande((int) ($_POST['id_demande'] ?? 0));
            $don = $demande
                ? $donController->getNonVendu($demande['id_non_vendu'])
                : null;

            if (
                !$don
                || (int) $don['id_agriculteur'] !== $idAgriculteur
                || $demande['statut'] !== 'en_attente'
            ) {
                $_SESSION['message'] = 'Action impossible sur cette demande.';
            } elseif (($_POST['reponse'] ?? '') === 'acceptee') {
                if ((float) $demande['quantite_kg'] > (float) $don['quantite_kg']) {
                    $_SESSION['message'] = 'Stock insuffisant pour accepter.';
                } else {
                    $donController->accepterDemande($demande, $don);
                    $_SESSION['message'] = 'Demande acceptée, stock mis à jour.';
                }
            } else {
                $donController->refuserDemande($demande['id']);
                $_SESSION['message'] = 'Demande refusée.';
            }

            header('Location: index.php?action=don_suivi');
            exit;
        }

        $mesDons = $donController->listeDonsAgriculteur($idAgriculteur);
        $demandesRecues = $donController->listeDemandesRecues($idAgriculteur);
        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/dons/don_suivi.php';
        break;

    case 'don_modifier':

        $idAgriculteur = (int) $_SESSION['user_id'];
        $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
        $don = $donController->getNonVendu($id);

        if (!$don || (int) $don['id_agriculteur'] !== $idAgriculteur) {
            $_SESSION['message'] = 'Don introuvable ou accès refusé.';
            header('Location: index.php?action=don_suivi');
            exit;
        }

        $erreurs = [];
        $old = $don;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $erreurs = $donController->validerNonVendu($_POST);
            $erreurImage = $donController->controlerImage('image');
            if ($erreurImage !== '') {
                $erreurs['image'] = $erreurImage;
            }
            $old = array_merge($don, $_POST);

            if (empty($erreurs)) {
                $quantite = (float) str_replace(',', '.', $_POST['quantite_kg']);
                $statut = ($quantite <= 0) ? 'epuise' : 'disponible';

                // nouvelle image : on la range et on supprime l'ancienne ; sinon on garde l'ancienne
                $image = $don['image'];
                $nouvelleImage = $donController->enregistrerImage('image');
                if ($nouvelleImage !== null) {
                    $donController->supprimerImage($image);
                    $image = $nouvelleImage;
                }

                $nonVendu = new NonVenduModel(
                    $id,
                    trim($_POST['produit']),
                    $quantite,
                    trim($_POST['date_limite']),
                    $statut,
                    $idAgriculteur,
                    $image
                );

                $donController->updateNonVendu($nonVendu, $id);
                $_SESSION['message'] = 'Votre don a bien été modifié.';
                header('Location: index.php?action=don_suivi');
                exit;
            }
        }

        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/dons/don_modifier.php';
        break;

    case 'admin_dons':

        $dons = $donController->listeNonVendus();
        $demandes = $donController->listeDemandes();
        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/dons/admin_dons.php';
        break;

    case 'admin_don_delete':

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_dons');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $donController->deleteNonVendu($id);
            $_SESSION['message'] = 'Don supprimé avec succès.';
        }

        header('Location: index.php?action=admin_dons');
        exit;

    case 'admin_demande_delete':

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin_dons');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $donController->deleteDemande($id);
            $_SESSION['message'] = 'Demande supprimée avec succès.';
        }

        header('Location: index.php?action=admin_dons');
        exit;

    case 'logout':

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header('Location: index.php?action=login');
        exit;

    default:

        http_response_code(404);
        echo "Page not found.";
        break;
}