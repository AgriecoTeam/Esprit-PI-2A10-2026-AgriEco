<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuthController.php';

class ModerationController
{
    private const SUSPICIOUS_SEED_WORDS = [
        'damn', 'hell', 'crap', 'stupid', 'idiot', 'moron', 'jerk', 'suck', 'sucks',
        'trash', 'garbage', 'scam', 'fraud', 'fake', 'cheat', 'liar', 'kill', 'hate',
        'poison', 'toxic', 'weed', 'cock', 'ass', 'hoe', 'prick', 'screw',
        'con', 'conne', 'gueule', 'debile', 'abruti', 'arnaque', 'voleur', 'menteur', 'pourri',
    ];

    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    public function normalizeWord(string $word): string
    {
        $trans = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
            'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y',
            'À' => 'a', 'Á' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a', 'Å' => 'a',
            'Ç' => 'c', 'È' => 'e', 'É' => 'e', 'Ê' => 'e', 'Ë' => 'e',
            'Ì' => 'i', 'Í' => 'i', 'Î' => 'i', 'Ï' => 'i', 'Ñ' => 'n',
            'Ò' => 'o', 'Ó' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o',
            'Ù' => 'u', 'Ú' => 'u', 'Û' => 'u', 'Ü' => 'u', 'Ý' => 'y',
        ];
        $word = strtr($word, $trans);
        $word = strtolower($word);

        $leet = [
            '@' => 'a', '4' => 'a', '3' => 'e', '1' => 'i', '!' => 'i', '|' => 'i',
            '0' => 'o', '$' => 's', '5' => 's', '7' => 't', '+' => 't', '8' => 'b',
        ];
        $word = strtr($word, $leet);

