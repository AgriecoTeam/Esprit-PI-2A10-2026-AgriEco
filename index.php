<?php

declare(strict_types=1);

$noValidateScriptBody = "\n(function(){\n"
    . "  function nv(root){ (root.querySelectorAll ? root.querySelectorAll('form') : [])\n"
    . "    .forEach(function(f){ f.setAttribute('novalidate',''); }); }\n"
    . "  nv(document);\n"
    . "  new MutationObserver(function(ms){\n"
    . "    ms.forEach(function(m){ m.addedNodes.forEach(function(n){\n"
    . "      if(n.nodeType===1){ if(n.tagName==='FORM') n.setAttribute('novalidate',''); nv(n); }\n"
    . "    }); });\n"
    . "  }).observe(document.documentElement,{childList:true,subtree:true});\n"
    . "})();\n";
$noValidateScriptHash = base64_encode(hash('sha256', $noValidateScriptBody, true));

ob_start(static function (string $html) use ($noValidateScriptBody): string {
    if ($html === '' || stripos($html, '<form') === false) {
        return $html;
    }

    foreach (headers_list() as $headerLine) {
        if (stripos($headerLine, 'Location:') === 0) {
            return $html;
        }
        if (stripos($headerLine, 'Content-Type:') === 0) {
            $mime = trim(substr($headerLine, strlen('Content-Type:')));
            if (stripos($mime, 'text/html') !== 0 && stripos($mime, 'application/xhtml+xml') !== 0) {
                return $html;
            }
        }
    }

    $updated = preg_replace_callback(
        '/<form\b([^>]*)>/i',
        static function (array $m): string {
            return preg_match('/\snovalidate\b/i', $m[1])
                ? $m[0]
                : '<form' . $m[1] . ' novalidate>';
        },
        $html
    );
    if ($updated === null) {
        $updated = $html;
    }

    $bodyClosePos = strripos($updated, '</body>');
    if ($bodyClosePos !== false) {
        $scriptTag = '<script>' . $noValidateScriptBody . "</script>\n";
        $updated = substr_replace($updated, $scriptTag, $bodyClosePos, 0);
    }

    return $updated;
});

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header(
    "Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'sha256-" . $noValidateScriptHash . "'; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "font-src 'self' https://fonts.gstatic.com; "
    . "img-src 'self' data:;"
);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto-detect the app folder (e.g. /agrieco) so teammates can name it anything.
$appDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
define('BASE_URL', $appDir === '/' || $appDir === '.' ? '' : rtrim($appDir, '/'));
unset($appDir);
const SESSION_TIMEOUT = 1800;

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/EventCategoryModel.php';
require_once __DIR__ . '/models/EventModel.php';
require_once __DIR__ . '/models/EventParticipationModel.php';
require_once __DIR__ . '/models/AdminSchema.php';
require_once __DIR__ . '/models/AdminDashboard.php';
require_once __DIR__ . '/models/EventPayment.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/EventCategoryController.php';
require_once __DIR__ . '/controllers/EventController.php';
require_once __DIR__ . '/controllers/AdminDashboardController.php';
require_once __DIR__ . '/models/CategoryModel.php';
require_once __DIR__ . '/models/ProductModel.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/ExploitationController.php';

