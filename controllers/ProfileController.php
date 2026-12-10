<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/AuthController.php';

class ProfileController
{
    private const MAX_AVATAR_BYTES = 2 * 1024 * 1024;

    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    public function getProfile(int $userId, ?int $viewerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, email, role, can_write, full_name, bio, location, avatar, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $user = UserModel::fromArray($row);

        $followersStmt = $this->db->prepare('SELECT COUNT(*) FROM follows WHERE following_id = :uid');
        $followersStmt->execute(['uid' => $userId]);
        $followersCount = (int) $followersStmt->fetchColumn();

        $followingStmt = $this->db->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = :uid');
        $followingStmt->execute(['uid' => $userId]);
        $followingCount = (int) $followingStmt->fetchColumn();

        $postsStmt = $this->db->prepare("SELECT COUNT(*) FROM posts WHERE user_id = :uid AND moderation_status IN ('published', 'masked')");
        $postsStmt->execute(['uid' => $userId]);
        $postsCount = (int) $postsStmt->fetchColumn();

        $isFollowing = false;
        if ($viewerId !== null && $viewerId !== $userId) {
            $fStmt = $this->db->prepare('SELECT 1 FROM follows WHERE follower_id = :fid AND following_id = :tid LIMIT 1');
            $fStmt->execute(['fid' => $viewerId, 'tid' => $userId]);
            $isFollowing = (bool) $fStmt->fetchColumn();
        }

        return [
            'user' => $user,
            'followers_count' => $followersCount,
            'following_count' => $followingCount,
            'posts_count' => $postsCount,
            'is_following' => $isFollowing,
        ];
    }

    public function toggleFollow(int $targetUserId, array $post): array
    {
        $this->auth->requireAuth('index.php?action=profile&id=' . $targetUserId);

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $followerId = (int) $_SESSION['user_id'];
        if ($this->auth->hasRole('admin')) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['follow' => 'Administrators cannot follow users.']];
        }
        if ($followerId === $targetUserId) {
            return ['success' => false, 'errors' => ['follow' => 'You cannot follow yourself.']];
        }

        $existsStmt = $this->db->prepare('SELECT id, role FROM users WHERE id = :id LIMIT 1');
        $existsStmt->execute(['id' => $targetUserId]);
        $targetRow = $existsStmt->fetch();
        if (!$targetRow) {
            return ['success' => false, 'errors' => ['user' => 'User not found.']];
        }
        if (($targetRow['role'] ?? '') === 'admin') {
            http_response_code(403);
            return ['success' => false, 'errors' => ['follow' => 'Administrators cannot be followed.']];
        }

        $check = $this->db->prepare('SELECT id FROM follows WHERE follower_id = :fid AND following_id = :tid LIMIT 1');
        $check->execute(['fid' => $followerId, 'tid' => $targetUserId]);
        $existingId = $check->fetchColumn();

        if ($existingId !== false) {
            $this->db->prepare('DELETE FROM follows WHERE id = :id')->execute(['id' => (int) $existingId]);
            $isFollowing = false;
        } else {
            $this->db->prepare('INSERT IGNORE INTO follows (follower_id, following_id) VALUES (:fid, :tid)')
                ->execute(['fid' => $followerId, 'tid' => $targetUserId]);
            $isFollowing = true;
        }

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM follows WHERE following_id = :uid');
        $countStmt->execute(['uid' => $targetUserId]);

        return [
            'success' => true,
            'is_following' => $isFollowing,
            'followers_count' => (int) $countStmt->fetchColumn(),
        ];
    }

    public function getFollowers(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.full_name, u.role, u.avatar, u.location
             FROM follows f
             JOIN users u ON u.id = f.follower_id
             WHERE f.following_id = :uid AND u.role != 'admin'
             ORDER BY f.created_at DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getFollowing(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.full_name, u.role, u.avatar, u.location
             FROM follows f
             JOIN users u ON u.id = f.following_id
             WHERE f.follower_id = :uid AND u.role != 'admin'
             ORDER BY f.created_at DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getDiscoverUsers(?int $viewerId, int $limit = 6): array
    {
        $limit = max(1, min(20, $limit));
        if ($viewerId !== null) {
            $stmt = $this->db->prepare(
                "SELECT u.id, u.username, u.full_name, u.role, u.avatar, u.location,
                        EXISTS(SELECT 1 FROM follows f WHERE f.follower_id = :v1 AND f.following_id = u.id) AS is_following
                 FROM users u
                 WHERE u.id != :v2 AND u.role != 'admin'
                 ORDER BY (u.role = 'agriculteur') DESC, is_following ASC, u.created_at DESC
                 LIMIT :lim"
            );
            $stmt->bindValue(':v1', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':v2', $viewerId, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare(
                "SELECT u.id, u.username, u.full_name, u.role, u.avatar, u.location, 0 AS is_following
                 FROM users u
                 WHERE u.role != 'admin'
                 ORDER BY (u.role = 'agriculteur') DESC, u.created_at DESC
                 LIMIT :lim"
            );
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateOwnProfile(array $post, array $files = []): array
    {
        $this->auth->requireAuth('index.php?action=profile_edit');

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $fullName = trim((string) ($post['full_name'] ?? ''));
        $bio = trim((string) ($post['bio'] ?? ''));
        $location = trim((string) ($post['location'] ?? ''));

        $errors = [];
        if (mb_strlen($fullName, 'UTF-8') > 120) {
            $errors['full_name'] = 'Display name cannot exceed 120 characters.';
        }
        if (mb_strlen($bio, 'UTF-8') > 500) {
            $errors['bio'] = 'Bio cannot exceed 500 characters.';
        }
        if (mb_strlen($location, 'UTF-8') > 120) {
            $errors['location'] = 'Location cannot exceed 120 characters.';
        }

        $avatarPath = null;
        $hasAvatar = isset($files['avatar']) && ($files['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasAvatar) {
            $upload = $this->handleAvatarUpload($files['avatar']);
            if (!$upload['success']) {
                $errors['avatar'] = $upload['error'];
            } else {
                $avatarPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($avatarPath !== null) {
            $stmt = $this->db->prepare(
                'UPDATE users SET full_name = :fn, bio = :bio, location = :loc, avatar = :av WHERE id = :id'
            );
            $stmt->execute(['fn' => $fullName, 'bio' => $bio, 'loc' => $location, 'av' => $avatarPath, 'id' => $userId]);
            $_SESSION['avatar'] = $avatarPath;
        } else {
            $stmt = $this->db->prepare(
                'UPDATE users SET full_name = :fn, bio = :bio, location = :loc WHERE id = :id'
            );
            $stmt->execute(['fn' => $fullName, 'bio' => $bio, 'loc' => $location, 'id' => $userId]);
        }

        $_SESSION['full_name'] = $fullName;

        return ['success' => true, 'errors' => []];
    }

    private function handleAvatarUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Avatar upload failed.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => 'Invalid avatar file.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            return ['success' => false, 'error' => 'Avatar must be JPG, PNG, or WEBP.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_AVATAR_BYTES) {
            return ['success' => false, 'error' => 'Avatar must be under 2 MB.'];
        }

        $dir = dirname(__DIR__) . '/uploads/avatars';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['success' => false, 'error' => 'Could not create avatar directory.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmpPath, $dir . '/' . $filename)) {
            return ['success' => false, 'error' => 'Could not save avatar.'];
        }

        return ['success' => true, 'path' => 'uploads/avatars/' . $filename];
    }
}
