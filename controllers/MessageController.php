<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuthController.php';

class MessageController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    public function getOrCreateConversation(int $targetUserId): array
    {
        $this->auth->requireAuth('index.php?action=chat&user_id=' . $targetUserId);

        $me = (int) $_SESSION['user_id'];
        if ($targetUserId <= 0 || $targetUserId === $me) {
            return ['success' => false, 'errors' => ['user' => 'Invalid recipient.']];
        }

        $existsStmt = $this->db->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $existsStmt->execute(['id' => $targetUserId]);
        if (!$existsStmt->fetch()) {
            return ['success' => false, 'errors' => ['user' => 'Recipient not found.']];
        }

        $u1 = min($me, $targetUserId);
        $u2 = max($me, $targetUserId);

        $stmt = $this->db->prepare('SELECT id FROM conversations WHERE user1_id = :u1 AND user2_id = :u2 LIMIT 1');
        $stmt->execute(['u1' => $u1, 'u2' => $u2]);
        $convId = $stmt->fetchColumn();

        if ($convId === false) {
            $ins = $this->db->prepare('INSERT INTO conversations (user1_id, user2_id) VALUES (:u1, :u2)');
            $ins->execute(['u1' => $u1, 'u2' => $u2]);
            $convId = (int) $this->db->lastInsertId();
        }

        return ['success' => true, 'conversation_id' => (int) $convId];
    }

    public function getUserConversations(int $userId): array
    {
        $sql = "
            SELECT c.id, c.updated_at,
                   CASE WHEN c.user1_id = :u1 THEN u2.id ELSE u1.id END AS other_id,
                   CASE WHEN c.user1_id = :u2 THEN u2.username ELSE u1.username END AS other_username,
                   CASE WHEN c.user1_id = :u3 THEN u2.full_name ELSE u1.full_name END AS other_full_name,
                   CASE WHEN c.user1_id = :u4 THEN u2.role ELSE u1.role END AS other_role,
                   CASE WHEN c.user1_id = :u5 THEN u2.avatar ELSE u1.avatar END AS other_avatar,
                   (SELECT CASE WHEN m.is_deleted = 1 THEN 'This message has been deleted.' ELSE m.content END FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message,
                   (SELECT m.created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message_at,
                   (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id != :u6 AND m.is_read = 0 AND m.is_deleted = 0) AS unread_count
            FROM conversations c
            JOIN users u1 ON u1.id = c.user1_id
            JOIN users u2 ON u2.id = c.user2_id
            WHERE c.user1_id = :u7 OR c.user2_id = :u8
            ORDER BY COALESCE(last_message_at, c.updated_at) DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId,
            'u5' => $userId, 'u6' => $userId, 'u7' => $userId, 'u8' => $userId,
        ]);
        return $stmt->fetchAll();
    }

    public function getConversationDetails(int $conversationId, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM conversations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $conversationId]);
        $conv = $stmt->fetch();

        if (!$conv) {
            return null;
        }

        if ((int) $conv['user1_id'] !== $userId && (int) $conv['user2_id'] !== $userId) {
            return ['forbidden' => true];
        }

        $otherId = (int) $conv['user1_id'] === $userId ? (int) $conv['user2_id'] : (int) $conv['user1_id'];
        $uStmt = $this->db->prepare('SELECT id, username, full_name, role, avatar, location FROM users WHERE id = :id LIMIT 1');
        $uStmt->execute(['id' => $otherId]);
        $otherUser = $uStmt->fetch();

        $this->db->prepare('UPDATE messages SET is_read = 1 WHERE conversation_id = :cid AND sender_id != :uid AND is_read = 0')
            ->execute(['cid' => $conversationId, 'uid' => $userId]);

        $mStmt = $this->db->prepare(
            "SELECT m.id, m.conversation_id, m.sender_id, m.is_read, m.is_deleted, m.deleted_at, m.created_at,
                    CASE WHEN m.is_deleted = 1 THEN 'This message has been deleted.' ELSE m.content END AS content,
                    u.username, u.full_name, u.avatar
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = :cid
             ORDER BY m.created_at ASC, m.id ASC"
        );
        $mStmt->execute(['cid' => $conversationId]);

        return [
            'forbidden' => false,
            'conversation' => $conv,
            'other_user' => $otherUser,
            'messages' => $mStmt->fetchAll(),
        ];
    }

    public function sendMessage(int $conversationId, array $post): array
    {
        $this->auth->requireWriteAccess();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT user1_id, user2_id FROM conversations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $conversationId]);
        $conv = $stmt->fetch();

        if (!$conv) {
            return ['success' => false, 'errors' => ['conversation' => 'Conversation not found.']];
        }

        if ((int) $conv['user1_id'] !== $userId && (int) $conv['user2_id'] !== $userId) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'Access denied to this conversation.']];
        }

        $content = trim((string) ($post['content'] ?? ''));
        if ($content === '') {
            return ['success' => false, 'errors' => ['content' => 'Message cannot be empty.']];
        }
        if (mb_strlen($content, 'UTF-8') > 2000) {
            return ['success' => false, 'errors' => ['content' => 'Message cannot exceed 2000 characters.']];
        }

        $ins = $this->db->prepare(
            'INSERT INTO messages (conversation_id, sender_id, content) VALUES (:cid, :sid, :content)'
        );
        $ins->execute(['cid' => $conversationId, 'sid' => $userId, 'content' => $content]);
        $msgId = (int) $this->db->lastInsertId();

        $this->db->prepare('UPDATE conversations SET updated_at = NOW() WHERE id = :cid')->execute(['cid' => $conversationId]);

        $msgStmt = $this->db->prepare(
            'SELECT m.*, u.username, u.full_name, u.avatar FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.id = :id LIMIT 1'
        );
        $msgStmt->execute(['id' => $msgId]);

        return ['success' => true, 'message' => $msgStmt->fetch()];
    }

    public function deleteMessage(int $messageId, array $post): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT id, conversation_id, sender_id, is_deleted FROM messages WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $messageId]);
        $msg = $stmt->fetch();

        if (!$msg) {
            return ['success' => false, 'errors' => ['message' => 'Message not found.']];
        }

        if ((int) $msg['sender_id'] !== $userId) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'You can only delete your own messages.']];
        }

        if ((int) $msg['is_deleted'] === 0) {
            $this->db->prepare(
                'UPDATE messages SET is_deleted = 1, deleted_at = NOW(), deleted_by = :uid WHERE id = :id'
            )->execute(['uid' => $userId, 'id' => $messageId]);
        }

        return ['success' => true, 'conversation_id' => (int) $msg['conversation_id']];
    }

    public function editMessage(int $messageId, array $post): array
    {
        $this->auth->requireWriteAccess();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $userId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT id, conversation_id, sender_id, is_deleted FROM messages WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $messageId]);
        $msg = $stmt->fetch();

        if (!$msg) {
            return ['success' => false, 'errors' => ['message' => 'Message not found.']];
        }

        if ((int) $msg['sender_id'] !== $userId) {
            http_response_code(403);
            return ['success' => false, 'errors' => ['auth' => 'You can only edit your own messages.']];
        }

        if ((int) $msg['is_deleted'] === 1) {
            return ['success' => false, 'errors' => ['message' => 'Deleted messages cannot be edited.']];
        }

        $content = trim((string) ($post['content'] ?? ''));
        if ($content === '') {
            return ['success' => false, 'errors' => ['content' => 'Message cannot be empty.']];
        }
        if (mb_strlen($content, 'UTF-8') > 2000) {
            return ['success' => false, 'errors' => ['content' => 'Message cannot exceed 2000 characters.']];
        }

        $this->db->prepare('UPDATE messages SET content = :content WHERE id = :id')
            ->execute(['content' => $content, 'id' => $messageId]);

        return [
            'success' => true,
            'conversation_id' => (int) $msg['conversation_id'],
            'content' => $content,
        ];
    }

    public function getTotalUnreadCount(int $userId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM messages m
             JOIN conversations c ON c.id = m.conversation_id
             WHERE (c.user1_id = :u1 OR c.user2_id = :u2)
               AND m.sender_id != :u3 AND m.is_read = 0 AND m.is_deleted = 0'
        );
        $stmt->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function getAvailableRecipients(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT id, username, full_name, role, avatar
             FROM users
             WHERE id != :uid
             ORDER BY (role = 'agriculteur') DESC, username ASC"
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }
}
