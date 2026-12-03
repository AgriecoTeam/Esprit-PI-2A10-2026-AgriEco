<?php

ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');

if (isset($_SERVER['HTTPS']) &&$_SERVER['HTTPS'] === 'on') {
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
    if (time() - $_SESSION['last_activity'] > $timeout) {$_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],$params['domain'],
                $params['secure'],$params['httponly']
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

$controller = new AuthController();$donController = new DonController();

$action =$_GET['action'] ?? 'home';

if (!is_string($action)) {$action = 'home';
}

AccessControl::guard