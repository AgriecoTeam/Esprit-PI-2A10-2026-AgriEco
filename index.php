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
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob:;");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$detectedBaseUrl = ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') ? '' : rtrim($scriptDir, '/');
define('BASE_URL', $detectedBaseUrl);
const SESSION_TIMEOUT = 1800;

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/UserModel.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/ModerationController.php';
require_once __DIR__ . '/controllers/PostController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/MessageController.php';
require_once __DIR__ . '/controllers/ReportController.php';
require_once __DIR__ . '/controllers/GroupController.php';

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
    $moderationController = new ModerationController($authController);
    $postController = new PostController($authController, $moderationController);
    $profileController = new ProfileController($authController);
    $messageController = new MessageController($authController);
    $reportController = new ReportController($authController);
    $groupController = new GroupController($authController);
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
    case 'feed':
        $viewerId = $authController->isAuthenticated() ? (int) ($_SESSION['user_id'] ?? 0) : null;
        $feedFilter = inputString($_GET, 'filter') === 'following' && $viewerId !== null ? 'following' : 'all';
        render($authController, $action === 'home' ? 'home' : 'social/feed', [
            'pageTitle' => 'AgriEco | Agricultural Social Network',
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

    case 'chat_edit_message':
        $authController->requireAuth();
        if (!$isPost) {
            redirect('chat');
        }
        $msgId = (int) (filter_var($post['message_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $result = $messageController->editMessage($msgId, $post);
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
            'pageTitle' => 'Reports | AgriEco',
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
            'adminSection' => 'Content Moderation',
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

    case 'register':
        if ($authController->isAuthenticated()) {
            redirect($authController->getRedirectAction());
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
            redirectToIntended($authController, $authController->hasRole('admin') ? 'admin' : 'feed');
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
                if ($redirectTarget !== null) {
                    $_SESSION['redirect_after_login'] = $redirectTarget;
                }
                setFlash('success', 'Welcome back, ' . (string) ($_SESSION['username'] ?? '') . '.');
                redirectToIntended($authController, $authController->hasRole('admin') ? 'admin' : 'feed');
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

        render($authController, 'user_space', [
            'pageTitle' => 'Dashboard | AgriEco',
            'currentPage' => 'dashboard',
            'user' => $user,
            'canWrite' => $authController->canWrite(),
            'errors' => $result['errors'],
            'old' => [
                'username' => inputString($post, 'username'),
                'email' => inputString($post, 'email'),
            ],
        ]);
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

    default:
        http_response_code(404);
        render($authController, 'errors/404', [
            'pageTitle' => 'Page not found | AgriEco',
            'currentPage' => '',
        ]);
        break;
}