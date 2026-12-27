<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuthController.php';

class ReportController
{
    public const CATEGORIES = [
        'technical' => 'Technical Problem',
        'bug' => 'Bug Report',
        'inappropriate_content' => 'Inappropriate Content',
        'abusive_user' => 'Abusive User',
        'other' => 'Other',
    ];

    public const STATUSES = ['pending', 'under_review', 'resolved', 'rejected'];
    private const MAX_ATTACHMENT_BYTES = 5 * 1024 * 1024;

    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    public function submitReport(array $post, array $files = []): array
    {
        $this->auth->requireAuth();

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $category = trim((string) ($post['category'] ?? 'technical'));
        if (!array_key_exists($category, self::CATEGORIES)) {
            $category = 'other';
        }

        $subject = trim((string) ($post['subject'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if ($subject === '' || mb_strlen($subject, 'UTF-8') > 150) {
            $errors['subject'] = 'Subject is required (max 150 characters).';
        }
        if ($description === '' || mb_strlen($description, 'UTF-8') > 3000) {
            $errors['description'] = 'Description is required (max 3000 characters).';
        }

        $attachmentPath = null;
        $hasFile = isset($files['attachment']) && ($files['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) {
            $up = $this->handleAttachment($files['attachment']);
            if (!$up['success']) {
                $errors['attachment'] = $up['error'];
            } else {
                $attachmentPath = $up['path'];
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $userId = (int) $_SESSION['user_id'];
        $contentHash = hash('sha256', strtolower($subject . '|' . $description));
        $spamCheck = $this->detectSpam($userId, $subject, $description, $contentHash);

        $stmt = $this->db->prepare(
            'INSERT INTO reports (user_id, category, subject, description, attachment_path, is_spam, spam_reason, content_hash)
             VALUES (:uid, :cat, :subj, :descr, :att, :spam, :reason, :hash)'
        );
        $stmt->execute([
            'uid' => $userId,
            'cat' => $category,
            'subj' => $subject,
            'descr' => $description,
            'att' => $attachmentPath,
            'spam' => $spamCheck['is_spam'] ? 1 : 0,
            'reason' => $spamCheck['reason'],
            'hash' => $contentHash,
        ]);

        return [
            'success' => true,
            'report_id' => (int) $this->db->lastInsertId(),
            'is_spam' => $spamCheck['is_spam'],
        ];
    }

    private function detectSpam(int $userId, string $subject, string $description, string $contentHash): array
    {
        $dupStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM reports WHERE user_id = :uid AND content_hash = :hash AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)'
        );
        $dupStmt->execute(['uid' => $userId, 'hash' => $contentHash]);
        if ((int) $dupStmt->fetchColumn() > 0) {
            return ['is_spam' => true, 'reason' => 'Repeated identical report within 24 hours'];
        }

        $rateStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM reports WHERE user_id = :uid AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)'
        );
        $rateStmt->execute(['uid' => $userId]);
        if ((int) $rateStmt->fetchColumn() >= 3) {
            return ['is_spam' => true, 'reason' => 'Excessive submissions within 5 minutes'];
        }

        $combined = $subject . ' ' . $description;
        if (preg_match_all('#https?://#i', $combined) > 3) {
            return ['is_spam' => true, 'reason' => 'Excessive links detected'];
        }
        if (preg_match('/(.)\1{9,}/u', $combined)) {
            return ['is_spam' => true, 'reason' => 'Automated repeated-character pattern'];
        }
        $alnum = preg_replace('/[^a-zA-Z0-9\p{L}]/u', '', $description);
        if (mb_strlen((string) $alnum, 'UTF-8') < 5) {
            return ['is_spam' => true, 'reason' => 'Insufficient meaningful content'];
        }

        return ['is_spam' => false, 'reason' => null];
    }

    private function handleAttachment(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Attachment upload failed.'];
        }
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['success' => false, 'error' => 'Invalid attachment source.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        if (!isset($allowed[$mime])) {
            return ['success' => false, 'error' => 'Attachment must be JPG, PNG, WEBP, or PDF.'];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_ATTACHMENT_BYTES) {
            return ['success' => false, 'error' => 'Attachment must be under 5 MB.'];
        }
        $dir = dirname(__DIR__) . '/uploads/reports';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['success' => false, 'error' => 'Could not create reports upload directory.'];
        }
        $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($tmpPath, $dir . '/' . $filename)) {
            return ['success' => false, 'error' => 'Could not save attachment.'];
        }
        return ['success' => true, 'path' => 'uploads/reports/' . $filename];
    }

    public function getAdminReports(): array
    {
        $this->auth->requireRole('admin');

        $regular = $this->db->query(
            'SELECT r.*, u.username, u.email, u.role, ru.username AS reviewer_username
             FROM reports r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN users ru ON ru.id = r.reviewed_by
             WHERE r.is_spam = 0
             ORDER BY r.created_at DESC'
        )->fetchAll();

        $spam = $this->db->query(
            'SELECT r.*, u.username, u.email, u.role, ru.username AS reviewer_username
             FROM reports r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN users ru ON ru.id = r.reviewed_by
             WHERE r.is_spam = 1
             ORDER BY r.created_at DESC'
        )->fetchAll();

        return ['regularReports' => $regular, 'spamReports' => $spam];
    }

    public function updateStatus(int $reportId, string $status, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }
        if (!in_array($status, self::STATUSES, true)) {
            return ['success' => false, 'errors' => ['status' => 'Invalid status.']];
        }
        $this->db->prepare('UPDATE reports SET status = :st, reviewed_by = :rid, reviewed_at = NOW() WHERE id = :id')
            ->execute(['st' => $status, 'rid' => (int) $_SESSION['user_id'], 'id' => $reportId]);
        return ['success' => true, 'errors' => []];
    }

    public function markNotSpam(int $reportId, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }
        $this->db->prepare('UPDATE reports SET is_spam = 0, spam_reason = NULL, reviewed_by = :rid, reviewed_at = NOW() WHERE id = :id')
            ->execute(['rid' => (int) $_SESSION['user_id'], 'id' => $reportId]);
        return ['success' => true, 'errors' => []];
    }

    public function deleteReport(int $reportId, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }
        $this->db->prepare('DELETE FROM reports WHERE id = :id')->execute(['id' => $reportId]);
        return ['success' => true, 'errors' => []];
    }
}