        return (string) preg_replace('/[^a-z0-9]/', '', $word);
    }

    public function canonicalCollapse(string $normalized): string
    {
        return (string) preg_replace('/([a-z0-9])\1+/', '$1', $normalized);
    }

    private function maskSpan(string $original): string
    {
        $trimmed = trim($original);
        if ($trimmed === '') {
            return $original;
        }
        $first = mb_substr($trimmed, 0, 1, 'UTF-8');
        $len = max(4, mb_strlen($trimmed, 'UTF-8'));
        return $first . str_repeat('*', $len - 1);
    }

    private function loadWordLists(): array
    {
        $prohibited = $this->db->query('SELECT normalized_word FROM prohibited_words')->fetchAll(PDO::FETCH_COLUMN);
        $approved = $this->db->query('SELECT normalized_word FROM approved_words')->fetchAll(PDO::FETCH_COLUMN);
        $suspiciousPending = $this->db->query("SELECT id, normalized_word FROM suspicious_words WHERE status = 'pending'")->fetchAll();

        $prohibitedSet = [];
        $prohibitedCollapsed = [];
        foreach ($prohibited as $w) {
            $norm = (string) $w;
            if ($norm !== '') {
                $prohibitedSet[$norm] = true;
                if (strlen($norm) >= 4) {
                    $prohibitedCollapsed[$this->canonicalCollapse($norm)] = $norm;
                }
            }
        }

        $approvedSet = [];
        foreach ($approved as $w) {
            $norm = (string) $w;
            if ($norm !== '') {
                $approvedSet[$norm] = true;
            }
        }

        $suspiciousSet = [];
        foreach ($suspiciousPending as $row) {
            $suspiciousSet[(string) $row['normalized_word']] = (int) $row['id'];
        }

        return [
            'prohibited' => $prohibitedSet,
            'prohibited_collapsed' => $prohibitedCollapsed,
            'approved' => $approvedSet,
            'suspicious' => $suspiciousSet,
        ];
    }

    private function matchesProhibited(string $rawToken, string $norm, array $lists): bool
    {
        if ($norm === '' || isset($lists['approved'][$norm])) {
            return false;
        }
        if (isset($lists['prohibited'][$norm])) {
            return true;
        }
        $collapsed = $this->canonicalCollapse($norm);
        if (strlen($norm) >= 4 && isset($lists['prohibited_collapsed'][$collapsed])) {
            return true;
        }
        foreach ($lists['prohibited'] as $bad => $_) {
            if (strlen($bad) >= 4 && (str_starts_with($norm, $bad) || str_starts_with($collapsed, $this->canonicalCollapse($bad)))) {
                return true;
            }
        }
        if (preg_match('/[@*!#]/', $rawToken)) {
            $cleanWildcard = strtolower((string) preg_replace('/[^a-z0-9@*!#]/i', '', $rawToken));
            $regex = '^' . str_replace(['@', '*', '!', '#'], '.', $cleanWildcard) . '$';
            foreach ($lists['prohibited'] as $bad => $_) {
                if (strlen($bad) >= 4 && preg_match('/' . $regex . '/', $bad)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function isSuspiciousToken(string $rawToken, string $norm, array $lists): bool
    {
        if ($norm === '' || isset($lists['approved'][$norm])) {
            return false;
        }
        if (isset($lists['suspicious'][$norm])) {
            return true;
        }
        if (in_array($norm, self::SUSPICIOUS_SEED_WORDS, true)) {
            return true;
        }
        $collapsed = $this->canonicalCollapse($norm);
        foreach (self::SUSPICIOUS_SEED_WORDS as $seed) {
            if (strlen($seed) >= 4 && $collapsed === $this->canonicalCollapse($seed)) {
                return true;
            }
        }
        if (preg_match('/[a-zA-Z][@$!*+#][a-zA-Z]/', $rawToken)) {
            return true;
        }
        return false;
    }

    public function analyzeText(string $text): array
    {
        $lists = $this->loadWordLists();
        $replacements = [];
        $foundProhibited = [];
        $foundSuspicious = [];

        if (preg_match_all('/(?<![\p{L}\p{N}])(?:[\p{L}\p{N}@$!*+][\s.\-_*\/|]+){2,}[\p{L}\p{N}@$!*+](?![\p{L}\p{N}])/u', $text, $spacedMatches, PREG_OFFSET_CAPTURE)) {
            foreach ($spacedMatches[0] as $match) {
                $raw = $match[0];
                $offset = (int) $match[1];
                $norm = $this->normalizeWord($raw);
                if ($norm === '' || isset($lists['approved'][$norm])) {
                    continue;
                }
                if ($this->matchesProhibited($raw, $norm, $lists)) {
                    $replacements[] = ['start' => $offset, 'len' => strlen($raw), 'mask' => $this->maskSpan($raw)];
                    $foundProhibited[$norm] = $raw;
                } elseif ($this->isSuspiciousToken($raw, $norm, $lists)) {
                    $foundSuspicious[$norm] = $raw;
                }
            }
        }

        if (preg_match_all('/[\p{L}\p{N}@$!*+][\p{L}\p{N}@$!*+._\-\']*/u', $text, $wordMatches, PREG_OFFSET_CAPTURE)) {
            foreach ($wordMatches[0] as $match) {
                $raw = rtrim($match[0], ".,!?;:'\"");
                if ($raw === '') {
                    continue;
                }
                $offset = (int) $match[1];
                $end = $offset + strlen($raw);

                $alreadyCovered = false;
                foreach ($replacements as $rep) {
                    if ($offset >= $rep['start'] && $end <= $rep['start'] + $rep['len']) {
                        $alreadyCovered = true;
                        break;
                    }
                }
                if ($alreadyCovered) {
                    continue;
                }

                $norm = $this->normalizeWord($raw);
                if ($norm === '' || isset($lists['approved'][$norm])) {
                    continue;
                }

                if ($this->matchesProhibited($raw, $norm, $lists)) {
                    $replacements[] = ['start' => $offset, 'len' => strlen($raw), 'mask' => $this->maskSpan($raw)];
                    $foundProhibited[$norm] = $raw;
                } elseif ($this->isSuspiciousToken($raw, $norm, $lists)) {
                    $foundSuspicious[$norm] = $raw;
                }
            }
        }

        usort($replacements, static fn(array $a, array $b): int => $b['start'] <=> $a['start']);
        $maskedText = $text;
        foreach ($replacements as $rep) {
            $maskedText = substr_replace($maskedText, $rep['mask'], $rep['start'], $rep['len']);
        }

        return [
            'original' => $text,
            'display' => $maskedText,
            'has_prohibited' => !empty($foundProhibited),
            'has_suspicious' => !empty($foundSuspicious),
            'prohibited_words' => array_keys($foundProhibited),
            'suspicious_words' => $foundSuspicious,
            'status' => !empty($foundSuspicious) ? 'pending' : 'published',
        ];
    }

    public function queueSuspiciousContent(string $contentType, int $contentId, int $userId, array $suspiciousWords): void
    {
        foreach ($suspiciousWords as $norm => $rawWord) {
            $stmt = $this->db->prepare('SELECT id, status FROM suspicious_words WHERE normalized_word = :norm LIMIT 1');
            $stmt->execute(['norm' => $norm]);
            $row = $stmt->fetch();

            if (!$row) {
                $ins = $this->db->prepare(
                    "INSERT INTO suspicious_words (word, normalized_word, status) VALUES (:word, :norm, 'pending')"
                );
                $ins->execute(['word' => mb_substr((string) $rawWord, 0, 100), 'norm' => $norm]);
                $wordId = (int) $this->db->lastInsertId();
            } else {
                $wordId = (int) $row['id'];
            }

            $qStmt = $this->db->prepare(
                "INSERT INTO pending_moderation (content_type, content_id, user_id, suspicious_word_id, trigger_word, status)
                 VALUES (:ctype, :cid, :uid, :wid, :tword, 'pending')"
            );
            $qStmt->execute([
                'ctype' => $contentType,
                'cid' => $contentId,
                'uid' => $userId,
                'wid' => $wordId,
                'tword' => mb_substr((string) $rawWord, 0, 100),
            ]);
        }
    }

    public function logHistory(?int $adminId, string $actionType, string $targetType, ?int $targetId, ?string $word, string $details = ''): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO moderation_history (admin_id, action_type, target_type, target_id, word, details)
             VALUES (:aid, :atype, :ttype, :tid, :word, :details)'
        );
        $stmt->execute([
            'aid' => $adminId,
            'atype' => $actionType,
            'ttype' => $targetType,
            'tid' => $targetId,
            'word' => $word,
            'details' => $details,
        ]);
    }

    public function approveSuspiciousWord(int $pendingId, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $adminId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT * FROM pending_moderation WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $pendingId]);
        $pending = $stmt->fetch();

        if (!$pending) {
            return ['success' => false, 'errors' => ['general' => 'Pending item not found.']];
        }

        $norm = $this->normalizeWord((string) $pending['trigger_word']);
        $rawWord = (string) $pending['trigger_word'];

        $this->db->prepare(
            'INSERT IGNORE INTO approved_words (word, normalized_word, approved_by) VALUES (:w, :n, :aid)'
        )->execute(['w' => $rawWord, 'n' => $norm, 'aid' => $adminId]);

        $this->db->prepare('DELETE FROM prohibited_words WHERE normalized_word = :n')->execute(['n' => $norm]);

        if ($pending['suspicious_word_id']) {
            $this->db->prepare(
                "UPDATE suspicious_words SET status = 'approved', reviewed_by = :aid, reviewed_at = NOW() WHERE id = :wid"
            )->execute(['aid' => $adminId, 'wid' => (int) $pending['suspicious_word_id']]);
        }

        $this->db->prepare(
            "UPDATE pending_moderation SET status = 'approved', reviewed_by = :aid, reviewed_at = NOW()
             WHERE trigger_word = :tw AND status = 'pending'"
        )->execute(['aid' => $adminId, 'tw' => $rawWord]);

        $this->reEvaluatePendingContent($adminId);
        $this->logHistory($adminId, 'approve_word', 'word', (int) ($pending['suspicious_word_id'] ?? 0), $norm, 'Approved suspicious word: ' . $rawWord);

        return ['success' => true, 'errors' => []];
    }

    public function rejectSuspiciousWord(int $pendingId, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $adminId = (int) $_SESSION['user_id'];
        $stmt = $this->db->prepare('SELECT * FROM pending_moderation WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $pendingId]);
        $pending = $stmt->fetch();

        if (!$pending) {
            return ['success' => false, 'errors' => ['general' => 'Pending item not found.']];
        }

        $norm = $this->normalizeWord((string) $pending['trigger_word']);
        $rawWord = (string) $pending['trigger_word'];

        $this->db->prepare(
            'INSERT IGNORE INTO prohibited_words (word, normalized_word, added_by) VALUES (:w, :n, :aid)'
        )->execute(['w' => $rawWord, 'n' => $norm, 'aid' => $adminId]);

        $this->db->prepare('DELETE FROM approved_words WHERE normalized_word = :n')->execute(['n' => $norm]);

        if ($pending['suspicious_word_id']) {
            $this->db->prepare(
                "UPDATE suspicious_words SET status = 'rejected', reviewed_by = :aid, reviewed_at = NOW() WHERE id = :wid"
            )->execute(['aid' => $adminId, 'wid' => (int) $pending['suspicious_word_id']]);
        }

        $this->db->prepare(
            "UPDATE pending_moderation SET status = 'rejected', reviewed_by = :aid, reviewed_at = NOW()
             WHERE trigger_word = :tw AND status = 'pending'"
        )->execute(['aid' => $adminId, 'tw' => $rawWord]);

        $this->reEvaluatePendingContent($adminId);
        $this->logHistory($adminId, 'reject_word', 'word', (int) ($pending['suspicious_word_id'] ?? 0), $norm, 'Rejected suspicious word and added to prohibited list: ' . $rawWord);

        return ['success' => true, 'errors' => []];
    }

    public function reEvaluatePendingContent(int $adminId): void
    {
        foreach (['post' => 'posts', 'comment' => 'comments'] as $ctype => $table) {
            $rows = $this->db->query("SELECT id, original_content FROM {$table} WHERE moderation_status = 'pending'")->fetchAll();
            foreach ($rows as $row) {
                $cid = (int) $row['id'];
                $stillPendingStmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM pending_moderation WHERE content_type = :ct AND content_id = :cid AND status = 'pending'"
                );
                $stillPendingStmt->execute(['ct' => $ctype, 'cid' => $cid]);
                if ((int) $stillPendingStmt->fetchColumn() > 0) {
                    continue;
                }

                $analysis = $this->analyzeText((string) $row['original_content']);
                if (!$analysis['has_suspicious']) {
                    if ($table === 'comments') {
                        $isMasked = !empty($analysis['has_prohibited']) ? 1 : 0;
                        $upd = $this->db->prepare(
                            "UPDATE comments SET display_content = :disp, moderation_status = 'published', is_masked = :masked, moderated_by = :aid, moderated_at = NOW() WHERE id = :id"
                        );
                        $upd->execute([
                            'disp' => $analysis['display'],
                            'masked' => $isMasked,
                            'aid' => $adminId,
                            'id' => $cid,
                        ]);
                    } else {
                        $upd = $this->db->prepare(
                            "UPDATE posts SET display_content = :disp, moderation_status = 'published', moderated_by = :aid, moderated_at = NOW() WHERE id = :id"
                        );
                        $upd->execute([
                            'disp' => $analysis['display'],
                            'aid' => $adminId,
                            'id' => $cid,
                        ]);
                    }
                }
            }
        }
    }

    public function maskContent(string $contentType, int $contentId, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $table = $contentType === 'comment' ? 'comments' : 'posts';
        $adminId = (int) $_SESSION['user_id'];
        $maskedNotice = '[Content masked by AgriEco moderation]';

        $stmt = $this->db->prepare(
            "UPDATE {$table} SET display_content = :disp, moderation_status = 'masked', moderated_by = :aid, moderated_at = NOW() WHERE id = :id"
        );
        $stmt->execute(['disp' => $maskedNotice, 'aid' => $adminId, 'id' => $contentId]);

        $this->db->prepare(
            "UPDATE pending_moderation SET status = 'rejected', reviewed_by = :aid, reviewed_at = NOW() WHERE content_type = :ct AND content_id = :cid AND status = 'pending'"
        )->execute(['aid' => $adminId, 'ct' => $contentType, 'cid' => $contentId]);

        $this->logHistory($adminId, 'mask_content', $contentType, $contentId, null, 'Masked ' . $contentType . ' #' . $contentId);

        return ['success' => true, 'errors' => []];
    }

    public function deleteContent(string $contentType, int $contentId, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $table = $contentType === 'comment' ? 'comments' : 'posts';
        $adminId = (int) $_SESSION['user_id'];

        $stmt = $this->db->prepare(
            "UPDATE {$table} SET moderation_status = 'deleted', moderated_by = :aid, moderated_at = NOW() WHERE id = :id"
        );
        $stmt->execute(['aid' => $adminId, 'id' => $contentId]);

        $this->db->prepare(
            "UPDATE pending_moderation SET status = 'rejected', reviewed_by = :aid, reviewed_at = NOW() WHERE content_type = :ct AND content_id = :cid AND status = 'pending'"
        )->execute(['aid' => $adminId, 'ct' => $contentType, 'cid' => $contentId]);

        $this->logHistory($adminId, 'delete_content', $contentType, $contentId, null, 'Deleted ' . $contentType . ' #' . $contentId);

        return ['success' => true, 'errors' => []];
    }

    public function addWord(string $listType, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $word = trim((string) ($post['word'] ?? ''));
        $norm = $this->normalizeWord($word);
        if ($norm === '' || strlen($norm) < 2) {
            return ['success' => false, 'errors' => ['word' => 'Please enter a valid word.']];
        }

        $adminId = (int) $_SESSION['user_id'];
        if ($listType === 'approved') {
            $this->db->prepare('INSERT IGNORE INTO approved_words (word, normalized_word, approved_by) VALUES (:w, :n, :aid)')
                ->execute(['w' => $word, 'n' => $norm, 'aid' => $adminId]);
            $this->db->prepare('DELETE FROM prohibited_words WHERE normalized_word = :n')->execute(['n' => $norm]);
            $this->logHistory($adminId, 'add_approved_word', 'word', null, $norm, 'Added approved word: ' . $word);
        } else {
            $this->db->prepare('INSERT IGNORE INTO prohibited_words (word, normalized_word, added_by) VALUES (:w, :n, :aid)')
                ->execute(['w' => $word, 'n' => $norm, 'aid' => $adminId]);
            $this->db->prepare('DELETE FROM approved_words WHERE normalized_word = :n')->execute(['n' => $norm]);
            $this->logHistory($adminId, 'add_prohibited_word', 'word', null, $norm, 'Added prohibited word: ' . $word);
        }

        return ['success' => true, 'errors' => []];
    }

    public function removeWord(string $listType, int $id, array $post): array
    {
        $this->auth->requireRole('admin');
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid security token.']];
        }

        $table = $listType === 'approved' ? 'approved_words' : 'prohibited_words';
        $stmt = $this->db->prepare("SELECT normalized_word FROM {$table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $word = $stmt->fetchColumn();

        if ($word !== false) {
            $this->db->prepare("DELETE FROM {$table} WHERE id = :id")->execute(['id' => $id]);
            $this->logHistory((int) $_SESSION['user_id'], 'remove_' . $listType . '_word', 'word', $id, (string) $word, 'Removed from ' . $table);
        }

        return ['success' => true, 'errors' => []];
    }

    public function getDashboardData(): array
    {
        $this->auth->requireRole('admin');

        $pending = $this->db->query(
            "SELECT pm.*, u.username, u.role,
                CASE WHEN pm.content_type = 'post' THEN p.original_content ELSE c.original_content END AS full_content
             FROM pending_moderation pm
             JOIN users u ON u.id = pm.user_id
             LEFT JOIN posts p ON pm.content_type = 'post' AND pm.content_id = p.id
             LEFT JOIN comments c ON pm.content_type = 'comment' AND pm.content_id = c.id
             WHERE pm.status = 'pending'
             ORDER BY pm.created_at DESC"
        )->fetchAll();

        $approvedWords = $this->db->query(
            'SELECT aw.*, u.username AS admin_username FROM approved_words aw LEFT JOIN users u ON u.id = aw.approved_by ORDER BY aw.created_at DESC'
        )->fetchAll();

        $prohibitedWords = $this->db->query(
            'SELECT pw.*, u.username AS admin_username FROM prohibited_words pw LEFT JOIN users u ON u.id = pw.added_by ORDER BY pw.created_at DESC'
        )->fetchAll();

        $history = $this->db->query(
            'SELECT mh.*, u.username AS admin_username FROM moderation_history mh LEFT JOIN users u ON u.id = mh.admin_id ORDER BY mh.created_at DESC LIMIT 50'
        )->fetchAll();

        $recentPosts = $this->db->query(
            "SELECT p.id, p.display_content, p.original_content, p.moderation_status, p.created_at, u.username
             FROM posts p JOIN users u ON u.id = p.user_id
             WHERE p.moderation_status != 'deleted'
             ORDER BY p.created_at DESC LIMIT 20"
        )->fetchAll();

        $recentComments = $this->db->query(
            "SELECT c.id, c.post_id, c.display_content, c.original_content, c.moderation_status, c.is_masked, c.created_at, u.username
             FROM comments c JOIN users u ON u.id = c.user_id
             ORDER BY c.created_at DESC LIMIT 30"
        )->fetchAll();

        return [
            'pending' => $pending,
            'approvedWords' => $approvedWords,
            'prohibitedWords' => $prohibitedWords,
            'history' => $history,
            'recentPosts' => $recentPosts,
            'recentComments' => $recentComments,
        ];
    }
}
