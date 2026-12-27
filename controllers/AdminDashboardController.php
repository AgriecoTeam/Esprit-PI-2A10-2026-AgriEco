<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AdminSchema.php';
require_once __DIR__ . '/../models/AdminDashboard.php';
require_once __DIR__ . '/../models/EventPayment.php';
require_once __DIR__ . '/AuthController.php';

final class AdminDashboardController
{
    private const MONEY_ACTION = 'admin_money';

    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->auth = $auth ?? new AuthController();
    }

    /* ------------------------------ pages ------------------------------ */

    public function overview(): void
    {
        $this->requireAdmin();
        $badges = AdminDashboard::shellBadges();
        $this->render('overview', [
            'pageTitle' => 'Overview',
            'firstName' => $this->firstName(),
            'boBadges'  => $badges,
            'summary'   => $badges,
            'overview'  => (new AdminDashboard())->overview(),
        ]);
    }

    public function calendar(): void
    {
        $this->requireAdmin();
        $this->render('calendar', ['pageTitle' => 'Calendar']);
    }

    /** GET JSON feed for the calendar (read-only, admin only). */
    public function calendarData(): void
    {
        $this->requireAdmin();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        $year  = (int) ($_GET['year'] ?? date('Y'));
        $month = (int) ($_GET['month'] ?? date('n'));
        if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
            http_response_code(400);
            echo json_encode(['error' => 'bad_request']);
            return;
        }
        try {
            echo json_encode((new AdminDashboard())->calendarMonth($year, $month), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['error' => 'server']);
        }
    }

    public function money(): void
    {
        $this->requireAdmin();
        $status = $this->statusFilter($_GET['status'] ?? 'all');
        $page   = max(1, (int) ($_GET['page'] ?? 1));

        $model  = new EventPayment();
        $result = $model->paginate($status, $page, 15);

        $this->render('money', [
            'pageTitle' => 'Money',
            'status'    => $status,
            'rows'      => $result['rows'],
            'page'      => $result['page'],
            'pages'     => $result['pages'],
            'total'     => $result['total'],
            'totals'    => $model->totalsByStatus(),
            'canWrite'  => $this->canWrite(),
            'csrf'      => $this->csrfToken(),
        ]);
    }

    /** POST: pending -> paid. CSRF + admin + can_write. Works without JavaScript. */
    public function markPaid(): void
    {
        $this->requireAdmin();
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Method not allowed');
        }
        if (!$this->csrfValid()) {
            http_response_code(403);
            exit('Invalid CSRF token');
        }

        $status = $this->statusFilter($_POST['return_status'] ?? 'all');
        $page   = max(1, (int) ($_POST['return_page'] ?? 1));
        $back   = 'index.php?action=' . self::MONEY_ACTION . '&status=' . $status . '&page=' . $page;

        if (!$this->canWrite()) {
            $this->flash('error', 'Your account is read-only.');
            $this->redirect($back);
        }

        $id = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            $this->flash('error', 'Invalid payment.');
            $this->redirect($back);
        }

        if ((new EventPayment())->markPaid((int) $id)) {
            $this->flash('success', 'Payment #' . (int) $id . ' marked as paid.');
        } else {
            $this->flash('error', 'Payment #' . (int) $id . ' was already processed.');
        }
        $this->redirect($back);
    }

    /* ----------------------------- helpers ----------------------------- */

    private function statusFilter(mixed $raw): string
    {
        $s = is_string($raw) ? $raw : 'all';
        return in_array($s, ['all', 'paid', 'pending', 'refunded'], true) ? $s : 'all';
    }

    private function render(string $view, array $data = []): void
    {
        $esc = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $data['authController'] = $this->auth;
        $data['csrfToken']      = $this->csrfToken();
        $data['flash']          = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/admin/' . $view . '.php';
        $content = (string) ob_get_clean();
        require __DIR__ . '/../views/layout_admin.php';
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function firstName(): string
    {
        return (string) ($_SESSION['username'] ?? 'Admin');
    }

    private function requireAdmin(): void
    {
        if (!$this->auth->isAuthenticated()) {
            $this->flash('warning', 'Please log in to continue.');
            $this->redirect(BASE_URL . '/index.php?action=login');
        }

        $this->auth->requireRole('admin');
    }

    private function canWrite(): bool
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }

        $stmt = Database::getConnexion()->prepare('SELECT can_write FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $canWrite = $row ? ((int) $row['can_write'] === 1) : false;
        $_SESSION['can_write'] = $canWrite ? 1 : 0;

        return $canWrite;
    }

    private function csrfToken(): string
    {
        return $this->auth->getCsrfToken();
    }

    private function csrfValid(): bool
    {
        $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null;
        return $this->auth->verifyCsrfToken($token);
    }
}
