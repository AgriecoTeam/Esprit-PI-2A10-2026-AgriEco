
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
require_once __DIR__ . '/controllers/ExploitationController.php';
require_once __DIR__ . '/controllers/AdminExploitationController.php';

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

        $_SESSION['message'] = 'Your session has expired. Please login again.';
    }
}

$_SESSION['last_activity'] = time();

requireCsrf();

$db = Database::getInstance()->getConnection();

AccessControl::syncRoleFromDb($db);

$controller = new AuthController();
$exploitationController = new ExploitationController();
$adminExploitationController = new AdminExploitationController();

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

        $totalRegular =
            $controller->countByRole('farmer') +
            $controller->countByRole('client') +
            $controller->countByRole('association');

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
            'role' => 'client'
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
	
	case 'admin_users':

        AccessControl::requireRole('admin');

        $validRoles = ['farmer', 'client', 'association', 'admin'];

        $search = trim((string) ($_GET['search'] ?? ''));
        $roleFilter = (string) ($_GET['role'] ?? '');

        if (!in_array($roleFilter, $validRoles, true)) {
            $roleFilter = '';
        }

        $everyone = $controller->getAllUsers();
        $totalUsers = count($everyone);

        $roleCounts = array_fill_keys($validRoles, 0);
        foreach ($everyone as $listed) {
            if (isset($roleCounts[$listed->getRole()])) {
                $roleCounts[$listed->getRole()]++;
            }
        }

        $filtered = array_values(array_filter(
            $everyone,
            function ($listed) use ($search, $roleFilter) {
                if ($roleFilter !== '' && $listed->getRole() !== $roleFilter) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $haystack = $listed->getUsername() . ' ' . $listed->getMail() . ' ' . $listed->getPhoneNum();

                return mb_stripos($haystack, $search, 0, 'UTF-8') !== false;
            }
        ));

        $filteredTotal = count($filtered);
        $perPage = 10;
        $totalPages = max(1, (int) ceil($filteredTotal / $perPage));
        $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
        $users = array_slice($filtered, ($page - 1) * $perPage, $perPage);

        $csrfToken = getCsrfToken();

        require __DIR__ . '/views/users/index.php';
        break;

    case 'admin_users_show':
    case 'admin_users_delete':

        AccessControl::requireRole('admin');

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            http_response_code(400);
            exit('Invalid user ID.');
        }

        $targetUser = $controller->findById($id);

        if (!$targetUser) {
            http_response_code(404);
            exit('User not found.');
        }

        $canDelete = true;
        $deleteBlockReason = '';

        if ($id === (int) $_SESSION['user_id']) {
            $canDelete = false;
            $deleteBlockReason = 'You cannot delete your own account.';
        } elseif ($targetUser->getRole() === 'admin' && $controller->countByRole('admin') <= 1) {
            $canDelete = false;
            $deleteBlockReason = 'You cannot delete the last administrator.';
        }

        $csrfToken = getCsrfToken();

        if ($action === 'admin_users_show') {
            $showUser = $targetUser;
            require __DIR__ . '/views/users/show.php';
        } else {
            require __DIR__ . '/views/users/delete.php';
        }
        break;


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

	case 'exploitation_list':
    	    $exploitationController->listExploitations();
    	    break;

	case 'exploitation_add':
    	    $exploitationController->addExploitation();
    	    break;

	case 'exploitation_edit':
    	    $exploitationController->editExploitation();
    	    break;

	case 'exploitation_delete':
    	    $exploitationController->deleteExploitation();
    	    break;

	case 'parcelle_list':
    	    $exploitationController->listParcelles();
    	    break;

	case 'parcelle_add':
    	    $exploitationController->addParcelle();
    	    break;

	case 'parcelle_edit':
    	    $exploitationController->editParcelle();
    	    break;

	case 'parcelle_delete':
    	    $exploitationController->deleteParcelle();
    	    break;

	case 'admin_exploitations':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->listExploitations();
    	    break;

	case 'admin_exploitation_add':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->addExploitation();
    	    break;

	case 'admin_exploitation_edit':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->editExploitation();
    	    break;

	case 'admin_exploitation_delete':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->deleteExploitation();
    	    break;

	case 'admin_parcelles':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->listParcelles();
    	    break;

	case 'admin_parcelle_add':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->addParcelle();
    	    break;

	case 'admin_parcelle_edit':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->editParcelle();
    	    break;

	case 'admin_parcelle_delete':
    	    AccessControl::requireRole('admin');
    	    $adminExploitationController->deleteParcelle();
    	    break;

    default:

        http_response_code(404);
        echo 'Page not found.';
        break;
}

