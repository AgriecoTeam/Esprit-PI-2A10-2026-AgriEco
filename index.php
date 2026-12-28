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
    . "img-src 'self' data: blob: https://*.tile.openstreetmap.org;"
);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$appDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
define('BASE_URL', $appDir === '/' || $appDir === '.' ? '' : rtrim($appDir, '/'));
unset($appDir);
const SESSION_TIMEOUT = 1800;

date_default_timezone_set('Africa/Tunis');

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/models/EventCategoryModel.php';
require_once __DIR__ . '/models/EventModel.php';
require_once __DIR__ . '/models/EventParticipationModel.php';
require_once __DIR__ . '/models/AdminSchema.php';
require_once __DIR__ . '/models/AdminDashboard.php';
require_once __DIR__ . '/models/EventPayment.php';
require_once __DIR__ . '/models/CategoryModel.php';
require_once __DIR__ . '/models/ProductModel.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/EventCategoryController.php';
require_once __DIR__ . '/controllers/EventController.php';
require_once __DIR__ . '/controllers/AdminDashboardController.php';
require_once __DIR__ . '/controllers/CategoryController.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/ExploitationController.php';
require_once __DIR__ . '/controllers/ModerationController.php';
require_once __DIR__ . '/controllers/PostController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/MessageController.php';
require_once __DIR__ . '/controllers/ReportController.php';
require_once __DIR__ . '/controllers/GroupController.php';
require_once __DIR__ . '/controllers/DonController.php';
require_once __DIR__ . '/controllers/NotificationController.php';
require_once __DIR__ . '/views/partials/icons.php';

date_default_timezone_set('Africa/Tunis');

function redirect(string $action, array $params = []): void
{
    $query = http_build_query(['action' => $action] + $params);
    header('Location: ' . BASE_URL . '/index.php?' . $query);
    exit;
}

