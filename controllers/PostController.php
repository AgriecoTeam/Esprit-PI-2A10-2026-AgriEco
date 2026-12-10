<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ModerationController.php';

class PostController
{
    public const REACTIONS = [
        'like'  => ['emoji' => '👍', 'label' => 'Like'],
        'love'  => ['emoji' => '❤️', 'label' => 'Love'],
        'haha'  => ['emoji' => '😂', 'label' => 'Haha'],
        'wow'   => ['emoji' => '😮', 'label' => 'Wow'],
        'sad'   => ['emoji' => '😢', 'label' => 'Sad'],
        'angry' => ['emoji' => '😡', 'label' => 'Angry'],
    ];

    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    private const MAX_GIF_BYTES = 8 * 1024 * 1024;

    private PDO $db;
    private AuthController $auth;
    private ModerationController $moderation;

    public function __construct(?AuthController $auth = null, ?ModerationController $moderation = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
        $this->moderation = $moderation ?? new ModerationController($this->auth);
    }

    public function createPost(array $post, array $files = []): array
    {
        $this->auth->requireWriteAccess();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $content = trim((string) ($post['content'] ?? ''));
        $selectedGif = trim((string) ($post['selected_gif'] ?? ''));
        $groupId = (int) (filter_var($post['group_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);

        if ($groupId > 0) {
            $gmStmt = $this->db->prepare('SELECT 1 FROM group_members WHERE group_id = :gid AND user_id = :uid LIMIT 1');
            $gmStmt->execute(['gid' => $groupId, 'uid' => $userId]);
            if (!$gmStmt->fetchColumn()) {
                return ['success' => false, 'errors' => ['group' => 'You must be a member of this group to post.']];
            }
        }

        $hasUpload = isset($files['media']) && ($files['media']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($content === '' && !$hasUpload && $selectedGif === '') {
            return ['success' => false, 'errors' => ['content' => 'Please write something or attach an image or GIF.']];
        }

        if (mb_strlen($content, 'UTF-8') > 5000) {
            return ['success' => false, 'errors' => ['content' => 'Post description cannot exceed 5000 characters.']];
        }

        $mediaItems = [];

        if ($hasUpload) {
            $uploadResult = $this->handleMediaUpload($files['media']);
            if (!$uploadResult['success']) {
                return ['success' => false, 'errors' => ['media' => $uploadResult['error']]];
            }
            $mediaItems[] = $uploadResult['media'];
        }

        if ($selectedGif !== '' && $this->isAllowedBuiltInGif($selectedGif)) {
            $mediaItems[] = ['type' => 'gif', 'path' => $selectedGif];
        }

        $analysis = $content !== ''
            ? $this->moderation->analyzeText($content)
            : ['original' => '', 'display' => '', 'status' => 'published', 'has_suspicious' => false, 'suspicious_words' => []];

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO posts (user_id, group_id, original_content, display_content, moderation_status)
                 VALUES (:uid, :gid, :orig, :disp, :status)'
            );
            $stmt->execute([
                'uid' => $userId,
                'gid' => $groupId > 0 ? $groupId : null,
                'orig' => $analysis['original'],
                'disp' => $analysis['display'],
                'status' => $analysis['status'],
            ]);
            $postId = (int) $this->db->lastInsertId();

            foreach ($mediaItems as $media) {
                $mStmt = $this->db->prepare(
                    'INSERT INTO post_media (post_id, media_type, file_path) VALUES (:pid, :mtype, :fpath)'
                );
                $mStmt->execute([
                    'pid' => $postId,
                    'mtype' => $media['type'],
                    'fpath' => $media['path'],
                ]);
            }

            if ($analysis['has_suspicious']) {
                $this->moderation->queueSuspiciousContent('post', $postId, $userId, $analysis['suspicious_words']);
            }

            $this->db->commit();

            return [
                'success' => true,
                'errors' => [],
                'post_id' => $postId,
                'moderation_status' => $analysis['status'],
                'has_prohibited' => $analysis['has_prohibited'] ?? false,
            ];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => ['general' => 'Could not publish post. Please try again.']];
        }
    }

    private function handleMediaUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'File upload failed. Please try again.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => 'Invalid upload source.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);

