<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuthController.php';

class GroupController
{
    public const CATEGORIES = [
        'Olive Farming',
        'Organic Agriculture',
        'Greenhouse Farming',
        'Irrigation Techniques',
        'Fruit Production',
        'Animal Farming',
        'Sustainable Agriculture',
        'General Agriculture',
    ];

    private const MAX_COVER_BYTES = 4 * 1024 * 1024;

    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    public function getRecommendedGroups(?int $viewerId, int $limit = 5): array
    {
        $limit = max(1, min(15, $limit));
        if ($viewerId !== null) {
            $stmt = $this->db->prepare(
                "SELECT g.*, u.username AS creator_username, u.full_name AS creator_name,
                        (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id) AS member_count,
                        EXISTS(SELECT 1 FROM group_members gm WHERE gm.group_id = g.id AND gm.user_id = :v1) AS is_member,
                        EXISTS(SELECT 1 FROM group_invitations gi WHERE gi.group_id = g.id AND gi.invited_user_id = :v2 AND gi.status = 'pending') AS has_pending_invite
                 FROM agri_groups g
                 JOIN users u ON u.id = g.creator_id
                 WHERE g.privacy = 'public'
                    OR EXISTS(SELECT 1 FROM group_invitations gi2 WHERE gi2.group_id = g.id AND gi2.invited_user_id = :v3 AND gi2.status = 'pending')
                 ORDER BY has_pending_invite DESC, is_member ASC, member_count DESC, g.created_at DESC
                 LIMIT :lim"
            );
            $stmt->bindValue(':v1', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':v2', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':v3', $viewerId, PDO::PARAM_INT);
        } else {
            $stmt = $this->db->prepare(
                "SELECT g.*, u.username AS creator_username, u.full_name AS creator_name,
                        (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id) AS member_count,
                        0 AS is_member,
                        0 AS has_pending_invite
                 FROM agri_groups g
                 JOIN users u ON u.id = g.creator_id
                 WHERE g.privacy = 'public'
                 ORDER BY member_count DESC, g.created_at DESC
                 LIMIT :lim"
            );
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listGroups(?int $viewerId, string $search = '', string $category = ''): array
    {
        $search = trim($search);
        $category = trim($category);
        $conditions = [];
        $params = [];

        if ($viewerId !== null) {
            $conditions[] = "(g.privacy = 'public'
                OR EXISTS(SELECT 1 FROM group_members gm0 WHERE gm0.group_id = g.id AND gm0.user_id = :v_mem)
                OR EXISTS(SELECT 1 FROM group_invitations gi0 WHERE gi0.group_id = g.id AND gi0.invited_user_id = :v_inv AND gi0.status = 'pending'))";
            $params[':v_mem'] = $viewerId;
            $params[':v_inv'] = $viewerId;
        } else {
            $conditions[] = "g.privacy = 'public'";
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $conditions[] = '(g.name LIKE :q1 OR g.description LIKE :q2)';
            $params[':q1'] = '%' . $escaped . '%';
            $params[':q2'] = '%' . $escaped . '%';
        }

        if ($category !== '' && in_array($category, self::CATEGORIES, true)) {
            $conditions[] = 'g.category = :cat';
            $params[':cat'] = $category;
        }

        $where = 'WHERE ' . implode(' AND ', $conditions);
        $selectViewer = $viewerId !== null
            ? "EXISTS(SELECT 1 FROM group_members gm WHERE gm.group_id = g.id AND gm.user_id = :v1) AS is_member,
               EXISTS(SELECT 1 FROM group_invitations gi WHERE gi.group_id = g.id AND gi.invited_user_id = :v2 AND gi.status = 'pending') AS has_pending_invite"
            : "0 AS is_member, 0 AS has_pending_invite";

        $sql = "SELECT g.*, u.username AS creator_username, u.full_name AS creator_name,
                       (SELECT COUNT(*) FROM group_members gm2 WHERE gm2.group_id = g.id) AS member_count,
                       {$selectViewer}
                FROM agri_groups g
                JOIN users u ON u.id = g.creator_id
                {$where}
                ORDER BY g.created_at DESC";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        if ($viewerId !== null) {
            $stmt->bindValue(':v1', $viewerId, PDO::PARAM_INT);
            $stmt->bindValue(':v2', $viewerId, PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getPendingInvitations(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT gi.*, g.name AS group_name, g.category, g.privacy, u.username AS inviter_username
             FROM group_invitations gi
             JOIN agri_groups g ON g.id = gi.group_id
             JOIN users u ON u.id = gi.invited_by
             WHERE gi.invited_user_id = :uid AND gi.status = 'pending'
             ORDER BY gi.created_at DESC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function getGroupDetails(int $groupId, ?int $viewerId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT g.*, u.username AS creator_username, u.full_name AS creator_name,
                    (SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = g.id) AS member_count
             FROM agri_groups g
             JOIN users u ON u.id = g.creator_id
             WHERE g.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $groupId]);
        $group = $stmt->fetch();
        if (!$group) {
            return null;
        }

        $isMember = false;
        $isCreator = false;
        $pendingInvitationId = null;

        if ($viewerId !== null) {
            $mStmt = $this->db->prepare('SELECT role FROM group_members WHERE group_id = :gid AND user_id = :uid LIMIT 1');
            $mStmt->execute(['gid' => $groupId, 'uid' => $viewerId]);
            $mRole = $mStmt->fetchColumn();
            if ($mRole !== false) {
                $isMember = true;
                $isCreator = ($mRole === 'creator' || (int) $group['creator_id'] === $viewerId);
            }

            $iStmt = $this->db->prepare("SELECT id FROM group_invitations WHERE group_id = :gid AND invited_user_id = :uid AND status = 'pending' LIMIT 1");
            $iStmt->execute(['gid' => $groupId, 'uid' => $viewerId]);
            $inv = $iStmt->fetchColumn();
            if ($inv !== false) {
                $pendingInvitationId = (int) $inv;
            }
        }

        if ($group['privacy'] === 'private' && !$isMember) {
            return [
                'forbidden' => true,
                'group' => [
                    'id' => (int) $group['id'],
                    'name' => $group['name'],
                    'privacy' => $group['privacy'],
                    'category' => $group['category'],
                ],
                'is_member' => false,
                'is_creator' => false,
                'pending_invitation_id' => $pendingInvitationId,
            ];
        }

        $invitableUsers = [];
        if ($isCreator) {
            $uStmt = $this->db->prepare(
                "SELECT id, username, full_name, role
                 FROM users
                 WHERE role != 'admin'
                   AND id NOT IN (SELECT user_id FROM group_members WHERE group_id = :gid1)
                   AND id NOT IN (SELECT invited_user_id FROM group_invitations WHERE group_id = :gid2 AND status = 'pending')
                 ORDER BY username ASC"
            );
            $uStmt->execute(['gid1' => $groupId, 'gid2' => $groupId]);
            $invitableUsers = $uStmt->fetchAll();
        }

        return [
            'forbidden' => false,
            'group' => $group,
            'is_member' => $isMember,
            'is_creator' => $isCreator,
            'pending_invitation_id' => $pendingInvitationId,
            'invitable_users' => $invitableUsers,
        ];
    }

    public function createGroup(array $post, array $files = []): array
    {
        $this->auth->requireWriteAccess();

        if ($this->auth->hasRole('admin')) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Administrators cannot create community groups.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $name = trim((string) ($post['name'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $category = trim((string) ($post['category'] ?? 'General Agriculture'));
        $privacy = trim((string) ($post['privacy'] ?? 'public'));

        $errors = [];
        if ($name === '' || mb_strlen($name, 'UTF-8') < 3 || mb_strlen($name, 'UTF-8') > 120) {
            $errors['name'] = 'Group name must be between 3 and 120 characters.';
        }
        if ($description === '' || mb_strlen($description, 'UTF-8') > 2000) {
            $errors['description'] = 'Description is required (max 2000 characters).';
        }
        if (!in_array($category, self::CATEGORIES, true)) {
            $category = 'General Agriculture';
        }
        if (!in_array($privacy, ['public', 'private'], true)) {
            $privacy = 'public';
        }

        $coverPath = '';
        $hasCover = isset($files['cover_image']) && ($files['cover_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasCover) {
            $up = $this->handleCoverUpload($files['cover_image']);
            if (!$up['success']) {
                $errors['cover_image'] = $up['error'];
            } else {
                $coverPath = $up['path'];
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $userId = (int) $_SESSION['user_id'];
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO agri_groups (name, description, category, cover_image, creator_id, privacy)
                 VALUES (:name, :descr, :cat, :cover, :cid, :priv)'
            );
            $stmt->execute([
                'name' => $name,
                'descr' => $description,
                'cat' => $category,
                'cover' => $coverPath,
                'cid' => $userId,
                'priv' => $privacy,
            ]);
            $groupId = (int) $this->db->lastInsertId();

            $this->db->prepare("INSERT INTO group_members (group_id, user_id, role) VALUES (:gid, :uid, 'creator')")
                ->execute(['gid' => $groupId, 'uid' => $userId]);

            $this->db->commit();
            return ['success' => true, 'group_id' => $groupId];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => ['general' => 'Could not create group.']];
        }
    }

    private function handleCoverUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Cover image upload failed.'];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['success' => false, 'error' => 'Invalid cover image.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            return ['success' => false, 'error' => 'Cover image must be JPG, PNG, or WEBP.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_COVER_BYTES) {
            return ['success' => false, 'error' => 'Cover image must be under 4 MB.'];
        }
        $dir = dirname(__DIR__) . '/uploads/groups';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['success' => false, 'error' => 'Could not create group upload directory.'];
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmp, $dir . '/' . $filename)) {
            return ['success' => false, 'error' => 'Could not save cover image.'];
        }
        return ['success' => true, 'path' => 'uploads/groups/' . $filename];
    }

    public function joinPublicGroup(int $groupId, array $post): array
    {
        $this->auth->requireAuth('index.php?action=group&id=' . $groupId);

        if ($this->auth->hasRole('admin')) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Administrators cannot join community groups.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $stmt = $this->db->prepare('SELECT id, privacy FROM agri_groups WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $groupId]);
        $group = $stmt->fetch();
        if (!$group) {
            return ['success' => false, 'errors' => ['group' => 'Group not found.']];
        }

        if ($group['privacy'] !== 'public') {
            http_response_code(403);
            return ['success' => false, 'errors' => ['group' => 'Private groups require an invitation from the creator.']];
        }

        $this->db->prepare("INSERT IGNORE INTO group_members (group_id, user_id, role) VALUES (:gid, :uid, 'member')")
            ->execute(['gid' => $groupId, 'uid' => (int) $_SESSION['user_id']]);

        return ['success' => true];
    }

    public function leaveGroup(int $groupId, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $this->db->prepare("DELETE FROM group_members WHERE group_id = :gid AND user_id = :uid AND role != 'creator'")
            ->execute(['gid' => $groupId, 'uid' => $userId]);

        return ['success' => true];
    }

    public function inviteUser(int $groupId, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $gStmt = $this->db->prepare('SELECT creator_id FROM agri_groups WHERE id = :id LIMIT 1');
        $gStmt->execute(['id' => $groupId]);
        $creatorId = $gStmt->fetchColumn();

        if ($creatorId === false || (int) $creatorId !== $userId) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Only the group creator can send invitations.']];
        }

        $targetId = (int) (filter_var($post['invited_user_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $uStmt = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role != 'admin' LIMIT 1");
        $uStmt->execute(['id' => $targetId]);
        if (!$uStmt->fetch()) {
            return ['success' => false, 'errors' => ['user' => 'User cannot be invited.']];
        }

        $this->db->prepare(
            "INSERT INTO group_invitations (group_id, invited_user_id, invited_by, status)
             VALUES (:gid, :tuid, :by, 'pending')
             ON DUPLICATE KEY UPDATE status = IF(status = 'declined', 'pending', status), invited_by = VALUES(invited_by)"
        )->execute(['gid' => $groupId, 'tuid' => $targetId, 'by' => $userId]);

        return ['success' => true];
    }

    public function respondInvitation(int $invitationId, string $decision, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare("SELECT * FROM group_invitations WHERE id = :id AND invited_user_id = :uid AND status = 'pending' LIMIT 1");
        $stmt->execute(['id' => $invitationId, 'uid' => $userId]);
        $inv = $stmt->fetch();

        if (!$inv) {
            return ['success' => false, 'errors' => ['invitation' => 'Invitation not found.']];
        }

        $newStatus = $decision === 'accept' ? 'accepted' : 'declined';
        $this->db->prepare('UPDATE group_invitations SET status = :st, responded_at = NOW() WHERE id = :id')
            ->execute(['st' => $newStatus, 'id' => $invitationId]);

        if ($newStatus === 'accepted') {
            $this->db->prepare("INSERT IGNORE INTO group_members (group_id, user_id, role) VALUES (:gid, :uid, 'member')")
                ->execute(['gid' => (int) $inv['group_id'], 'uid' => $userId]);
        }

        return ['success' => true, 'group_id' => (int) $inv['group_id'], 'accepted' => $newStatus === 'accepted'];
    }
}