function redirectToIntended(AuthController $authController, string $fallbackAction): void
{
    $target = $_SESSION['redirect_after_login'] ?? null;
    unset($_SESSION['redirect_after_login']);
    $safe = $authController->sanitizeRedirectTarget(is_string($target) ? $target : null);
    if ($safe !== null) {
        header('Location: ' . BASE_URL . '/' . $safe);
        exit;
    }
    redirect($fallbackAction);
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

    // cloche du menu : nombre de notifications non lues de l'utilisateur connecté
    global $notificationController;
    $data['nbNotifications'] = isset($_SESSION['user_id'])
        ? $notificationController->compterNonLues((int) $_SESSION['user_id'])
        : 0;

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

function renderDashboardView(
    AuthController $authController,
    UserController $userController,
    EventController $eventController,
    UserModel $user,
    array $extra = []
): void {
    $userId = (int) $user->getId();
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

    render($authController, 'user_space', $extra + [
        'pageTitle' => 'Dashboard | AgriEco',
        'currentPage' => 'dashboard',
        'user' => $user,
        'canWrite' => $canWrite,
        'registrations' => $registrations,
        'upcomingEvents' => $upcomingGrid['events'],
        'myEvents' => $myEvents,
        'adminOverview' => $adminOverview,
    ]);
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
    $moderationController = new ModerationController($authController);
    $postController = new PostController($authController, $moderationController);
    $profileController = new ProfileController($authController);
    $messageController = new MessageController($authController);
    $reportController = new ReportController($authController);
    $groupController = new GroupController($authController);
    $donController = new DonController();
    $notificationController = new NotificationController();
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
    $authController->syncSessionUser();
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

    /* ==================== SOCIAL NETWORK (BEDIS) ==================== */
    case 'feed':
        $viewerId = $authController->isAuthenticated() ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $feedFilter = inputString($_GET, 'filter') === 'following' && $viewerId !== null ? 'following' : 'all';
        render($authController, 'social/feed', [
            'pageTitle' => 'Community Feed | AgriEco',
            'currentPage' => 'feed',
            'posts' => $postController->getFeedPosts($viewerId, $feedFilter),
            'recommendedGroups' => $groupController->getRecommendedGroups($viewerId),
            'feedFilter' => $feedFilter,
            'extraScripts' => ['assets/js/social.js'],
        ]);
        break;

    case 'post':
        $postId = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $viewerId = $authController->isAuthenticated() ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $singlePost = $postId > 0 ? $postController->getPostById($postId, $viewerId) : null;
        render($authController, 'social/post', [
            'pageTitle' => 'Post | AgriEco',
            'currentPage' => 'feed',
            'post' => $singlePost,
            'extraScripts' => ['assets/js/social.js'],
        ]);
        break;

    case 'post_create':
        if (!$isPost) {
            redirect('feed');
        }
        $result = $postController->createPost($post, $_FILES);
        $groupId = (int) (filter_var($post['group_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($result['success']) {
            if (($result['moderation_status'] ?? '') === 'pending') {
                setFlash('warning', 'Your post contains a word under review and has been sent to the administrator approval queue.');
            } else {
                setFlash('success', 'Your post has been published!');
            }
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        if ($groupId > 0) {
            redirect('group', ['id' => $groupId]);
        }
        redirect('feed');
        break;

    case 'post_react':
        if (!$isPost) {
            redirect('feed');
        }
        $postId = (int) (filter_var($post['post_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $reactionType = inputString($post, 'reaction_type');
        $result = $postController->toggleReaction($postId, $reactionType, $post);
        if ($authController->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result);
            exit;
        }
        if (!$result['success']) {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('post', ['id' => $postId]);
        break;

    case 'post_comment':
        if (!$isPost) {
            redirect('feed');
        }
        $postId = (int) (filter_var($post['post_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $postController->addComment($postId, $post);
        if ($authController->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result + [
                'author_name' => ($_SESSION['full_name'] ?? '') !== '' ? $_SESSION['full_name'] : ($_SESSION['username'] ?? ''),
                'author_id' => (int) ($_SESSION['user_id'] ?? 0),
                'author_avatar' => (string) ($_SESSION['avatar'] ?? ''),
            ]);
            exit;
        }
        if ($result['success']) {
            if (($result['moderation_status'] ?? '') === 'pending') {
                setFlash('warning', 'Your comment is awaiting moderator approval.');
            } else {
                setFlash('success', 'Comment posted.');
            }
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('post', ['id' => $postId]);
        break;

    case 'comment_edit':
        if (!$isPost) {
            redirect('feed');
        }
        $commentId = (int) (filter_var($post['comment_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $postController->editComment($commentId, $post);
        if ($result['success']) {
            if (($result['moderation_status'] ?? '') === 'pending') {
                setFlash('warning', 'Your edited comment is awaiting moderator approval.');
            } else {
                setFlash('success', 'Comment updated.');
            }
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        $pid = (int) ($result['post_id'] ?? 0);
        redirect($pid > 0 ? 'post' : 'feed', $pid > 0 ? ['id' => $pid] : []);
        break;

    case 'comment_delete':
        if (!$isPost) {
            redirect('feed');
        }
        $commentId = (int) (filter_var($post['comment_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $postController->deleteComment($commentId, $post);
        if ($result['success']) {
            setFlash('success', 'Comment deleted.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        $pid = (int) ($result['post_id'] ?? 0);
        redirect($pid > 0 ? 'post' : 'feed', $pid > 0 ? ['id' => $pid] : []);
        break;

    case 'post_share':
        if (!$isPost) {
            redirect('feed');
        }
        $postId = (int) (filter_var($post['post_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $postController->sharePost($postId, $post);
        if ($authController->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result);
            exit;
        }
        if ($result['success']) {
            $visMsg = ($result['visibility'] ?? 'public') === 'private'
                ? 'Post saved as a private share on your profile.'
                : 'Post shared publicly!';
            setFlash('success', $visMsg);
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('post', ['id' => $postId]);
        break;

    case 'share_remove':
        if (!$isPost) {
            redirect('feed');
        }
        $postId = (int) (filter_var($post['post_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $postController->removeShare($postId, $post);
        setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Shared post removed from your profile.' : flattenErrors($result['errors']));
        redirect('profile', ['id' => (int) ($_SESSION['user_id'] ?? 0)]);
        break;

    case 'post_delete':
        if (!$isPost) {
            redirect('feed');
        }
        $postId = (int) (filter_var($post['post_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $postController->deleteOwnPost($postId, $post);
        if ($result['success']) {
            setFlash('success', 'Post deleted.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('feed');
        break;

    case 'profile':
        $profileId = (int) (filter_var($_GET['id'] ?? ($_SESSION['user_id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $viewerId = $authController->isAuthenticated() ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $profile = $profileId > 0 ? $profileController->getProfile($profileId, $viewerId) : null;
        if ($profile === null) {
            http_response_code(404);
            render($authController, 'errors/404', ['pageTitle' => 'User not found | AgriEco', 'currentPage' => '']);
            break;
        }
        render($authController, 'social/profile', [
            'pageTitle' => $profile['user']->getDisplayName() . ' | AgriEco',
            'currentPage' => 'profile',
            'profile' => $profile,
            'posts' => $postController->getUserPosts($profileId, $viewerId),
            'extraScripts' => ['assets/js/social.js'],
        ]);
        break;

    case 'profile_edit':
        $authController->requireAuth('index.php?action=profile_edit');
        $me = (int) $_SESSION['user_id'];
        $currentUser = $authController->findById($me);
        $errors = [];
        $old = [
            'full_name' => $currentUser ? $currentUser->getFullName() : '',
            'location' => $currentUser ? $currentUser->getLocation() : '',
            'bio' => $currentUser ? $currentUser->getBio() : '',
        ];
        if ($isPost) {
            $old = [
                'full_name' => inputString($post, 'full_name'),
                'location' => inputString($post, 'location'),
                'bio' => inputString($post, 'bio'),
            ];
            $result = $profileController->updateOwnProfile($post, $_FILES);
            if ($result['success']) {
                setFlash('success', 'Profile updated successfully.');
                redirect('profile', ['id' => $me]);
            }
            $errors = $result['errors'];
        }
        render($authController, 'social/profile_edit', [
            'pageTitle' => 'Edit Profile | AgriEco',
            'currentPage' => 'profile',
            'errors' => $errors,
            'old' => $old,
        ]);
        break;

    case 'followers':
    case 'following':
        $profileId = (int) (filter_var($_GET['id'] ?? ($_SESSION['user_id'] ?? 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $targetUser = $profileId > 0 ? $authController->findById($profileId) : null;
        if ($targetUser === null) {
            http_response_code(404);
            render($authController, 'errors/404', ['pageTitle' => 'User not found | AgriEco', 'currentPage' => '']);
            break;
        }
        $list = $action === 'followers'
            ? $profileController->getFollowers($profileId)
            : $profileController->getFollowing($profileId);
        render($authController, 'social/follow_list', [
            'pageTitle' => ($action === 'followers' ? 'Followers' : 'Following') . ' | AgriEco',
            'currentPage' => 'profile',
            'listTitle' => $targetUser->getDisplayName() . ' — ' . ($action === 'followers' ? 'Followers' : 'Following'),
            'targetUser' => $targetUser,
            'users' => $list,
        ]);
        break;

    case 'follow_toggle':
        if (!$isPost) {
            redirect('feed');
        }
        $targetId = (int) (filter_var($post['user_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $profileController->toggleFollow($targetId, $post);
        if (!$result['success']) {
            setFlash('error', flattenErrors($result['errors']));
        }
        if (inputString($post, 'redirect_to') === 'profile' && $targetId > 0) {
            redirect('profile', ['id' => $targetId]);
        }
        redirect('feed');
        break;

    case 'chat':
        $authController->requireAuth();
        $me = (int) $_SESSION['user_id'];
        $targetUserId = (int) (filter_var($_GET['user_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($targetUserId > 0) {
            $convRes = $messageController->getOrCreateConversation($targetUserId);
            if ($convRes['success']) {
                redirect('chat', ['conversation_id' => $convRes['conversation_id']]);
            }
            setFlash('error', flattenErrors($convRes['errors']));
            redirect('chat');
        }
        $convId = (int) (filter_var($_GET['conversation_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $activeConversation = null;
        if ($convId > 0) {
            $details = $messageController->getConversationDetails($convId, $me);
            if ($details !== null && !empty($details['forbidden'])) {
                http_response_code(403);
                render($authController, 'errors/403', ['pageTitle' => 'Access denied | AgriEco', 'currentPage' => 'chat']);
                break;
            }
            $activeConversation = $details;
        }
        render($authController, 'chat/index', [
            'pageTitle' => 'Messages | AgriEco',
            'currentPage' => 'chat',
            'conversations' => $messageController->getUserConversations($me),
            'activeConversation' => $activeConversation,
            'recipients' => $messageController->getAvailableRecipients($me),
            'extraScripts' => ['assets/js/social.js'],
        ]);
        break;

    case 'chat_send':
        $authController->requireAuth();
        if (!$isPost) {
            redirect('chat');
        }
        $convId = (int) (filter_var($post['conversation_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $messageController->sendMessage($convId, $post);
        if ($authController->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result);
            exit;
        }
        if (!$result['success']) {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('chat', ['conversation_id' => $convId]);
        break;

    case 'chat_poll':
        $authController->requireAuth();
        $me = (int) $_SESSION['user_id'];
        $convId = (int) (filter_var($_GET['conversation_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $details = $convId > 0 ? $messageController->getConversationDetails($convId, $me) : null;
        header('Content-Type: application/json; charset=utf-8');
        if ($details === null || !empty($details['forbidden'])) {
            http_response_code(403);
            echo json_encode(['success' => false]);
            exit;
        }
        echo json_encode(['success' => true, 'messages' => $details['messages'], 'other_user' => $details['other_user']]);
        exit;

    case 'chat_delete_message':
        $authController->requireAuth();
        if (!$isPost) {
            redirect('chat');
        }
        $msgId = (int) (filter_var($post['message_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $messageController->deleteMessage($msgId, $post);
        if ($authController->isAjaxRequest()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result);
            exit;
        }
        if (!$result['success']) {
            setFlash('error', flattenErrors($result['errors']));
        }
        $cid = (int) ($result['conversation_id'] ?? 0);
        redirect('chat', $cid > 0 ? ['conversation_id' => $cid] : []);
        break;

    case 'chat_widget_data':
        $authController->requireAuth();
        $me = (int) $_SESSION['user_id'];
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'unread_total' => $messageController->getTotalUnreadCount($me),
            'conversations' => $messageController->getUserConversations($me),
            'recipients' => $messageController->getAvailableRecipients($me),
        ]);
        exit;

    case 'chat_start':
        $authController->requireAuth();
        header('Content-Type: application/json; charset=utf-8');
        if (!$isPost || !$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
            http_response_code(400);
            echo json_encode(['success' => false]);
            exit;
        }
        $targetUserId = (int) (filter_var($post['user_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        echo json_encode($messageController->getOrCreateConversation($targetUserId));
        exit;

    case 'report_submit':
        $authController->requireAuth();
        if (!$isPost) {
            redirect('feed');
        }
        $result = $reportController->submitReport($post, $_FILES);
        if ($result['success']) {
            setFlash('success', 'Thank you. Your report has been submitted to the administrators.');
        } else {
            setFlash('error', flattenErrors($result['errors']));
        }
        redirect('feed');
        break;

    case 'admin_reports':
        requireAdminAccess($authController);
        $repData = $reportController->getAdminReports();
        render($authController, 'admin_reports', [
            'pageTitle' => 'Reports & Spam | AgriEco',
            'currentPage' => 'reports',
            'adminSection' => 'Reports & Spam',
        ] + $repData, 'layout_admin');
        break;

    case 'report_status':
        requireAdminAccess($authController);
        if ($isPost) {
            $rid = (int) (filter_var($post['report_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $st = inputString($post, 'status');
            $res = $reportController->updateStatus($rid, $st, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Report status updated.' : flattenErrors($res['errors']));
        }
        redirect('admin_reports');
        break;

    case 'report_not_spam':
        requireAdminAccess($authController);
        if ($isPost) {
            $rid = (int) (filter_var($post['report_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $reportController->markNotSpam($rid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Report moved to regular reports.' : flattenErrors($res['errors']));
        }
        redirect('admin_reports');
        break;

    case 'report_delete':
        requireAdminAccess($authController);
        if ($isPost) {
            $rid = (int) (filter_var($post['report_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $reportController->deleteReport($rid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Report deleted.' : flattenErrors($res['errors']));
        }
        redirect('admin_reports');
        break;

    case 'groups':
        $viewerId = $authController->isAuthenticated() ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $search = inputString($_GET, 'q');
        $category = inputString($_GET, 'category');
        $invitations = $viewerId !== null ? $groupController->getPendingInvitations($viewerId) : [];
        render($authController, 'groups/index', [
            'pageTitle' => 'Agricultural Groups | AgriEco',
            'currentPage' => 'groups',
            'groups' => $groupController->listGroups($viewerId, $search, $category),
            'invitations' => $invitations,
            'search' => $search,
            'selectedCategory' => $category,
        ]);
        break;

    case 'group':
        $gid = (int) (filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $viewerId = $authController->isAuthenticated() ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $details = $gid > 0 ? $groupController->getGroupDetails($gid, $viewerId) : null;
        if ($details === null) {
            http_response_code(404);
            render($authController, 'errors/404', ['pageTitle' => 'Group not found | AgriEco', 'currentPage' => 'groups']);
            break;
        }
        if (!empty($details['forbidden'])) {
            http_response_code(403);
            render($authController, 'errors/403', ['pageTitle' => 'Private Group | AgriEco', 'currentPage' => 'groups']);
            break;
        }
        render($authController, 'groups/show', [
            'pageTitle' => $details['group']['name'] . ' | AgriEco',
            'currentPage' => 'groups',
            'groupDetails' => $details,
            'posts' => $postController->getGroupPosts($gid, $viewerId),
            'extraScripts' => ['assets/js/social.js'],
        ]);
        break;

    case 'group_create':
        $authController->requireAuth('index.php?action=group_create');
        if ($authController->hasRole('admin')) {
            http_response_code(403);
            render($authController, 'errors/403', ['pageTitle' => 'Access denied | AgriEco', 'currentPage' => 'groups']);
            break;
        }
        $errors = [];
        $old = ['name' => '', 'description' => '', 'category' => 'Olive Farming', 'privacy' => 'public'];
        if ($isPost) {
            $old = [
                'name' => inputString($post, 'name'),
                'description' => inputString($post, 'description'),
                'category' => inputString($post, 'category') ?: 'Olive Farming',
                'privacy' => inputString($post, 'privacy') ?: 'public',
            ];
            $res = $groupController->createGroup($post, $_FILES);
            if ($res['success']) {
                setFlash('success', 'Group created!');
                redirect('group', ['id' => $res['group_id']]);
            }
            $errors = $res['errors'];
        }
        render($authController, 'groups/create', [
            'pageTitle' => 'Create Group | AgriEco',
            'currentPage' => 'groups',
            'errors' => $errors,
            'old' => $old,
        ]);
        break;

    case 'group_join':
        if (!$isPost) {
            redirect('groups');
        }
        $gid = (int) (filter_var($post['group_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $res = $groupController->joinPublicGroup($gid, $post);
        setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'You joined the group!' : flattenErrors($res['errors']));
        redirect('group', ['id' => $gid]);
        break;

    case 'group_leave':
        if (!$isPost) {
            redirect('groups');
        }
        $gid = (int) (filter_var($post['group_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $res = $groupController->leaveGroup($gid, $post);
        setFlash($res['success'] ? 'info' : 'error', $res['success'] ? 'You left the group.' : flattenErrors($res['errors']));
        redirect('groups');
        break;

    case 'group_invite':
        if (!$isPost) {
            redirect('groups');
        }
        $gid = (int) (filter_var($post['group_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $res = $groupController->inviteUser($gid, $post);
        setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Invitation sent!' : flattenErrors($res['errors']));
        redirect('group', ['id' => $gid]);
        break;

    case 'group_invite_respond':
        if (!$isPost) {
            redirect('groups');
        }
        $invId = (int) (filter_var($post['invitation_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $decision = inputString($post, 'decision') === 'accept' ? 'accept' : 'decline';
        $res = $groupController->respondInvitation($invId, $decision, $post);
        if ($res['success']) {
            setFlash('success', !empty($res['accepted']) ? 'You joined the private group!' : 'Invitation declined.');
            if (!empty($res['accepted']) && !empty($res['group_id'])) {
                redirect('group', ['id' => $res['group_id']]);
            }
        } else {
            setFlash('error', flattenErrors($res['errors']));
        }
        redirect('groups');
        break;

    case 'admin_moderation':
        requireAdminAccess($authController);
        $modData = $moderationController->getDashboardData();
        render($authController, 'admin_moderation', [
            'pageTitle' => 'Content Moderation | AgriEco',
            'currentPage' => 'moderation',
            'adminSection' => 'Social Moderation',
        ] + $modData, 'layout_admin');
        break;

    case 'moderation_approve_word':
        requireAdminAccess($authController);
        if ($isPost) {
            $pid = (int) (filter_var($post['pending_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $moderationController->approveSuspiciousWord($pid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Word approved and saved. Pending content re-evaluated.' : flattenErrors($res['errors']));
        }
        redirect('admin_moderation');
        break;

    case 'moderation_reject_word':
        requireAdminAccess($authController);
        if ($isPost) {
            $pid = (int) (filter_var($post['pending_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $moderationController->rejectSuspiciousWord($pid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Word rejected and added to prohibited list.' : flattenErrors($res['errors']));
        }
        redirect('admin_moderation');
        break;

    case 'moderation_mask_content':
        requireAdminAccess($authController);
        if ($isPost) {
            $ctype = inputString($post, 'content_type') === 'comment' ? 'comment' : 'post';
            $cid = (int) (filter_var($post['content_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $moderationController->maskContent($ctype, $cid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Content masked.' : flattenErrors($res['errors']));
        }
        redirect('admin_moderation');
        break;

    case 'moderation_delete_content':
        requireAdminAccess($authController);
        if ($isPost) {
            $ctype = inputString($post, 'content_type') === 'comment' ? 'comment' : 'post';
            $cid = (int) (filter_var($post['content_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $moderationController->deleteContent($ctype, $cid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Content deleted.' : flattenErrors($res['errors']));
        }
        redirect('admin_moderation');
        break;

    case 'moderation_add_word':
        requireAdminAccess($authController);
        if ($isPost) {
            $ltype = inputString($post, 'list_type') === 'approved' ? 'approved' : 'prohibited';
            $res = $moderationController->addWord($ltype, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Word added to ' . $ltype . ' list.' : flattenErrors($res['errors']));
        }
        redirect('admin_moderation');
        break;

    case 'moderation_remove_word':
        requireAdminAccess($authController);
        if ($isPost) {
            $ltype = inputString($post, 'list_type') === 'approved' ? 'approved' : 'prohibited';
            $wid = (int) (filter_var($post['word_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
            $res = $moderationController->removeWord($ltype, $wid, $post);
            setFlash($res['success'] ? 'success' : 'error', $res['success'] ? 'Word removed.' : flattenErrors($res['errors']));
        }
        redirect('admin_moderation');
        break;

    /* ==================== AUTH & DASHBOARD ==================== */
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
            redirectToIntended($authController, $authController->hasRole('admin') ? 'admin' : 'dashboard');
        }

        $nextEventParam = (int) (filter_var($_GET['next_event'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($nextEventParam > 0) {
            $_SESSION['next_event'] = $nextEventParam;
        }

        $errors = [];
        $old = ['email' => ''];
        $redirectTarget = $authController->sanitizeRedirectTarget(
            inputString($_GET, 'redirect') ?: inputString($post, 'redirect') ?: ($_SESSION['redirect_after_login'] ?? null)
        );
        $data = [
            'pageTitle' => 'Login | AgriEco',
            'currentPage' => 'login',
            'redirectTarget' => $redirectTarget,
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
                if ($redirectTarget !== null) {
                    $_SESSION['redirect_after_login'] = $redirectTarget;
                }
                redirectToIntended($authController, $authController->hasRole('admin') ? 'admin' : 'dashboard');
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

        renderDashboardView($authController, $userController, $eventController, $user);
        break;

    case 'update_profile':
        if (!$authController->isAuthenticated()) {
            setFlash('warning', 'Please log in to continue.');
            redirect('login');
        }

        if (!$isPost) {
            redirect('dashboard');
        }

        $result = $authController->updateProfile($post);

        if ($result['success']) {
            setFlash('success', 'Your profile has been updated.');
            redirect('dashboard');
        }

        $user = $authController->findById((int) $_SESSION['user_id']);
        if ($user === null) {
            $authController->logout();
            redirect('login');
        }

        renderDashboardView($authController, $userController, $eventController, $user, [
            'errors' => $result['errors'],
            'old' => [
                'username' => inputString($post, 'username'),
                'email' => inputString($post, 'email'),
            ],
        ]);
        break;

    /* ==================== ADMIN BACK OFFICE (LEITH) ==================== */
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
        requireAdminAccess($authController);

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

    /* ==================== EVENTS MODULE (LEITH) ==================== */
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
            render($authController, 'errors/403', ['pageTitle' => 'Access Denied | AgriEco', 'currentPage' => 'events']);
            break;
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
            render($authController, 'errors/403', ['pageTitle' => 'Access Denied | AgriEco', 'currentPage' => 'events']);
            break;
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
            render($authController, 'errors/403', ['pageTitle' => 'Access Denied | AgriEco', 'currentPage' => 'events']);
            break;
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
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Event cancelled.' : flattenErrors($result['errors']));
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
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Event deleted successfully.' : flattenErrors($result['errors']));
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
        setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'You have successfully joined this event.' : flattenErrors($result['errors']));
        redirect('events_show', ['id' => $id]);
        break;

    case 'events_leave':
        if (!$authController->isAuthenticated()) {
            redirect('login');
        }

        $id = (int) (filter_var($post['event_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        if ($isPost) {
            $result = $eventController->cancelParticipation($id, $post);
            setFlash($result['success'] ? 'success' : 'error', $result['success'] ? 'Your registration has been cancelled.' : flattenErrors($result['errors']));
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

    /* ==================== PRODUCTS & CATEGORIES MODULE (LEITH) ==================== */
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
        $relatedProducts = $productController->listRelated($product->getCategoryId(), $product->getId(), 4);
        render($authController, 'products/detail', [
            'pageTitle' => $product->getLabel() . ' | AgriEco',
            'currentPage' => 'catalogue',
            'product' => $product,
            'ratingSummary' => $ratingSummary,
            'relatedProducts' => $relatedProducts,
        ]);
        break;

    case 'cart_add':
        if (!$isPost || !$authController->verifyCsrfToken($post['csrf_token'] ?? null)) {
            redirect('products');
        }
        $productId = (int) (filter_var($post['product_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $qty = max(1, (int) (filter_var($post['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1));
        if ($productId > 0) {
            $product = $productController->findById($productId);
            if ($product !== null && $product->getQuantity() > 0) {
                $qty = min($qty, $product->getQuantity());
                $_SESSION['cart'][$productId] = (int) ($_SESSION['cart'][$productId] ?? 0) + $qty;
                setFlash('success', 'Added to cart');
            } else {
                setFlash('error', 'This product is currently out of stock.');
            }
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
            render($authController, 'errors/403', ['pageTitle' => 'Access Denied | AgriEco', 'currentPage' => 'catalogue']);
            break;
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

    /* ==================== FARMS & PARCELS MODULE (LEITH) ==================== */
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
            $notificationController->addNotification(new NotificationModel(
                null,
                $_SESSION['username'] . ' demande ' . $demande->getQuantiteKg() . ' kg de ' . $don['produit'] . '.',
                'don_suivi',
                0,
                (int) $don['id_agriculteur']
            ));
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
                    $notificationController->addNotification(new NotificationModel(
                        null,
                        $_SESSION['username'] . ' demande ' . $part['quantite_kg'] . ' kg de ' . $produit . '.',
                        'don_suivi',
                        0,
                        (int) $part['id_agriculteur']
                    ));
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
                    $notificationController->addNotification(new NotificationModel(
                        null,
                        'Demande acceptée : ' . $don['produit'] . ' chez ' . $_SESSION['username'] . '. Votre bon de retrait est prêt.',
                        'don_mes_demandes',
                        0,
                        (int) $demande['id_association']
                    ));
                    if ($donController->notifierAcceptation($demande['id'], $codeRetrait)) {
                        setFlash('success', 'Demande acceptée, stock mis à jour et e-mail envoyé.');
                    } else {
                        setFlash('warning', "Demande acceptée, mais l'e-mail n'a pas pu être envoyé.");
                    }
                }
            } else {
                $donController->refuserDemande($demande['id']);
                $notificationController->addNotification(new NotificationModel(
                    null,
                    'Demande refusée : ' . $don['produit'] . ' chez ' . $_SESSION['username'] . '.',
                    'don_mes_demandes',
                    0,
                    (int) $demande['id_association']
                ));
                if ($donController->notifierRefus($demande['id'])) {
                    setFlash('success', 'Demande refusée et e-mail envoyé.');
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
        if ($resultat['succes']) {
            $demande = $donController->getDemandeParCode($post['code_retrait']);
            $notificationController->addNotification(new NotificationModel(
                null,
                'Retrait confirmé : ' . $demande['produit'] . ' chez ' . $_SESSION['username'] . '.',
                'don_mes_demandes',
                0,
                (int) $demande['id_association']
            ));
        }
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

        $donsAlertes = $donController->donsProchesExpiration();
        $bilan = $donController->envoyerAlertesExpiration();

        // notification dans le site, même si l'e-mail échoue ; le don est alors marqué comme alerté
        foreach ($donsAlertes as $don) {
            $notificationController->addNotification(new NotificationModel(
                null,
                'Votre don ' . $don['produit'] . ' expire le ' . date('d/m/Y', strtotime($don['date_limite'])) . '.',
                'don_suivi',
                0,
                (int) $don['id_agriculteur']
            ));
        }
        $donController->marquerDonsAlertes(array_column($donsAlertes, 'id'));

        if ($bilan['nb_dons'] === 0) {
            setFlash('info', "Aucun don disponible n'expire dans les 2 prochains jours (ou déjà alerté).");
        } elseif ($bilan['nb_echecs'] > 0) {
            setFlash(
                'warning',
                'Agriculteurs prévenus dans le site. E-mails envoyés : ' . $bilan['nb_envoyes'] . ', échecs : ' . $bilan['nb_echecs'] . '.'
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

    // ------------------------------------------------ Notifications dans le site
    case 'notifications':     // GET : la liste ; POST : tout marquer comme lu

        if (!$authController->isAuthenticated()) {
            redirect('login');
        }
        requireDonCsrf($authController, $isPost, $post);

        $idUser = (int) $_SESSION['user_id'];

        if ($isPost) {
            $notificationController->marquerToutesLues($idUser);
            redirect('notifications');
        }

        render($authController, 'notifications', [
            'pageTitle' => 'Mes notifications | AgriEco',
            'currentPage' => 'notifications',
            'notifications' => $notificationController->listeNotifications($idUser),
        ]);
        break;

    case 'notification_ouvrir':     // marque UNE notification comme lue, puis ouvre la page concernée

        if (!$authController->isAuthenticated()) {
            redirect('login');
        }
        requireDonCsrf($authController, $isPost, $post);

        $idUser = (int) $_SESSION['user_id'];
        $notification = $notificationController->getNotification((int) ($post['id_notification'] ?? 0), $idUser);

        if (!$notification) {
            redirect('notifications');
        }

        $notificationController->marquerLue($notification['id'], $idUser);
        redirect($notification['page']);

    default:
        http_response_code(404);
        render($authController, 'errors/404', [
            'pageTitle' => 'Page not found | AgriEco',
            'currentPage' => '',
        ]);
        break;
}