        $allowed = [
            'image/jpeg' => ['ext' => 'jpg', 'type' => 'image', 'max' => self::MAX_IMAGE_BYTES],
            'image/png'  => ['ext' => 'png', 'type' => 'image', 'max' => self::MAX_IMAGE_BYTES],
            'image/webp' => ['ext' => 'webp', 'type' => 'image', 'max' => self::MAX_IMAGE_BYTES],
            'image/gif'  => ['ext' => 'gif', 'type' => 'gif', 'max' => self::MAX_GIF_BYTES],
        ];

        if (!isset($allowed[$mime])) {
            return ['success' => false, 'error' => 'Only JPG, PNG, WEBP images and GIF files are allowed.'];
        }

        $spec = $allowed[$mime];
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $spec['max']) {
            return ['success' => false, 'error' => 'File size exceeds the allowed limit.'];
        }

        $uploadDir = dirname(__DIR__) . '/uploads/posts';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'error' => 'Could not prepare upload directory.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $spec['ext'];
        $destPath = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['success' => false, 'error' => 'Could not save uploaded file.'];
        }

        return [
            'success' => true,
            'media' => [
                'type' => $spec['type'],
                'path' => 'uploads/posts/' . $filename,
            ],
        ];
    }

    private function isAllowedBuiltInGif(string $path): bool
    {
        return (bool) preg_match('#^assets/gifs/[a-zA-Z0-9_-]+\.(gif|svg)$#', $path)
            && is_file(dirname(__DIR__) . '/' . $path);
    }

    public function getFeedPosts(?int $viewerId, string $filter = 'all', int $limit = 30, int $offset = 0): array
    {
        $limit = max(1, min(50, $limit));
        $offset = max(0, $offset);

        if ($viewerId !== null && $filter === 'following') {
            $sql = "
                SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                       1 AS is_following,
                       NULL AS shared_by_id, NULL AS shared_by_username, NULL AS shared_by_name, NULL AS share_visibility, p.created_at AS sort_time
                FROM posts p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN follows f ON f.following_id = p.user_id AND f.follower_id = :viewer1
                WHERE p.group_id IS NULL AND p.moderation_status IN ('published', 'masked')
                  AND (f.id IS NOT NULL OR p.user_id = :viewer2)
                UNION ALL
                SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                       1 AS is_following,
                       su.id AS shared_by_id, su.username AS shared_by_username, su.full_name AS shared_by_name, ps.visibility AS share_visibility, ps.created_at AS sort_time
                FROM post_shares ps
                JOIN posts p ON p.id = ps.post_id
                JOIN users u ON u.id = p.user_id
                JOIN users su ON su.id = ps.user_id
                LEFT JOIN follows f ON f.following_id = ps.user_id AND f.follower_id = :viewer3
                WHERE p.group_id IS NULL AND p.moderation_status IN ('published', 'masked')
                  AND (ps.visibility = 'public' OR ps.user_id = :viewer5)
                  AND (f.id IS NOT NULL OR ps.user_id = :viewer4)
                ORDER BY sort_time DESC
                LIMIT :lim OFFSET :off
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':viewer1', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer2', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer3', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer4', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer5', $viewerId, PDO::PARAM_INT);
        } elseif ($viewerId !== null) {
            $sql = "
                SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                       CASE WHEN f.id IS NOT NULL OR p.user_id = :viewer1 THEN 1 ELSE 0 END AS is_following,
                       NULL AS shared_by_id, NULL AS shared_by_username, NULL AS shared_by_name, NULL AS share_visibility, p.created_at AS sort_time
                FROM posts p
                JOIN users u ON u.id = p.user_id
                LEFT JOIN follows f ON f.following_id = p.user_id AND f.follower_id = :viewer2
                WHERE p.group_id IS NULL AND p.moderation_status IN ('published', 'masked')
                UNION ALL
                SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                       CASE WHEN f.id IS NOT NULL OR ps.user_id = :viewer3 THEN 1 ELSE 0 END AS is_following,
                       su.id AS shared_by_id, su.username AS shared_by_username, su.full_name AS shared_by_name, ps.visibility AS share_visibility, ps.created_at AS sort_time
                FROM post_shares ps
                JOIN posts p ON p.id = ps.post_id
                JOIN users u ON u.id = p.user_id
                JOIN users su ON su.id = ps.user_id
                LEFT JOIN follows f ON f.following_id = ps.user_id AND f.follower_id = :viewer4
                WHERE p.group_id IS NULL AND p.moderation_status IN ('published', 'masked')
                  AND (ps.visibility = 'public' OR ps.user_id = :viewer5)
                ORDER BY is_following DESC, sort_time DESC
                LIMIT :lim OFFSET :off
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':viewer1', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer2', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer3', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer4', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':viewer5', $viewerId, PDO::PARAM_INT);
        } else {
            $sql = "
                SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                       0 AS is_following,
                       NULL AS shared_by_id, NULL AS shared_by_username, NULL AS shared_by_name, NULL AS share_visibility, p.created_at AS sort_time
                FROM posts p
                JOIN users u ON u.id = p.user_id
                WHERE p.group_id IS NULL AND p.moderation_status IN ('published', 'masked')
                UNION ALL
                SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                       0 AS is_following,
                       su.id AS shared_by_id, su.username AS shared_by_username, su.full_name AS shared_by_name, ps.visibility AS share_visibility, ps.created_at AS sort_time
                FROM post_shares ps
                JOIN posts p ON p.id = ps.post_id
                JOIN users u ON u.id = p.user_id
                JOIN users su ON su.id = ps.user_id
                WHERE p.group_id IS NULL AND p.moderation_status IN ('published', 'masked')
                  AND ps.visibility = 'public'
                ORDER BY sort_time DESC
                LIMIT :lim OFFSET :off
            ";
            $stmt = $this->db->prepare($sql);
        }

        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $this->hydratePosts($stmt->fetchAll(), $viewerId);
    }

    public function getGroupPosts(int $groupId, ?int $viewerId): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                    NULL AS shared_by_id, NULL AS shared_by_username, NULL AS shared_by_name, NULL AS share_visibility, p.created_at AS sort_time
             FROM posts p
             JOIN users u ON u.id = p.user_id
             WHERE p.group_id = :gid AND p.moderation_status IN ('published', 'masked')
             ORDER BY p.created_at DESC"
        );
        $stmt->execute(['gid' => $groupId]);
        return $this->hydratePosts($stmt->fetchAll(), $viewerId);
    }

    public function getUserPosts(int $profileUserId, ?int $viewerId): array
    {
        $showPrivate = $viewerId !== null && $viewerId === $profileUserId;
        $visClause = $showPrivate ? "ps.visibility IN ('public', 'private')" : "ps.visibility = 'public'";
        $sql = "
            SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                   NULL AS shared_by_id, NULL AS shared_by_username, NULL AS shared_by_name, NULL AS share_visibility, p.created_at AS sort_time
            FROM posts p
            JOIN users u ON u.id = p.user_id
            WHERE p.group_id IS NULL AND p.user_id = :uid1 AND p.moderation_status IN ('published', 'masked')
            UNION ALL
            SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location,
                   su.id AS shared_by_id, su.username AS shared_by_username, su.full_name AS shared_by_name, ps.visibility AS share_visibility, ps.created_at AS sort_time
            FROM post_shares ps
            JOIN posts p ON p.id = ps.post_id
            JOIN users u ON u.id = p.user_id
            JOIN users su ON su.id = ps.user_id
            WHERE p.group_id IS NULL AND ps.user_id = :uid2 AND p.moderation_status IN ('published', 'masked') AND {$visClause}
            ORDER BY sort_time DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid1' => $profileUserId, 'uid2' => $profileUserId]);
        return $this->hydratePosts($stmt->fetchAll(), $viewerId);
    }

    public function getPostById(int $postId, ?int $viewerId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, u.username, u.full_name, u.role, u.avatar, u.location, g.privacy AS group_privacy,
                    NULL AS shared_by_id, NULL AS shared_by_username, NULL AS shared_by_name, NULL AS share_visibility, p.created_at AS sort_time
             FROM posts p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN agri_groups g ON g.id = p.group_id
             WHERE p.id = :id AND p.moderation_status IN ('published', 'masked')
             LIMIT 1"
        );
        $stmt->execute(['id' => $postId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if (!empty($row['group_id']) && ($row['group_privacy'] ?? '') === 'private') {
            if ($viewerId === null) {
                return null;
            }
            if (!$this->auth->hasRole('admin')) {
                $gm = $this->db->prepare('SELECT 1 FROM group_members WHERE group_id = :gid AND user_id = :uid LIMIT 1');
                $gm->execute(['gid' => (int) $row['group_id'], 'uid' => $viewerId]);
                if (!$gm->fetchColumn()) {
                    return null;
                }
            }
        }
        $hydrated = $this->hydratePosts([$row], $viewerId);
        return $hydrated[0] ?? null;
    }

    private function hydratePosts(array $posts, ?int $viewerId): array
    {
        if (empty($posts)) {
            return [];
        }

        $postIds = array_values(array_unique(array_map(static fn($p) => (int) $p['id'], $posts)));
        $placeholders = implode(',', array_fill(0, count($postIds), '?'));

        $mediaStmt = $this->db->prepare("SELECT * FROM post_media WHERE post_id IN ({$placeholders}) ORDER BY id ASC");
        $mediaStmt->execute($postIds);
        $mediaByPost = [];
        foreach ($mediaStmt->fetchAll() as $m) {
            $mediaByPost[(int) $m['post_id']][] = $m;
        }

        $reactStmt = $this->db->prepare(
            "SELECT pr.post_id, pr.user_id, pr.reaction_type, u.username, u.full_name, u.avatar
             FROM post_reactions pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.post_id IN ({$placeholders})
             ORDER BY pr.updated_at DESC"
        );
        $reactStmt->execute($postIds);
        $reactionsByPost = [];
        foreach ($reactStmt->fetchAll() as $r) {
            $reactionsByPost[(int) $r['post_id']][] = $r;
        }

        $isAdmin = $viewerId !== null && $this->auth->hasRole('admin');

        $commentStmt = $this->db->prepare(
            "SELECT c.id, c.post_id, c.user_id, c.display_content, c.is_edited, c.edited_at,
                    c.moderation_status, c.is_masked, c.deleted_by, c.deleted_at, c.created_at,
                    u.username, u.full_name, u.role, u.avatar,
                    du.role AS deleted_by_role
             FROM comments c
             JOIN users u ON u.id = c.user_id
             LEFT JOIN users du ON du.id = c.deleted_by
             WHERE c.post_id IN ({$placeholders}) AND c.moderation_status IN ('published', 'masked', 'deleted')
             ORDER BY c.created_at ASC"
        );
        $commentStmt->execute($postIds);
        $commentsByPost = [];
        $maskedByPost = [];
        foreach ($commentStmt->fetchAll() as $c) {
            $pid = (int) $c['post_id'];
            $isDeleted = ($c['moderation_status'] === 'deleted');
            $isMasked = ((int) ($c['is_masked'] ?? 0) === 1 || $c['moderation_status'] === 'masked') && !$isDeleted;

            if ($isMasked) {
                if ($viewerId !== null && ($isAdmin || (int) $c['user_id'] === $viewerId)) {
                    $maskedByPost[$pid][] = $c;
                }
                continue;
            }

            if ($isDeleted) {
                $c['display_content'] = ($c['deleted_by_role'] ?? '') === 'admin' ? 'Deleted' : '(Deleted)';
            }
            $commentsByPost[$pid][] = $c;
        }

        $shareStmt = $this->db->prepare(
            "SELECT post_id, user_id, visibility FROM post_shares WHERE post_id IN ({$placeholders})"
        );
        $shareStmt->execute($postIds);
        $sharesByPost = [];
        foreach ($shareStmt->fetchAll() as $s) {
            $sharesByPost[(int) $s['post_id']][(int) $s['user_id']] = $s['visibility'];
        }

        foreach ($posts as &$post) {
            $pid = (int) $post['id'];
            $post['media'] = $mediaByPost[$pid] ?? [];
            $post['comments'] = $commentsByPost[$pid] ?? [];
            $post['masked_comments'] = $maskedByPost[$pid] ?? [];
            $post['comment_count'] = count(array_filter($post['comments'], static fn($c) => $c['moderation_status'] !== 'deleted'));

            $reactors = $reactionsByPost[$pid] ?? [];
            $counts = array_fill_keys(array_keys(self::REACTIONS), 0);
            $userReaction = null;
            foreach ($reactors as $r) {
                $rtype = (string) $r['reaction_type'];
                if (isset($counts[$rtype])) {
                    $counts[$rtype]++;
                }
                if ($viewerId !== null && (int) $r['user_id'] === $viewerId) {
                    $userReaction = $rtype;
                }
            }
            $post['reaction_counts'] = $counts;
            $post['total_reactions'] = count($reactors);
            $post['user_reaction'] = $userReaction;
            $post['reactors'] = $reactors;

            $sharerMap = $sharesByPost[$pid] ?? [];
            $publicCount = count(array_filter($sharerMap, static fn($v) => $v === 'public'));
            $post['share_count'] = $publicCount;
            $post['user_shared'] = $viewerId !== null && isset($sharerMap[$viewerId]);
            $post['user_share_visibility'] = $viewerId !== null ? ($sharerMap[$viewerId] ?? null) : null;
        }
        unset($post);

        return $posts;
    }

    public function toggleReaction(int $postId, string $reactionType, array $post): array
    {
        $this->auth->requireAuth('index.php?action=post&id=' . $postId);

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        if (!array_key_exists($reactionType, self::REACTIONS)) {
            return ['success' => false, 'errors' => ['reaction' => 'Invalid reaction type.']];
        }

        $userId = (int) $_SESSION['user_id'];

        $checkPost = $this->db->prepare("SELECT id FROM posts WHERE id = :id AND moderation_status IN ('published', 'masked') LIMIT 1");
        $checkPost->execute(['id' => $postId]);
        if (!$checkPost->fetch()) {
            return ['success' => false, 'errors' => ['post' => 'Post not found.']];
        }

        $stmt = $this->db->prepare('SELECT id, reaction_type FROM post_reactions WHERE post_id = :pid AND user_id = :uid LIMIT 1');
        $stmt->execute(['pid' => $postId, 'uid' => $userId]);
        $existing = $stmt->fetch();

        $activeReaction = null;
        if (!$existing) {
            $ins = $this->db->prepare('INSERT INTO post_reactions (post_id, user_id, reaction_type) VALUES (:pid, :uid, :rtype)');
            $ins->execute(['pid' => $postId, 'uid' => $userId, 'rtype' => $reactionType]);
            $activeReaction = $reactionType;
        } elseif ($existing['reaction_type'] === $reactionType) {
            $del = $this->db->prepare('DELETE FROM post_reactions WHERE id = :id');
            $del->execute(['id' => (int) $existing['id']]);
            $activeReaction = null;
        } else {
            $upd = $this->db->prepare('UPDATE post_reactions SET reaction_type = :rtype WHERE id = :id');
            $upd->execute(['rtype' => $reactionType, 'id' => (int) $existing['id']]);
            $activeReaction = $reactionType;
        }

        $reactorsStmt = $this->db->prepare(
            'SELECT pr.reaction_type, u.username, u.full_name FROM post_reactions pr JOIN users u ON u.id = pr.user_id WHERE pr.post_id = :pid'
        );
        $reactorsStmt->execute(['pid' => $postId]);
        $rows = $reactorsStmt->fetchAll();

        $counts = array_fill_keys(array_keys(self::REACTIONS), 0);
        foreach ($rows as $row) {
            if (isset($counts[$row['reaction_type']])) {
                $counts[$row['reaction_type']]++;
            }
        }

        return [
            'success' => true,
            'user_reaction' => $activeReaction,
            'total_reactions' => count($rows),
            'reaction_counts' => $counts,
        ];
    }

    public function addComment(int $postId, array $post): array
    {
        $this->auth->requireWriteAccess();

        if ($this->auth->hasRole('admin')) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Administrators cannot write comments.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $content = trim((string) ($post['content'] ?? ''));
        if ($content === '') {
            return ['success' => false, 'errors' => ['content' => 'Comment cannot be empty.']];
        }
        if (mb_strlen($content, 'UTF-8') > 2000) {
            return ['success' => false, 'errors' => ['content' => 'Comment cannot exceed 2000 characters.']];
        }

        $checkPost = $this->db->prepare(
            "SELECT p.id, p.group_id, g.privacy
             FROM posts p
             LEFT JOIN agri_groups g ON g.id = p.group_id
             WHERE p.id = :id AND p.moderation_status IN ('published', 'masked')
             LIMIT 1"
        );
        $checkPost->execute(['id' => $postId]);
        $postRow = $checkPost->fetch();
        if (!$postRow) {
            return ['success' => false, 'errors' => ['post' => 'Post not found.']];
        }

        $userId = (int) $_SESSION['user_id'];
        if (!empty($postRow['group_id'])) {
            $gm = $this->db->prepare('SELECT 1 FROM group_members WHERE group_id = :gid AND user_id = :uid LIMIT 1');
            $gm->execute(['gid' => (int) $postRow['group_id'], 'uid' => $userId]);
            if (!$gm->fetchColumn()) {
                http_response_code(403);
                return ['success' => false, 'errors' => ['group' => 'Only group members can comment in this group.']];
            }
        }

        $analysis = $this->moderation->analyzeText($content);
        $isMasked = !empty($analysis['has_prohibited']) ? 1 : 0;

        $stmt = $this->db->prepare(
            'INSERT INTO comments (post_id, user_id, original_content, display_content, moderation_status, is_masked)
             VALUES (:pid, :uid, :orig, :disp, :status, :masked)'
        );
        $stmt->execute([
            'pid' => $postId,
            'uid' => $userId,
            'orig' => $analysis['original'],
            'disp' => $analysis['display'],
            'status' => $analysis['status'],
            'masked' => $isMasked,
        ]);
        $commentId = (int) $this->db->lastInsertId();

        if ($analysis['has_suspicious']) {
            $this->moderation->queueSuspiciousContent('comment', $commentId, $userId, $analysis['suspicious_words']);
        }

        return [
            'success' => true,
            'errors' => [],
            'comment_id' => $commentId,
            'post_id' => $postId,
            'moderation_status' => $analysis['status'],
            'is_masked' => $isMasked === 1,
            'display_content' => $analysis['display'],
        ];
    }

    public function editComment(int $commentId, array $post): array
    {
        $this->auth->requireWriteAccess();

        if ($this->auth->hasRole('admin')) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Administrators cannot edit user comments.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT * FROM comments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $commentId]);
        $comment = $stmt->fetch();

        if (!$comment || $comment['moderation_status'] === 'deleted') {
            return ['success' => false, 'errors' => ['comment' => 'Comment not found.']];
        }

        if ((int) $comment['user_id'] !== $userId) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'You can only edit your own comments.']];
        }

        $newContent = trim((string) ($post['content'] ?? ''));
        if ($newContent === '') {
            return ['success' => false, 'errors' => ['content' => 'Comment cannot be empty.']];
        }
        if (mb_strlen($newContent, 'UTF-8') > 2000) {
            return ['success' => false, 'errors' => ['content' => 'Comment cannot exceed 2000 characters.']];
        }

        $this->db->prepare(
            'INSERT INTO comment_edit_history (comment_id, previous_content, edited_by) VALUES (:cid, :prev, :uid)'
        )->execute([
            'cid' => $commentId,
            'prev' => (string) $comment['original_content'],
            'uid' => $userId,
        ]);

        $analysis = $this->moderation->analyzeText($newContent);
        $isMasked = !empty($analysis['has_prohibited']) ? 1 : 0;

        $this->db->prepare(
            'UPDATE comments
             SET original_content = :orig, display_content = :disp, moderation_status = :status,
                 is_masked = :masked, is_edited = 1, edited_at = NOW()
             WHERE id = :id'
        )->execute([
            'orig' => $analysis['original'],
            'disp' => $analysis['display'],
            'status' => $analysis['status'],
            'masked' => $isMasked,
            'id' => $commentId,
        ]);

        if ($analysis['has_suspicious']) {
            $this->moderation->queueSuspiciousContent('comment', $commentId, $userId, $analysis['suspicious_words']);
        }

        return [
            'success' => true,
            'errors' => [],
            'post_id' => (int) $comment['post_id'],
            'moderation_status' => $analysis['status'],
            'is_masked' => $isMasked === 1,
            'display_content' => $analysis['display'],
        ];
    }

    public function deleteComment(int $commentId, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $isAdmin = $this->auth->hasRole('admin');

        $stmt = $this->db->prepare('SELECT * FROM comments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $commentId]);
        $comment = $stmt->fetch();

        if (!$comment || $comment['moderation_status'] === 'deleted') {
            return ['success' => false, 'errors' => ['comment' => 'Comment not found.']];
        }

        if ((int) $comment['user_id'] !== $userId && !$isAdmin) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'You do not have permission to delete this comment.']];
        }

        $this->db->prepare(
            "UPDATE comments SET moderation_status = 'deleted', deleted_by = :uid, deleted_at = NOW() WHERE id = :id"
        )->execute(['uid' => $userId, 'id' => $commentId]);

        $this->db->prepare(
            "UPDATE pending_moderation SET status = 'rejected', reviewed_by = :uid, reviewed_at = NOW()
             WHERE content_type = 'comment' AND content_id = :cid AND status = 'pending'"
        )->execute(['uid' => $userId, 'cid' => $commentId]);

        if ($isAdmin) {
            $this->moderation->logHistory($userId, 'delete_content', 'comment', $commentId, null, 'Admin soft-deleted comment #' . $commentId);
        }

        return ['success' => true, 'errors' => [], 'post_id' => (int) $comment['post_id']];
    }

    public function sharePost(int $postId, array $post): array
    {
        $this->auth->requireAuth('index.php?action=post&id=' . $postId);

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $visibility = trim((string) ($post['visibility'] ?? 'public'));
        if (!in_array($visibility, ['public', 'private'], true)) {
            $visibility = 'public';
        }

        if ($this->auth->hasRole('admin') && $visibility === 'private') {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Administrators cannot create private shares.']];
        }

        $checkPost = $this->db->prepare("SELECT id FROM posts WHERE id = :id AND group_id IS NULL AND moderation_status IN ('published', 'masked') LIMIT 1");
        $checkPost->execute(['id' => $postId]);
        if (!$checkPost->fetch()) {
            return ['success' => false, 'errors' => ['post' => 'Post not found or cannot be shared.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $this->db->prepare(
            'INSERT INTO post_shares (post_id, user_id, visibility) VALUES (:pid, :uid, :vis)
             ON DUPLICATE KEY UPDATE visibility = VALUES(visibility)'
        )->execute(['pid' => $postId, 'uid' => $userId, 'vis' => $visibility]);

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM post_shares WHERE post_id = :pid AND visibility = 'public'");
        $countStmt->execute(['pid' => $postId]);

        return [
            'success' => true,
            'visibility' => $visibility,
            'share_count' => (int) $countStmt->fetchColumn(),
            'share_url' => (defined('BASE_URL') ? BASE_URL : '') . '/index.php?action=post&id=' . $postId,
        ];
    }

    public function removeShare(int $postId, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $this->db->prepare('DELETE FROM post_shares WHERE post_id = :pid AND user_id = :uid')
            ->execute(['pid' => $postId, 'uid' => $userId]);

        return ['success' => true, 'errors' => []];
    }

    public function deleteOwnPost(int $postId, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT user_id FROM posts WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $postId]);
        $ownerId = $stmt->fetchColumn();

        if ($ownerId === false) {
            return ['success' => false, 'errors' => ['post' => 'Post not found.']];
        }

        if ((int) $ownerId !== $userId) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'You cannot delete another user\'s post.']];
        }

        $this->db->prepare("UPDATE posts SET moderation_status = 'deleted' WHERE id = :id")->execute(['id' => $postId]);
        return ['success' => true, 'errors' => []];
    }
}
