<?php

declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https://*.tile.openstreetmap.org;");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const BASE_URL = '/agrieco';
const SESSION_TIMEOUT = 1800;

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/DonController.php';

function redirect(string $action, array $params = []): void
{
    $query = http_build_query(['action' => $action] + $params);
    header('Location: ' . BASE_URL . '/index.php?' . $query);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flattenErrors(array $errors): string
{
    return implode(' ', array_map('strval', array_values($errors)));
}

function inputString(array $source, string $key): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : '';
}

// Module 6 : vérifie le jeton CSRF de tout formulaire POST du module anti-gaspillage
function requireDonCsrf(AuthController $authController, bool $isPost, array $post): void
{
    if ($isPost && !$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('403 Forbidden : jeton CSRF invalide.');
    }
}

function requireAdminAccess(AuthController $authController): void
{
    if (!$authController->isAuthenticated()) {
        setFlash('warning', 'Please log in to continue.');
        redirect('login');
    }

    $authController->requireRole('admin');
}

function render(AuthController $authController, string $view, array $data = [], string $layout = 'layout'): void
{
    $data['authController'] = $authController;
    $data['csrfToken'] = $authController->getCsrfToken();

    if (!array_key_exists('flash', $data)) {
        $data['flash'] = $_SESSION['flash'] ?? null;
    }
    unset($_SESSION['flash']);

    extract($data, EXTR_SKIP);

    $viewFile = __DIR__ . '/views/' . $view . '.php';

    ob_start();
    if (is_file($viewFile)) {
        require $viewFile;
    } else {
        echo '<section class="container section"><div class="card"><h1>'
            . htmlspecialchars((string) ($pageTitle ?? 'AgriEco'), ENT_QUOTES, 'UTF-8')
            . '</h1><p>The requested content is not available.</p></div></section>';
    }
    $content = ob_get_clean();

    require __DIR__ . '/views/' . $layout . '.php';
}

try {
    $authController = new AuthController();
    $userController = new UserController($authController);
    $donController = new DonController();
} catch (RuntimeException $e) {
    http_response_code(500);
    exit('Service temporarily unavailable.');
}

if (isset($_SESSION['user_id'])) {
    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);

    if (time() - $lastActivity > SESSION_TIMEOUT) {
        $authController->logout();
        redirect('login', ['expired' => 1]);
    }

    $_SESSION['last_activity'] = time();
}

$action = $_GET['action'] ?? 'home';
$action = is_string($action) ? $action : 'home';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$post = array_filter($_POST, 'is_string');