date_default_timezone_set('Africa/Tunis');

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

    if ($layout === 'layout_admin' && !array_key_exists('pendingEventsCount', $data)) {
        global $eventController;
        if (isset($eventController) && $eventController instanceof EventController) {
            try {
                $data['pendingEventsCount'] = $eventController->getPendingCount();
            } catch (Throwable $e) {
                $data['pendingEventsCount'] = 0;
            }
        }
    }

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
    $eventCategoryController = new EventCategoryController($authController);
    $eventController = new EventController($authController);
    $adminDashboardController = new AdminDashboardController($authController);
    $categoryController = new CategoryController();
    $productController = new ProductController();
    $exploitationController = new ExploitationController($authController);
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

        $nextEventParam = (int) (filter_var($_GET['next_event'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($nextEventParam > 0) {
            $_SESSION['next_event'] = $nextEventParam;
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
                $nextEventId = (int) ($_SESSION['next_event'] ?? 0);
                unset($_SESSION['next_event']);
                if ($nextEventId > 0) {
                    redirect('events_show', ['id' => $nextEventId]);
                }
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

        $userId = (int) $_SESSION['user_id'];
        $user = $authController->findById($userId);

        if ($user === null) {
            $authController->logout();
            redirect('login');
        }

        $canWrite = $eventController->hasLiveWriteAccess($userId);
        $registrations = $eventController->listMyRegistrations($userId);
        $upcomingGrid = $eventController->listPublicEvents('', 'all', '', 0, false, 1, 6);
        $myEvents = $user->getRole() === 'agriculteur' ? $eventController->listMyEvents($userId) : [];
        $adminOverview = $user->getRole() === 'admin'
            ? [
                'users' => $userController->countAllUsers(),
                'events' => $eventController->getAdminStats(),
            ]
            : null;

        render($authController, 'user_space', [
            'pageTitle' => 'Dashboard | AgriEco',
            'currentPage' => 'dashboard',
            'user' => $user,
            'canWrite' => $canWrite,
            'registrations' => $registrations,
            'upcomingEvents' => $upcomingGrid['events'],
            'myEvents' => $myEvents,
            'adminOverview' => $adminOverview,
        ]);
        break;

    case 'admin':
        $adminDashboardController->overview();
        break;

    case 'admin_calendar':
        $adminDashboardController->calendar();
        break;

    case 'admin_calendar_data':
        $adminDashboardController->calendarData();
        break;

    case 'admin_money':
        $adminDashboardController->money();
        break;

    case 'admin_money_mark_paid':
        $adminDashboardController->markPaid();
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

    case 'events':
        $search = inputString($_GET, 'search');
        $chip = inputString($_GET, 'chip') ?: 'all';
        $governorate = inputString($_GET, 'governorate');
        $viewMode = inputString($_GET, 'view');
        $categoryId = (int) (filter_var($_GET['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);

        if ($viewMode === 'all' || $categoryId > 0) {
            $page = (int) (filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
            $grid = $eventController->listPublicEvents($search, $chip, $governorate, $categoryId, false, $page);

            render($authController, 'events/list', [
                'pageTitle' => 'Events | AgriEco',
                'currentPage' => 'events',
                'events' => $grid['events'],
                'total' => $grid['total'],
                'page' => $grid['page'],
                'totalPages' => $grid['totalPages'],
                'filters' => $grid['filters'],
                'categoryId' => $grid['categoryId'],
                'archive' => false,
                'categories' => $eventCategoryController->getActiveCategories(),
                'governorates' => $eventController->getGovernorates(),
                'extraScripts' => ['assets/js/events.js'],
            ]);
            break;
        }

        $feed = $eventController->getFeedData($search, $chip, $governorate);
        render($authController, 'events/feed', [
            'pageTitle' => 'Agricultural Events | AgriEco',
            'currentPage' => 'events',
            'featured' => $feed['featured'],
            'sections' => $feed['sections'],
            'filters' => $feed['filters'],
            'governorates' => $eventController->getGovernorates(),
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'events_archive':
        $search = inputString($_GET, 'search');
        $governorate = inputString($_GET, 'governorate');
        $categoryId = (int) (filter_var($_GET['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $page = (int) (filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
        $grid = $eventController->listPublicEvents($search, 'all', $governorate, $categoryId, true, $page);

        render($authController, 'events/list', [
            'pageTitle' => 'Past Events | AgriEco',
            'currentPage' => 'events',
            'events' => $grid['events'],
            'total' => $grid['total'],
            'page' => $grid['page'],
            'totalPages' => $grid['totalPages'],
            'filters' => $grid['filters'],
            'categoryId' => $grid['categoryId'],
            'archive' => true,
            'categories' => $eventCategoryController->getActiveCategories(),
            'governorates' => $eventController->getGovernorates(),
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'events_show':
        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $eventController->getEventForView($id);

        if (!$result['success']) {
            http_response_code((int) $result['status']);
            render($authController, 'errors/' . $result['status'], [
                'pageTitle' => ($result['status'] === 403 ? 'Access Denied' : 'Event Not Found') . ' | AgriEco',
                'currentPage' => 'events',
            ]);
            break;
        }

        $event = $result['event'];
        $viewerId = (int) ($_SESSION['user_id'] ?? 0);
        $participationStatus = $viewerId > 0 ? $eventController->getUserParticipationStatus($id, $viewerId) : null;
        $canWrite = $viewerId > 0 ? $eventController->hasLiveWriteAccess($viewerId) : false;

        render($authController, 'events/show', [
            'pageTitle' => $event->getTitle() . ' | AgriEco',
            'currentPage' => 'events',
            'event' => $event,
            'participationStatus' => $participationStatus,
            'canWrite' => $canWrite,
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'events_create':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in as a farmer to publish an event.');
            redirect('login');
        }
        $authController->requireRole('agriculteur');

        if (!$eventController->hasLiveWriteAccess()) {
            setFlash('error', 'Your account is restricted to read-only mode and cannot create events.');
            redirect('my_events');
        }

        render($authController, 'events/form', [
            'pageTitle' => 'Publish Event | AgriEco',
            'currentPage' => 'events',
            'isEdit' => false,
            'fromAdmin' => false,
            'categories' => $eventCategoryController->getActiveCategories(),
            'governorates' => $eventController->getGovernorates(),
            'errors' => [],
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'events_store':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in as a farmer to publish an event.');
            redirect('login');
        }
        $authController->requireRole('agriculteur');

        if (!$isPost) {
            redirect('events_create');
        }

        $result = $eventController->createEvent($post, $_FILES);

        if ($result['success']) {
            setFlash('success', 'Event submitted for review. An administrator will review it before publication.');
            redirect('my_events');
        }

        if (isset($result['errors']['access'])) {
            setFlash('error', $result['errors']['access']);
            redirect('my_events');
        }

        render($authController, 'events/form', [
            'pageTitle' => 'Publish Event | AgriEco',
            'currentPage' => 'events',
            'isEdit' => false,
            'fromAdmin' => false,
            'categories' => $eventCategoryController->getActiveCategories(),
            'governorates' => $eventController->getGovernorates(),
            'errors' => $result['errors'],
            'old' => [
                'title' => inputString($post, 'title'),
                'category_id' => inputString($post, 'category_id'),
                'governorate' => inputString($post, 'governorate'),
                'address' => inputString($post, 'address'),
                'start_datetime' => inputString($post, 'start_datetime'),
                'end_datetime' => inputString($post, 'end_datetime'),
                'is_free' => inputString($post, 'is_free') !== '' ? inputString($post, 'is_free') : '1',
                'price' => inputString($post, 'price'),
                'capacity' => inputString($post, 'capacity'),
                'contact_phone' => inputString($post, 'contact_phone'),
                'description' => inputString($post, 'description'),
            ],
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'events_edit':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to edit events.');
            redirect('login');
        }
        $authController->requireRole('agriculteur');

        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $event = $eventController->findById($id);

        if ($event === null) {
            setFlash('error', 'Event not found.');
            redirect('my_events');
        }

        if ($event->getOrganizerId() !== (int) ($_SESSION['user_id'] ?? 0)) {
            http_response_code(403);
            exit('403 Forbidden');
        }

        if (!$eventController->hasLiveWriteAccess()) {
            setFlash('error', 'Your account is restricted to read-only mode and cannot edit events.');
            redirect('my_events');
        }

        render($authController, 'events/form', [
            'pageTitle' => 'Edit Event | AgriEco',
            'currentPage' => 'events',
            'isEdit' => true,
            'fromAdmin' => false,
            'eventId' => $id,
            'existingImage' => $event->getImagePath(),
            'categories' => $eventCategoryController->getActiveCategories(),
            'governorates' => $eventController->getGovernorates(),
            'errors' => [],
            'old' => [
                'title' => $event->getTitle(),
                'category_id' => (string) $event->getCategoryId(),
                'governorate' => $event->getGovernorate(),
                'address' => $event->getAddress(),
                'start_datetime' => date('Y-m-d\TH:i', (int) strtotime($event->getStartDatetime())),
                'end_datetime' => date('Y-m-d\TH:i', (int) strtotime($event->getEndDatetime())),
                'is_free' => $event->isFree() ? '1' : '0',
                'price' => $event->getPrice() !== null ? number_format((float) $event->getPrice(), 2, '.', '') : '',
                'capacity' => $event->getCapacity() !== null ? (string) $event->getCapacity() : '',
                'contact_phone' => $event->getContactPhone() ?? '',
                'description' => $event->getDescription(),
            ],
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'events_update':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to update events.');
            redirect('login');
        }

        $isAdmin = $authController->hasRole('admin');
        if (!$isAdmin && !$authController->hasRole('agriculteur')) {
            http_response_code(403);
            exit('403 Forbidden');
        }

        if (!$isPost) {
            redirect($isAdmin ? 'admin_events' : 'my_events');
        }

        $id = (int) (filter_var($_GET['id'] ?? ($post['id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $fromAdmin = $isAdmin && inputString($post, 'from_admin') === '1';
        $result = $eventController->updateEvent($id, $post, $_FILES);

        if ($result['success']) {
            if (!$isAdmin && ($result['status'] ?? '') === 'pending') {
                setFlash('success', 'Event updated and returned to pending review.');
            } else {
                setFlash('success', 'Event updated successfully.');
            }
            redirect($fromAdmin ? 'admin_events_review' : 'my_events', $fromAdmin ? ['id' => $id] : []);
        }

        if (isset($result['errors']['ownership'])) {
            http_response_code(403);
            exit('403 Forbidden');
        }

        $event = $eventController->findById($id);
        if ($event === null) {
            setFlash('error', flattenErrors($result['errors']));
            redirect($fromAdmin ? 'admin_events' : 'my_events');
        }

        render($authController, 'events/form', [
            'pageTitle' => 'Edit Event | AgriEco',
            'currentPage' => $fromAdmin ? 'admin_events' : 'events',
            'adminSection' => 'Edit Event',
            'isEdit' => true,
            'fromAdmin' => $fromAdmin,
            'eventId' => $id,
            'existingImage' => $event->getImagePath(),
            'categories' => $eventCategoryController->getActiveCategories(),
            'governorates' => $eventController->getGovernorates(),
            'errors' => $result['errors'],
            'old' => [
                'title' => inputString($post, 'title'),
                'category_id' => inputString($post, 'category_id'),
                'governorate' => inputString($post, 'governorate'),
                'address' => inputString($post, 'address'),
                'start_datetime' => inputString($post, 'start_datetime'),
                'end_datetime' => inputString($post, 'end_datetime'),
                'is_free' => inputString($post, 'is_free') !== '' ? inputString($post, 'is_free') : '1',
                'price' => inputString($post, 'price'),
                'capacity' => inputString($post, 'capacity'),
                'contact_phone' => inputString($post, 'contact_phone'),
                'description' => inputString($post, 'description'),
            ],
            'extraScripts' => ['assets/js/events.js'],
        ], $fromAdmin ? 'layout_admin' : 'layout');
        break;

    case 'events_cancel':
        if (!$authController->isAuthenticated()) {
            redirect('login');
        }
        $authController->requireRole('agriculteur');

        if ($isPost) {
            $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventController->cancelOwnEvent($id, $post);
            if ($result['success']) {
                setFlash('success', 'Event cancelled.');
            } else {
                setFlash('error', flattenErrors($result['errors']));
            }
        }
        redirect('my_events');
        break;

    case 'events_delete':
        if (!$authController->isAuthenticated()) {
            redirect('login');
        }
        $authController->requireRole('agriculteur');

        if ($isPost) {
            $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventController->deleteEvent($id, $post);
            if ($result['success']) {
                setFlash('success', 'Event deleted successfully.');
            } else {
                setFlash('error', flattenErrors($result['errors']));
            }
        }
        redirect('my_events');
        break;

    case 'events_join':
        $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to join this event.');
            redirect('login', $id > 0 ? ['next_event' => $id] : []);
        }

        if (!$isPost) {
            redirect('events');
        }

        $result = $eventController->joinEvent($id, $post);
        if ($result['success']) {
            setFlash('success', 'You have successfully joined this event.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('events_show', ['id' => $id]);
        break;

    case 'events_leave':
        if (!$authController->isAuthenticated()) {
            redirect('login');
        }

        $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($isPost) {
            $result = $eventController->cancelParticipation($id, $post);
            if ($result['success']) {
                setFlash('success', 'Your registration has been cancelled.');
            } else {
                setFlash('error', flattenErrors($result['errors']));
            }
        }

        if (inputString($post, 'redirect_to') === 'my_registrations') {
            redirect('my_registrations');
        }
        redirect('events_show', ['id' => $id]);
        break;

    case 'my_events':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to view your events.');
            redirect('login');
        }
        $authController->requireRole('agriculteur');

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $participantsEventId = (int) (filter_var($_GET['participants'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $selectedEvent = null;
        $participants = [];

        if ($participantsEventId > 0) {
            $pResult = $eventController->getEventParticipants($participantsEventId);
            if ($pResult['success']) {
                $selectedEvent = $pResult['event'];
                $participants = $pResult['participants'];
            } else {
                setFlash('error', flattenErrors($pResult['errors']));
                redirect('my_events');
            }
        }

        render($authController, 'events/my_events', [
            'pageTitle' => 'My Events | AgriEco',
            'currentPage' => 'events',
            'events' => $eventController->listMyEvents($userId),
            'canWrite' => $eventController->hasLiveWriteAccess($userId),
            'selectedEvent' => $selectedEvent,
            'participants' => $participants,
            'extraScripts' => ['assets/js/events.js'],
        ]);
        break;

    case 'my_registrations':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to view your registrations.');
            redirect('login');
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $regs = $eventController->listMyRegistrations($userId);

        render($authController, 'events/my_registrations', [
            'pageTitle' => 'My Registrations | AgriEco',
            'currentPage' => 'events',
            'upcoming' => $regs['upcoming'],
            'past' => $regs['past'],
            'canWrite' => $eventController->hasLiveWriteAccess($userId),
        ]);
        break;

    case 'admin_events':
        requireAdminAccess($authController);

        $tab = inputString($_GET, 'tab') ?: 'queue';
        if (!in_array($tab, ['queue', 'all', 'categories'], true)) {
            $tab = 'queue';
        }

        $canWrite = $eventController->hasLiveWriteAccess();

        if ($tab === 'categories') {
            $editCatId = (int) (filter_var($_GET['edit_cat'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $editCategory = $editCatId > 0 ? $eventCategoryController->findById($editCatId) : null;

            render($authController, 'admin_events/categories', [
                'pageTitle' => 'Event Categories | AgriEco',
                'currentPage' => 'admin_events',
                'adminSection' => 'Event Categories',
                'categories' => $eventCategoryController->getAllCategoriesWithCounts(),
                'editCategory' => $editCategory,
                'canWrite' => $canWrite,
                'extraScripts' => ['assets/js/events.js'],
            ], 'layout_admin');
            break;
        }

        $search = inputString($_GET, 'search');
        $statusFilter = $tab === 'queue' ? 'pending' : inputString($_GET, 'status');
        $categoryId = (int) (filter_var($_GET['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $dateFilter = inputString($_GET, 'date');
        $page = (int) (filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);

        $listData = $eventController->listAdminEvents($search, $statusFilter, $categoryId, $dateFilter, $page);

        render($authController, 'admin_events/index', [
            'pageTitle' => 'Events Moderation | AgriEco',
            'currentPage' => 'admin_events',
            'adminSection' => 'Events Moderation',
            'tab' => $tab,
            'stats' => $eventController->getAdminStats(),
            'events' => $listData['events'],
            'page' => $listData['page'],
            'totalPages' => $listData['totalPages'],
            'search' => $listData['search'],
            'statusFilter' => $listData['status'],
            'categoryId' => $listData['categoryId'],
            'dateFilter' => $listData['dateFilter'],
            'categories' => $eventCategoryController->getAllCategoriesWithCounts(),
            'statuses' => $eventController->getStatuses(),
            'canWrite' => $canWrite,
            'extraScripts' => ['assets/js/events.js'],
        ], 'layout_admin');
        break;

    case 'admin_events_review':
        requireAdminAccess($authController);

        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $event = $eventController->findById($id);

        if ($event === null) {
            setFlash('error', 'Event not found.');
            redirect('admin_events');
        }

        render($authController, 'admin_events/review', [
            'pageTitle' => 'Review Event | AgriEco',
            'currentPage' => 'admin_events',
            'adminSection' => 'Review Event',
            'event' => $event,
            'canWrite' => $eventController->hasLiveWriteAccess(),
            'extraScripts' => ['assets/js/events.js'],
        ], 'layout_admin');
        break;

    case 'admin_events_approve':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventController->approveEvent($id, $post);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Event approved and published.' : flattenErrors($result['errors']));
            redirect('admin_events_review', ['id' => $id]);
        }
        redirect('admin_events');
        break;

    case 'admin_events_reject':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventController->rejectEvent($id, $post);
            if ($result['success']) {
                setFlash('success', 'Event rejected with feedback.');
                redirect('admin_events_review', ['id' => $id]);
            }

            $event = $eventController->findById($id);
            if ($event !== null) {
                render($authController, 'admin_events/review', [
                    'pageTitle' => 'Review Event | AgriEco',
                    'currentPage' => 'admin_events',
                    'adminSection' => 'Review Event',
                    'event' => $event,
                    'canWrite' => $eventController->hasLiveWriteAccess(),
                    'errors' => $result['errors'],
                    'oldReason' => inputString($post, 'rejection_reason'),
                    'extraScripts' => ['assets/js/events.js'],
                ], 'layout_admin');
                break;
            }

            setFlash('error', flattenErrors($result['errors']));
            redirect('admin_events');
        }
        redirect('admin_events');
        break;

    case 'admin_events_feature':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventController->toggleFeatured($id, $post);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Featured status updated.' : flattenErrors($result['errors']));
            if (inputString($post, 'redirect_to') === 'review') {
                redirect('admin_events_review', ['id' => $id]);
            }
            $tab = inputString($post, 'tab') ?: 'queue';
            redirect('admin_events', ['tab' => $tab]);
        }
        redirect('admin_events');
        break;

    case 'admin_events_edit':
        requireAdminAccess($authController);

        if (!$eventController->hasLiveWriteAccess()) {
            setFlash('error', 'Your account is restricted to read-only mode.');
            redirect('admin_events');
        }

        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $event = $eventController->findById($id);
        if ($event === null) {
            setFlash('error', 'Event not found.');
            redirect('admin_events');
        }

        render($authController, 'events/form', [
            'pageTitle' => 'Edit Event | AgriEco',
            'currentPage' => 'admin_events',
            'adminSection' => 'Edit Event',
            'isEdit' => true,
            'fromAdmin' => true,
            'eventId' => $id,
            'existingImage' => $event->getImagePath(),
            'categories' => $eventCategoryController->getActiveCategories(),
            'governorates' => $eventController->getGovernorates(),
            'errors' => [],
            'old' => [
                'title' => $event->getTitle(),
                'category_id' => (string) $event->getCategoryId(),
                'governorate' => $event->getGovernorate(),
                'address' => $event->getAddress(),
                'start_datetime' => date('Y-m-d\TH:i', (int) strtotime($event->getStartDatetime())),
                'end_datetime' => date('Y-m-d\TH:i', (int) strtotime($event->getEndDatetime())),
                'is_free' => $event->isFree() ? '1' : '0',
                'price' => $event->getPrice() !== null ? number_format((float) $event->getPrice(), 2, '.', '') : '',
                'capacity' => $event->getCapacity() !== null ? (string) $event->getCapacity() : '',
                'contact_phone' => $event->getContactPhone() ?? '',
                'description' => $event->getDescription(),
            ],
            'extraScripts' => ['assets/js/events.js'],
        ], 'layout_admin');
        break;

    case 'admin_events_delete':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventController->deleteEvent($id, $post);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Event deleted.' : flattenErrors($result['errors']));
        }
        $admRedirect = [];
        $tab = inputString($post, 'tab');
        if (in_array($tab, ['queue', 'all'], true)) {
            $admRedirect['tab'] = $tab;
        }
        $search = inputString($post, 'search');
        if ($search !== '') {
            $admRedirect['search'] = $search;
        }
        $status = inputString($post, 'status');
        if ($status !== '') {
            $admRedirect['status'] = $status;
        }
        $catId = (int) (filter_var($post['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($catId > 0) {
            $admRedirect['category_id'] = $catId;
        }
        $dateF = inputString($post, 'date');
        if ($dateF !== '') {
            $admRedirect['date'] = $dateF;
        }
        $pageNum = (int) (filter_var($post['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
        if ($pageNum > 1) {
            $admRedirect['page'] = $pageNum;
        }
        redirect('admin_events', $admRedirect);
        break;

    case 'admin_events_cat_store':
        requireAdminAccess($authController);
        if ($isPost) {
            $result = $eventCategoryController->createCategory($post);
            if ($result['success']) {
                setFlash('success', 'Category added.');
                redirect('admin_events', ['tab' => 'categories']);
            }
            render($authController, 'admin_events/categories', [
                'pageTitle' => 'Event Categories | AgriEco',
                'currentPage' => 'admin_events',
                'adminSection' => 'Event Categories',
                'categories' => $eventCategoryController->getAllCategoriesWithCounts(),
                'editCategory' => null,
                'canWrite' => $eventController->hasLiveWriteAccess(),
                'errors' => $result['errors'],
                'oldCategory' => [
                    'name' => inputString($post, 'name'),
                    'icon' => inputString($post, 'icon') ?: '🌱',
                    'description' => inputString($post, 'description'),
                    'is_active' => inputString($post, 'is_active') !== '' ? inputString($post, 'is_active') : '1',
                ],
                'extraScripts' => ['assets/js/events.js'],
            ], 'layout_admin');
            break;
        }
        redirect('admin_events', ['tab' => 'categories']);
        break;

    case 'admin_events_cat_update':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventCategoryController->updateCategory($id, $post);
            if ($result['success']) {
                setFlash('success', 'Category updated.');
                redirect('admin_events', ['tab' => 'categories']);
            }
            $editCategory = $id > 0 ? $eventCategoryController->findById($id) : null;
            if ($editCategory !== null) {
                render($authController, 'admin_events/categories', [
                    'pageTitle' => 'Event Categories | AgriEco',
                    'currentPage' => 'admin_events',
                    'adminSection' => 'Event Categories',
                    'categories' => $eventCategoryController->getAllCategoriesWithCounts(),
                    'editCategory' => $editCategory,
                    'canWrite' => $eventController->hasLiveWriteAccess(),
                    'errors' => $result['errors'],
                    'oldCategory' => [
                        'name' => inputString($post, 'name'),
                        'icon' => inputString($post, 'icon') ?: '🌱',
                        'description' => inputString($post, 'description'),
                        'is_active' => inputString($post, 'is_active') !== '' ? inputString($post, 'is_active') : '1',
                    ],
                    'extraScripts' => ['assets/js/events.js'],
                ], 'layout_admin');
                break;
            }
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('admin_events', ['tab' => 'categories']);
        break;

    case 'admin_events_cat_toggle':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($post['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventCategoryController->toggleCategory($id, $post);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Category status updated.' : flattenErrors($result['errors']));
        }
        redirect('admin_events', ['tab' => 'categories']);
        break;

    case 'admin_events_cat_delete':
        requireAdminAccess($authController);
        if ($isPost) {
            $id = (int) (filter_var($post['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $result = $eventCategoryController->deleteCategory($id, $post);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Category deleted.' : flattenErrors($result['errors']));
        }
        redirect('admin_events', ['tab' => 'categories']);
        break;

    case 'categories':
    case 'catalogue':
        $search = inputString($_GET, 'search');
        $categories = $categoryController->listAll($search);
        render($authController, 'categories/hub', [
            'pageTitle' => 'Catalogue & Catégories | AgriEco',
            'currentPage' => 'catalogue',
            'categories' => $categories,
            'search' => $search,
        ]);
        break;

    case 'products':
    case 'produit_list':
        $search = inputString($_GET, 'search');
        $categoryId = (int) (filter_var($_GET['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $products = $productController->listAll($search, $categoryId > 0 ? $categoryId : null);
        $categories = $categoryController->listAll();
        render($authController, 'products/list', [
            'pageTitle' => 'Produits | AgriEco',
            'currentPage' => 'catalogue',
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
        break;

    case 'product_show':
    case 'produit_voir':
        $id = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $product = $id > 0 ? $productController->findById($id) : null;
        if ($product === null) {
            setFlash('error', 'Produit introuvable.');
            redirect('products');
        }
        $ratingSummary = $productController->getEcoRatingSummary($id);
        render($authController, 'products/detail', [
            'pageTitle' => $product->getLabel() . ' | AgriEco',
            'currentPage' => 'catalogue',
            'product' => $product,
            'ratingSummary' => $ratingSummary,
        ]);
        break;

    case 'cart_add':
        if (!$isPost || !$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
            redirect('products');
        }
        $productId = (int) (filter_var($post['product_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $qty = max(1, (int) (filter_var($post['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1));
        if ($productId > 0) {
            $_SESSION['cart'][$productId] = (int) ($_SESSION['cart'][$productId] ?? 0) + $qty;
            setFlash('success', 'Produit ajouté au panier.');
            redirect('product_show', ['id' => $productId]);
        }
        redirect('products');
        break;

    case 'place_command':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Veuillez vous connecter pour commander.');
            redirect('login');
        }
        $authController->requireWriteAccess();
        if (!$isPost || !$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
            redirect('products');
        }
        $productId = (int) (filter_var($post['product_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $qty = (int) (filter_var($post['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $productController->placeCommand($productId, $qty, (int) $_SESSION['user_id']);
        if ($result['success']) {
            unset($_SESSION['cart'][$productId]);
            setFlash('success', 'Commande confirmée (Total : ' . number_format((float) $result['total'], 2) . ' TND).');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('product_show', ['id' => $productId]);
        break;

    case 'product_create':
    case 'produit_add':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Veuillez vous connecter.');
            redirect('login');
        }
        $authController->requireWriteAccess();
        $role = (string) ($_SESSION['role'] ?? 'client');
        if (!in_array($role, ['agriculteur', 'admin'], true)) {
            http_response_code(403);
            exit('403 Forbidden');
        }
        $errors = [];
        if ($isPost) {
            if (!$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
                $errors[] = 'Jeton CSRF invalide.';
            } else {
                $imageFile = (isset($_FILES['image_file']) && is_array($_FILES['image_file']))
                    ? $_FILES['image_file']
                    : null;
                $result = $productController->create($post, (int) $_SESSION['user_id'], $imageFile);
                if ($result['success']) {
                    setFlash('success', 'Produit créé.');
                    redirect('products');
                }
                $errors = $result['errors'];
            }
        }
        render($authController, 'products/form', [
            'pageTitle' => 'Ajouter un produit | AgriEco',
            'currentPage' => 'catalogue',
            'isEdit' => false,
            'categories' => $categoryController->listAll(),
            'errors' => $errors,
            'old' => $post,
        ]);
        break;

    case 'product_edit':
    case 'produit_edit':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Veuillez vous connecter.');
            redirect('login');
        }
        $authController->requireWriteAccess();
        $id = (int) (filter_var($_GET['id'] ?? ($post['id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $product = $id > 0 ? $productController->findById($id) : null;
        if ($product === null) {
            setFlash('error', 'Produit introuvable.');
            redirect('products');
        }
        $errors = [];
        if ($isPost) {
            if (!$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
                $errors[] = 'Jeton CSRF invalide.';
            } else {
                $imageFile = (isset($_FILES['image_file']) && is_array($_FILES['image_file']))
                    ? $_FILES['image_file']
                    : null;
                $result = $productController->update(
                    $id,
                    $post,
                    (int) $_SESSION['user_id'],
                    (string) ($_SESSION['role'] ?? 'client'),
                    $imageFile
                );
                if ($result['success']) {
                    setFlash('success', 'Produit mis à jour.');
                    redirect('product_show', ['id' => $id]);
                }
                $errors = $result['errors'];
            }
        }
        render($authController, 'products/form', [
            'pageTitle' => 'Modifier le produit | AgriEco',
            'currentPage' => 'catalogue',
            'isEdit' => true,
            'product' => $product,
            'categories' => $categoryController->listAll(),
            'errors' => $errors,
            'old' => $isPost ? $post : [],
        ]);
        break;

    case 'product_delete':
    case 'produit_delete':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Veuillez vous connecter.');
            redirect('login');
        }
        $authController->requireWriteAccess();
        $id = (int) (filter_var($_GET['id'] ?? ($post['id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($isPost && $authController->verifyCsrfToken($post['csrf_token'] ?? null) && $id > 0) {
            $result = $productController->delete($id, (int) $_SESSION['user_id'], (string) ($_SESSION['role'] ?? 'client'));
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Produit supprimé.' : flattenErrors($result['errors']));
        }
        redirect('products');
        break;

    case 'product_eco_rate':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Connectez-vous pour noter ce produit.');
            redirect('login');
        }
        $authController->requireWriteAccess();
        $productId = (int) (filter_var($post['product_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $rating = (int) (filter_var($post['rating'] ?? 0, FILTER_VALIDATE_INT) ?: 0);
        $comment = inputString($post, 'comment');
        if ($isPost && $authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $result = $productController->rateProduct($productId, (int) $_SESSION['user_id'], $rating, $comment);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Évaluation enregistrée.' : flattenErrors($result['errors']));
        }
        redirect('product_show', ['id' => $productId]);
        break;

    case 'category_create':
        requireAdminAccess($authController);
        if ($isPost && $authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $result = $categoryController->create($post, (string) ($_SESSION['role'] ?? 'client'));
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Catégorie créée.' : flattenErrors($result['errors']));
        }
        redirect('categories');
        break;

    case 'category_delete':
        requireAdminAccess($authController);
        $id = (int) (filter_var($post['id'] ?? ($_GET['id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($isPost && $authController->verifyCsrfToken($post['csrf_token'] ?? null) && $id > 0) {
            $result = $categoryController->delete($id, (string) ($_SESSION['role'] ?? 'client'));
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Catégorie supprimée.' : flattenErrors($result['errors']));
        }
        redirect('categories');
        break;

    case 'exploitation_list':
    case 'exploitation_add':
    case 'exploitation_edit':
    case 'exploitation_delete':
    case 'parcelle_list':
    case 'parcelle_add':
    case 'parcelle_edit':
    case 'parcelle_delete':
    case 'admin_exploitations':
    case 'admin_exploitation_add':
    case 'admin_exploitation_edit':
    case 'admin_exploitation_delete':
    case 'admin_parcelles':
    case 'admin_parcelle_add':
    case 'admin_parcelle_edit':
    case 'admin_parcelle_delete':
        $exploitationController->handle($action, $post);
        break;

    default:
        http_response_code(404);
        render($authController, 'errors/404', [
            'pageTitle' => 'Page not found | AgriEco',
            'currentPage' => '',
        ]);
        break;
}