switch ($action) {
    case 'home':
        render($authController, 'home', [
            'pageTitle' => 'AgriEco | Du champ au client, sans intermédiaire',
            'currentPage' => 'home',
        ]);
        break;

    case 'register':
        if ($authController->isAuthenticated()) {
            redirect('dashboard');
        }

        $errors = [];
        $old = ['username' => '', 'email' => '', 'role' => 'client'];

        if ($isPost) {
            $old = [
                'username' => inputString($post, 'username'),
                'email' => inputString($post, 'email'),
                'role' => inputString($post, 'role') ?: 'client',
            ];

            $result = $authController->register($post);

            if ($result['success']) {
                redirect('login', ['registered' => 1]);
            }

            $errors = $result['errors'];
        }

        render($authController, 'register', [
            'pageTitle' => 'Register | AgriEco',
            'currentPage' => 'register',
            'errors' => $errors,
            'old' => $old,
        ]);
        break;

    case 'login':
        if ($authController->isAuthenticated()) {
            redirect($authController->hasRole('admin') ? 'admin' : 'dashboard');
        }

        $errors = [];
        $old = ['email' => ''];
        $data = [
            'pageTitle' => 'Login | AgriEco',
            'currentPage' => 'login',
        ];

        if ($isPost) {
            $old['email'] = inputString($post, 'email');

            $result = $authController->login($post);

            if ($result['success']) {
                setFlash('success', 'Welcome back, ' . (string) ($_SESSION['username'] ?? '') . '.');
                redirect($authController->hasRole('admin') ? 'admin' : 'dashboard');
            }

            $errors = $result['errors'];
        } elseif (isset($_GET['expired'])) {
            $data['flash'] = ['type' => 'warning', 'message' => 'Your session expired due to inactivity. Please log in again.'];
        } elseif (isset($_GET['logged_out'])) {
            $data['flash'] = ['type' => 'info', 'message' => 'You have been logged out.'];
        }

        $data['errors'] = $errors;
        $data['old'] = $old;

        render($authController, 'login', $data);
        break;

    case 'logout':
        if ($isPost && $authController->verifyCsrfToken(isset($post['csrf_token']) ? $post['csrf_token'] : null)) {
            $authController->logout();
            redirect('login', ['logged_out' => 1]);
        }

        redirect('home');
        break;

    case 'dashboard':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to access your dashboard.');
            redirect('login');
        }

        $user = $authController->findById((int) $_SESSION['user_id']);

        if ($user === null) {
            $authController->logout();
            redirect('login');
        }

        render($authController, 'user_space', [
            'pageTitle' => 'Dashboard | AgriEco',
            'currentPage' => 'dashboard',
            'user' => $user,
            'canWrite' => $authController->canWrite(),
        ]);
        break;

    case 'admin':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to continue.');
            redirect('login');
        }

        $authController->requireRole('admin');

        $roles = ['agriculteur', 'client', 'association', 'admin'];
        $roleCounts = [];

        foreach ($roles as $role) {
            $roleCounts[$role] = $authController->countByRole($role);
        }

        render($authController, 'admin_space', [
            'pageTitle' => 'Admin Panel | AgriEco',
            'currentPage' => 'admin',
            'adminSection' => 'User Management',
            'users' => $authController->getAllUsers(),
            'totalUsers' => $authController->countAllUsers(),
            'roleCounts' => $roleCounts,
            'roles' => $roles,
        ], 'layout_admin');
        break;

    case 'update_access':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to continue.');
            redirect('login');
        }

        $authController->requireRole('admin');

        if (!$isPost) {
            redirect('admin');
        }

        $result = $authController->updateUserAccess($post);

        if ($result['success']) {
            setFlash('success', 'User access updated successfully.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }

        redirect($authController->hasRole('admin') ? 'admin' : 'dashboard');
        break;

    case 'users':
        requireAdminAccess($authController);

        $search = inputString($_GET, 'search');
        $roleFilter = inputString($_GET, 'role');
        $page = (int) (filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
        $listData = $userController->listUsers($search, $roleFilter, $page);

        render($authController, 'users/index', [
            'pageTitle' => 'Users | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'Users',
            'users' => $listData['users'],
            'filteredTotal' => $listData['total'],
            'page' => $listData['page'],
            'perPage' => $listData['perPage'],
            'totalPages' => $listData['totalPages'],
            'search' => $listData['search'],
            'roleFilter' => $listData['role'],
            'totalUsers' => $userController->countAllUsers(),
            'roleCounts' => $userController->getRoleCounts(),
            'roles' => $userController->getRoles(),
        ], 'layout_admin');
        break;

    case 'users_show':
        requireAdminAccess($authController);

        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $userController->showUser($id);

        if (!$result['success']) {
            setFlash('error', flattenErrors($result['errors']));
            redirect('users');
        }

        $targetUser = $result['user'];
        $deleteCheck = $userController->canDeleteUser($targetUser);

        render($authController, 'users/show', [
            'pageTitle' => 'User Details | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'User Details',
            'user' => $targetUser,
            'canDelete' => $deleteCheck['allowed'],
            'deleteBlockReason' => $deleteCheck['reason'],
        ], 'layout_admin');
        break;

    case 'users_create':
        requireAdminAccess($authController);

        render($authController, 'users/form', [
            'pageTitle' => 'Add User | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'Add User',
            'isEdit' => false,
            'roles' => $userController->getRoles(),
            'errors' => [],
            'old' => ['username' => '', 'email' => '', 'role' => 'client', 'can_write' => '1'],
        ], 'layout_admin');
        break;

    case 'users_store':
        requireAdminAccess($authController);

        if (!$isPost) {
            redirect('users_create');
        }

        $result = $userController->createUser($post);

        if ($result['success']) {
            setFlash('success', 'User created successfully.');
            redirect('users');
        }

        render($authController, 'users/form', [
            'pageTitle' => 'Add User | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'Add User',
            'isEdit' => false,
            'roles' => $userController->getRoles(),
            'errors' => $result['errors'],
            'old' => [
                'username' => inputString($post, 'username'),
                'email' => inputString($post, 'email'),
                'role' => inputString($post, 'role') ?: 'client',
                'can_write' => inputString($post, 'can_write') !== '' ? inputString($post, 'can_write') : '1',
            ],
        ], 'layout_admin');
        break;

    case 'users_edit':
        requireAdminAccess($authController);

        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $targetUser = $userController->findById($id);

        if ($targetUser === null) {
            setFlash('error', 'User not found.');
            redirect('users');
        }

        $isLastAdmin = $targetUser->getRole() === 'admin' && $userController->countAdmins() <= 1;

        render($authController, 'users/form', [
            'pageTitle' => 'Edit User | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'Edit User',
            'isEdit' => true,
            'userId' => $id,
            'isLastAdmin' => $isLastAdmin,
            'roles' => $userController->getRoles(),
            'errors' => [],
            'old' => [
                'username' => $targetUser->getUsername(),
                'email' => $targetUser->getEmail(),
                'role' => $targetUser->getRole(),
                'can_write' => $targetUser->getCanWrite() ? '1' : '0',
            ],
        ], 'layout_admin');
        break;

    case 'users_update':
        requireAdminAccess($authController);

        if (!$isPost) {
            redirect('users');
        }

        $id = (int) (filter_var($_GET['id'] ?? ($post['id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $userController->updateUser($id, $post);

        if ($result['success']) {
            setFlash('success', 'User updated successfully.');
            redirect($authController->hasRole('admin') ? 'users' : 'dashboard');
        }

        $targetUser = $userController->findById($id);
        if ($targetUser === null) {
            setFlash('error', flattenErrors($result['errors']));
            redirect('users');
        }

        $isLastAdmin = $targetUser->getRole() === 'admin' && $userController->countAdmins() <= 1;

        render($authController, 'users/form', [
            'pageTitle' => 'Edit User | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'Edit User',
            'isEdit' => true,
            'userId' => $id,
            'isLastAdmin' => $isLastAdmin,
            'roles' => $userController->getRoles(),
            'errors' => $result['errors'],
            'old' => [
                'username' => inputString($post, 'username'),
                'email' => inputString($post, 'email'),
                'role' => inputString($post, 'role') ?: $targetUser->getRole(),
                'can_write' => inputString($post, 'can_write') !== '' ? inputString($post, 'can_write') : ($targetUser->getCanWrite() ? '1' : '0'),
            ],
        ], 'layout_admin');
        break;

    case 'users_delete':
        requireAdminAccess($authController);

        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $targetUser = $userController->findById($id);

        if ($targetUser === null) {
            setFlash('error', 'User not found.');
            redirect('users');
        }

        $deleteCheck = $userController->canDeleteUser($targetUser);

        render($authController, 'users/delete', [
            'pageTitle' => 'Delete User | AgriEco',
            'currentPage' => 'users',
            'adminSection' => 'Delete User',
            'user' => $targetUser,
            'canDelete' => $deleteCheck['allowed'],
            'deleteBlockReason' => $deleteCheck['reason'],
        ], 'layout_admin');
        break;

    case 'users_destroy':
        requireAdminAccess($authController);

        if (!$isPost) {
            redirect('users');
        }

        $id = (int) (filter_var($_GET['id'] ?? ($post['id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $userController->deleteUser($id, $post);

        if ($result['success']) {
            setFlash('success', 'User deleted successfully.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }

        redirect('users');
        break;

    case 'users_toggle_status':
        requireAdminAccess($authController);

        if (!$isPost) {
            redirect('users');
        }

        $id = (int) (filter_var($post['user_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $userController->toggleStatus($id, $post);

        if ($result['success']) {
            setFlash('success', 'User status updated successfully.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }

        if (inputString($post, 'redirect_to') === 'show' && $id > 0) {
            redirect('users_show', ['id' => $id]);
        }

        $redirectParams = [];
        $search = inputString($post, 'search');
        $role = inputString($post, 'role');
        $page = (int) (filter_var($post['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);

        if ($search !== '') {
            $redirectParams['search'] = $search;
        }
        if ($role !== '') {
            $redirectParams['role'] = $role;
        }
        if ($page > 1) {
            $redirectParams['page'] = $page;
        }

        redirect('users', $redirectParams);
        break;

    // ------------------------------------------------ Module 6 : anti-gaspillage
    case 'don_list':

        $authController->requireRole('association');
        requireDonCsrf($authController, $isPost, $post);

        $filtres = [
            'recherche' => inputString($_GET, 'recherche'),
            'stock_min' => inputString($_GET, 'stock_min'),
            'date_max' => inputString($_GET, 'date_max'),
            'tri' => inputString($_GET, 'tri') ?: 'date_asc',
            'ma_lat' => inputString($_GET, 'ma_lat'),
            'ma_lng' => inputString($_GET, 'ma_lng'),
        ];
        $erreursFiltres = $donController->validerFiltresDons($filtres);

        $dons = empty($erreursFiltres)
            ? $donController->rechercherDonsDisponibles($filtres)
            : $donController->listeDonsDisponibles();
        $produits = $donController->produitsDisponibles();
        $positionFournie = empty($erreursFiltres) && $filtres['ma_lat'] !== '' && $filtres['ma_lng'] !== '';
        $marqueursCarte = $donController->preparerMarqueursCarte($dons);

        render($authController, 'dons/don_list', [
            'pageTitle' => 'Dons disponibles | AgriEco',
            'currentPage' => 'don_list',
            'dons' => $dons,
            'produits' => $produits,
            'filtres' => $filtres,
            'erreursFiltres' => $erreursFiltres,
            'positionFournie' => $positionFournie,
            'marqueursCarte' => $marqueursCarte,
            'extraScripts' => ['public/js/validation.js', 'public/libs/leaflet/leaflet.js', 'public/js/carte-dons.js'],
        ]);
        break;

    case 'don_propose':

        $authController->requireRole('agriculteur');
        requireDonCsrf($authController, $isPost, $post);

        $erreurs = [];
        $old = [];

        if ($isPost) {
            $erreurs = $donController->validerNonVendu($post);
            $erreurImage = $donController->controlerImage('image');
            if ($erreurImage !== '') {
                $erreurs['image'] = $erreurImage;
            }
            $old = $post;

            if (empty($erreurs)) {
                $latSaisie = trim((string) ($post['latitude'] ?? ''));
                $lngSaisie = trim((string) ($post['longitude'] ?? ''));
                $latitude = $latSaisie !== '' ? (float) str_replace(',', '.', $latSaisie) : null;
                $longitude = $lngSaisie !== '' ? (float) str_replace(',', '.', $lngSaisie) : null;

                $nonVendu = new NonVenduModel(
                    null,
                    trim($post['produit']),
                    (float) str_replace(',', '.', $post['quantite_kg']),
                    trim($post['date_limite']),
                    'disponible',
                    (int) $_SESSION['user_id'],
                    $donController->enregistrerImage('image'),
                    0,
                    $latitude,
                    $longitude
                );

                $donController->addNonVendu($nonVendu);
                setFlash('success', 'Votre don a bien été proposé.');
                redirect('don_propose');
            }
        }

        render($authController, 'dons/don_propose', [
            'pageTitle' => 'Proposer un don | AgriEco',
            'currentPage' => 'don_propose',
            'erreurs' => $erreurs,
            'old' => $old,
            'extraScripts' => ['public/js/validation.js', 'public/libs/leaflet/leaflet.js', 'public/js/carte-dons.js'],
        ]);
        break;

    case 'don_demande':

        $authController->requireRole('association');
        requireDonCsrf($authController, $isPost, $post);

        if (!$isPost) {
            redirect('don_list');
        }

        $idDon = (int) ($post['id_non_vendu'] ?? 0);
        $idAssociation = (int) $_SESSION['user_id'];
        $don = $donController->getNonVendu($idDon);

        $erreurs = $donController->validerDemande($post, $don);

        if (empty($erreurs) && $donController->aDejaUneDemandeEnAttente($idDon, $idAssociation)) {
            $erreurs['doublon'] = 'Vous avez déjà une demande en attente pour ce don.';
        }

        if (empty($erreurs)) {
            $demande = new DemandeModel(
                null,
                (float) str_replace(',', '.', $post['quantite_kg']),
                'en_attente',
                '',
                $idDon,
                $idAssociation
            );
            $donController->addDemande($demande);
            setFlash('success', 'Votre demande a bien été envoyée.');
        } else {
            setFlash('error', implode(' ', $erreurs));
        }

        redirect('don_list');

    case 'don_demande_groupee':

        $authController->requireRole('association');
        requireDonCsrf($authController, $isPost, $post);

        if (!$isPost) {
            redirect('don_list');
        }

        $idAssociation = (int) $_SESSION['user_id'];
        $erreurs = $donController->validerDemandeGroupee($post);

        if (empty($erreurs)) {
            $produit = trim($post['produit']);
            $quantite = (float) str_replace(',', '.', $post['quantite_kg']);

            $dons = $donController->donsPourRepartition($produit, $idAssociation);
            $resultat = $donController->repartir($dons, $quantite);

            if (empty($resultat['parts'])) {
                setFlash('error', 'Aucun don disponible pour « ' . $produit . ' » (ou vous avez déjà une demande en attente sur ces dons).');
            } else {
                $donController->creerDemandesGroupees($resultat['parts'], $idAssociation);

                $details = [];
                foreach ($resultat['parts'] as $part) {
                    $details[] = $part['quantite_kg'] . ' kg chez ' . $part['agriculteur'];
                }
                $message = 'Demande envoyée : ' . implode(', ', $details) . '.';

                if ($resultat['manque'] > 0) {
                    $message .= ' Il manque ' . $resultat['manque'] . ' kg : pas assez de stock disponible.';
                }
                setFlash($resultat['manque'] > 0 ? 'warning' : 'success', $message);
            }
        } else {
            setFlash('error', implode(' ', $erreurs));
        }

        redirect('don_list');

    case 'don_mes_demandes':     // association : suivre ses demandes, annuler une demande en attente

        $authController->requireRole('association');
        requireDonCsrf($authController, $isPost, $post);

        $idAssociation = (int) $_SESSION['user_id'];

        if ($isPost) {
            $demande = $donController->getDemande((int) ($post['id_demande'] ?? 0));

            // règle : seulement MA demande, et seulement si elle est encore en attente
            if (!$demande || (int) $demande['id_association'] !== $idAssociation
                || $demande['statut'] !== 'en_attente') {
                setFlash('error', 'Cette demande ne peut pas être annulée.');
            } else {
                $donController->deleteDemande($demande['id']);
                setFlash('success', 'Votre demande a été annulée.');
            }
            redirect('don_mes_demandes');
        }

        $mesDemandes = $donController->listeDemandesAssociation($idAssociation);
        render($authController, 'dons/don_mes_demandes', [
            'pageTitle' => 'Mes demandes | AgriEco',
            'currentPage' => 'don_mes_demandes',
            'mesDemandes' => $mesDemandes,
            'extraScripts' => ['public/js/confirmation.js'],
        ]);
        break;

    case 'don_qr':

        $authController->requireRole('association');

        $idAssociation = (int) $_SESSION['user_id'];
        $idDemande = (int) ($_GET['id'] ?? 0);
        $demande = $donController->getDemande($idDemande);

        if (
            !$demande
            || (int) $demande['id_association'] !== $idAssociation
            || $demande['statut'] !== 'acceptee'
            || empty($demande['code_retrait'])
        ) {
            http_response_code(403);
            exit('403 Forbidden : accès refusé à ce bon de retrait.');
        }

        header('Content-Type: image/png');
        header('Cache-Control: private, no-store');
        echo $donController->genererQrPng($demande['code_retrait']);
        exit;

    case 'don_suivi':

        $authController->requireRole('agriculteur');
        requireDonCsrf($authController, $isPost, $post);

        $idAgriculteur = (int) $_SESSION['user_id'];

        if ($isPost) {
            $demande = $donController->getDemande((int) ($post['id_demande'] ?? 0));
            $don = $demande
                ? $donController->getNonVendu($demande['id_non_vendu'])
                : null;

            if (
                !$don
                || (int) $don['id_agriculteur'] !== $idAgriculteur
                || $demande['statut'] !== 'en_attente'
            ) {
                setFlash('error', 'Action impossible sur cette demande.');
            } elseif (($post['reponse'] ?? '') === 'acceptee') {
                if ((float) $demande['quantite_kg'] > (float) $don['quantite_kg']) {
                    setFlash('error', 'Stock insuffisant pour accepter.');
                } else {
                    $codeRetrait = $donController->accepterDemande($demande, $don);
                    if ($donController->notifierAcceptation($demande['id'], $codeRetrait)) {
                        setFlash('success', 'Demande acceptée, stock mis à jour et e-mail envoyé.');
                    } else {
                        setFlash('warning', "Demande acceptée, mais l'e-mail n'a pas pu être envoyé.");
                    }
                }
            } else {
                $donController->refuserDemande($demande['id']);
                if ($donController->notifierRefus($demande['id'])) {
                    setFlash('success', 'Demande refusée et notification envoyée.');
                } else {
                    setFlash('warning', "Demande refusée, mais l'e-mail n'a pas pu être envoyé.");
                }
            }

            redirect('don_suivi');
        }

        $mesDons = $donController->listeDonsAgriculteur($idAgriculteur);
        $demandesRecues = $donController->listeDemandesRecues($idAgriculteur);

        render($authController, 'dons/don_suivi', [
            'pageTitle' => 'Mes dons | AgriEco',
            'currentPage' => 'don_suivi',
            'mesDons' => $mesDons,
            'demandesRecues' => $demandesRecues,
            'extraScripts' => ['public/js/validation.js'],
        ]);
        break;

    case 'don_retrait':

        $authController->requireRole('agriculteur');
        requireDonCsrf($authController, $isPost, $post);

        if (!$isPost) {
            redirect('don_suivi');
        }

        $erreurs = $donController->validerCodeRetrait($post);
        if (!empty($erreurs)) {
            setFlash('error', implode(' ', $erreurs));
            redirect('don_suivi');
        }

        $resultat = $donController->confirmerRetrait($post['code_retrait'], (int) $_SESSION['user_id']);
        setFlash($resultat['succes'] ? 'success' : 'error', $resultat['message']);
        redirect('don_suivi');

    case 'don_modifier':

        $authController->requireRole('agriculteur');
        requireDonCsrf($authController, $isPost, $post);

        $idAgriculteur = (int) $_SESSION['user_id'];
        $id = (int) ($_GET['id'] ?? $post['id'] ?? 0);
        $don = $donController->getNonVendu($id);

        if (!$don || (int) $don['id_agriculteur'] !== $idAgriculteur) {
            setFlash('error', 'Don introuvable ou accès refusé.');
            redirect('don_suivi');
        }

        $erreurs = [];
        $old = $don;

        if ($isPost) {
            $erreurs = $donController->validerNonVendu($post);
            $erreurImage = $donController->controlerImage('image');
            if ($erreurImage !== '') {
                $erreurs['image'] = $erreurImage;
            }
            $old = array_merge($don, $post);

            if (empty($erreurs)) {
                $quantite = (float) str_replace(',', '.', $post['quantite_kg']);
                $statut = ($quantite <= 0) ? 'epuise' : 'disponible';

                // nouvelle image : on la range et on supprime l'ancienne ; sinon on garde l'ancienne
                $image = $don['image'];
                $nouvelleImage = $donController->enregistrerImage('image');
                if ($nouvelleImage !== null) {
                    $donController->supprimerImage($image);
                    $image = $nouvelleImage;
                }

                $latSaisie = trim((string) ($post['latitude'] ?? ''));
                $lngSaisie = trim((string) ($post['longitude'] ?? ''));
                $latitude = $latSaisie !== '' ? (float) str_replace(',', '.', $latSaisie) : null;
                $longitude = $lngSaisie !== '' ? (float) str_replace(',', '.', $lngSaisie) : null;

                $nonVendu = new NonVenduModel(
                    $id,
                    trim($post['produit']),
                    $quantite,
                    trim($post['date_limite']),
                    $statut,
                    $idAgriculteur,
                    $image,
                    (int) ($don['alerte_envoyee'] ?? 0),
                    $latitude,
                    $longitude
                );

                $donController->updateNonVendu($nonVendu, $id);
                setFlash('success', 'Votre don a bien été modifié.');
                redirect('don_suivi');
            }
        }

        render($authController, 'dons/don_modifier', [
            'pageTitle' => 'Modifier mon don | AgriEco',
            'currentPage' => 'don_suivi',
            'id' => $id,
            'don' => $don,
            'erreurs' => $erreurs,
            'old' => $old,
            'extraScripts' => ['public/js/validation.js', 'public/libs/leaflet/leaflet.js', 'public/js/carte-dons.js'],
        ]);
        break;

    case 'admin_dons':

        requireAdminAccess($authController);
        requireDonCsrf($authController, $isPost, $post);

        $dons = $donController->listeNonVendus();
        $demandes = $donController->listeDemandes();
        $statsResume = $donController->statsResume();

        render($authController, 'dons/admin_dons', [
            'pageTitle' => 'Anti-gaspillage | AgriEco',
            'currentPage' => 'dons',
            'adminSection' => 'Anti-gaspillage',
            'dons' => $dons,
            'demandes' => $demandes,
            'statsResume' => $statsResume,
            'extraScripts' => ['public/js/confirmation.js'],
        ], 'layout_admin');
        break;

    case 'admin_dons_stats':

        requireAdminAccess($authController);

        $statsResume = $donController->statsResume();
        $statsParProduit = $donController->statsParProduit();
        $statsParAgriculteur = $donController->statsParAgriculteur();
        $statsParAssociation = $donController->statsParAssociation();

        render($authController, 'dons/admin_dons_stats', [
            'pageTitle' => 'Statistiques anti-gaspillage | AgriEco',
            'currentPage' => 'dons',
            'adminSection' => 'Statistiques anti-gaspillage',
            'statsResume' => $statsResume,
            'statsParProduit' => $statsParProduit,
            'statsParAgriculteur' => $statsParAgriculteur,
            'statsParAssociation' => $statsParAssociation,
        ], 'layout_admin');
        break;

    case 'admin_dons_export_csv':

        requireAdminAccess($authController);

        $type = inputString($_GET, 'type');
        $donController->exporterCsv($type === 'demandes' ? 'demandes' : 'dons');
        exit;

    case 'admin_dons_export_pdf':

        requireAdminAccess($authController);

        $donController->exporterPdf('D');
        exit;

    case 'admin_dons_alertes':

        requireAdminAccess($authController);
        requireDonCsrf($authController, $isPost, $post);

        if (!$isPost) {
            redirect('admin_dons');
        }

        $bilan = $donController->envoyerAlertesExpiration();
        if ($bilan['nb_dons'] === 0) {
            setFlash('info', "Aucun don disponible n'expire dans les 2 prochains jours (ou déjà alerté).");
        } elseif ($bilan['nb_echecs'] > 0) {
            setFlash(
                'warning',
                'Alertes envoyées : ' . $bilan['nb_envoyes'] . ', échecs SMTP : ' . $bilan['nb_echecs'] . '.'
            );
        } else {
            setFlash(
                'success',
                'Alerte envoyée à ' . $bilan['nb_envoyes'] . ' agriculteur(s) pour ' . $bilan['nb_dons'] . ' don(s).'
            );
        }

        redirect('admin_dons');

    case 'admin_don_delete':

        requireAdminAccess($authController);
        requireDonCsrf($authController, $isPost, $post);

        if (!$isPost) {
            redirect('admin_dons');
        }

        $id = (int) ($post['id'] ?? 0);
        if ($id > 0) {
            $donController->deleteNonVendu($id);
            setFlash('success', 'Don supprimé avec succès.');
        }

        redirect('admin_dons');

    case 'admin_demande_delete':

        requireAdminAccess($authController);
        requireDonCsrf($authController, $isPost, $post);

        if (!$isPost) {
            redirect('admin_dons');
        }

        $id = (int) ($post['id'] ?? 0);
        if ($id > 0) {
            $donController->deleteDemande($id);
            setFlash('success', 'Demande supprimée avec succès.');
        }

        redirect('admin_dons');

    default:
        http_response_code(404);
        render($authController, 'errors/404', [
            'pageTitle' => 'Page not found | AgriEco',
            'currentPage' => '',
        ]);
        break;
}
