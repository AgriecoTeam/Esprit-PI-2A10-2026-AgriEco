<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/EventModel.php';
require_once __DIR__ . '/../models/EventCategoryModel.php';
require_once __DIR__ . '/../models/EventParticipationModel.php';
require_once __DIR__ . '/../models/EventPayment.php';
require_once __DIR__ . '/AuthController.php';

class EventController
{
    public const GOVERNORATES = [
        'Ariana',
        'Béja',
        'Ben Arous',
        'Bizerte',
        'Gabès',
        'Gafsa',
        'Jendouba',
        'Kairouan',
        'Kasserine',
        'Kébili',
        'Le Kef',
        'Mahdia',
        'La Manouba',
        'Médenine',
        'Monastir',
        'Nabeul',
        'Sfax',
        'Sidi Bouzid',
        'Siliana',
        'Sousse',
        'Tataouine',
        'Tozeur',
        'Tunis',
        'Zaghouan',
    ];

    private const ALL_STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];
    private const ALLOWED_CHIPS = ['all', 'today', 'week', 'free'];
    private const MAX_UPLOAD_BYTES = 2097152;
    private const UPLOAD_REL_DIR = 'assets/uploads/events';
    private const DEFAULT_PER_PAGE = 9;

    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    public function getGovernorates(): array
    {
        return self::GOVERNORATES;
    }

    public function getStatuses(): array
    {
        return self::ALL_STATUSES;
    }

    public function hasLiveWriteAccess(?int $userId = null): bool
    {
        $targetId = $userId ?? (int) ($_SESSION['user_id'] ?? 0);
        if ($targetId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT can_write FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $targetId]);
        $row = $stmt->fetch();
        $canWrite = $row ? ((int) $row['can_write'] === 1) : false;

        if ($targetId === (int) ($_SESSION['user_id'] ?? 0)) {
            $_SESSION['can_write'] = $canWrite ? 1 : 0;
        }

        return $canWrite;
    }

    public function findById(int $id): ?EventModel
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            $this->baseEventSelect() . ' ' . $this->baseEventFrom() . ' WHERE e.id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? EventModel::fromArray($row) : null;
    }

    /**
     * Build data for the main horizontal-row Events feed.
     */
    public function getFeedData(string $search = '', string $chip = 'all', string $governorate = ''): array
    {
        $filters = $this->normalizePublicFilters($search, $chip, $governorate);

        $featuredConditions = ["e.status = 'approved'", 'e.end_datetime >= NOW()', 'e.is_featured = 1'];
        $featuredParams = [];
        $this->applyPublicFilterConditions($filters, $featuredConditions, $featuredParams, 'f');

        $featuredStmt = $this->db->prepare(
            $this->baseEventSelect()
            . ' ' . $this->baseEventFrom()
            . ' WHERE ' . implode(' AND ', $featuredConditions)
            . ' ORDER BY e.start_datetime ASC LIMIT :limit'
        );
        foreach ($featuredParams as $key => $val) {
            $featuredStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $featuredStmt->bindValue(':limit', 12, PDO::PARAM_INT);
        $featuredStmt->execute();
        $featured = array_map([EventModel::class, 'fromArray'], $featuredStmt->fetchAll());

        $catStmt = $this->db->prepare(
            'SELECT id, name, slug, icon, description, is_active, created_at
             FROM event_categories
             WHERE is_active = 1
             ORDER BY id ASC'
        );
        $catStmt->execute();
        $categories = array_map([EventCategoryModel::class, 'fromArray'], $catStmt->fetchAll());

        $categorySections = [];
        foreach ($categories as $category) {
            $catConditions = ["e.status = 'approved'", 'e.end_datetime >= NOW()', 'e.category_id = :cat_id'];
            $catParams = [];
            $this->applyPublicFilterConditions($filters, $catConditions, $catParams, 'c' . (int) $category->getId());

            $stmt = $this->db->prepare(
                $this->baseEventSelect()
                . ' ' . $this->baseEventFrom()
                . ' WHERE ' . implode(' AND ', $catConditions)
                . ' ORDER BY e.start_datetime ASC LIMIT :limit'
            );
            $stmt->bindValue(':cat_id', (int) $category->getId(), PDO::PARAM_INT);
            foreach ($catParams as $key => $val) {
                $stmt->bindValue($key, $val, PDO::PARAM_STR);
            }
            $stmt->bindValue(':limit', 12, PDO::PARAM_INT);
            $stmt->execute();
            $events = array_map([EventModel::class, 'fromArray'], $stmt->fetchAll());

            if (!empty($events)) {
                $categorySections[] = [
                    'category' => $category,
                    'events' => $events,
                ];
            }
        }

        return [
            'featured' => $featured,
            'sections' => $categorySections,
            'filters' => $filters,
        ];
    }

    /**
     * Paginated public grid used for "See all", filtered view, and Past Events archive.
     */
    public function listPublicEvents(
        string $search = '',
        string $chip = 'all',
        string $governorate = '',
        int $categoryId = 0,
        bool $archive = false,
        int $page = 1,
        int $perPage = self::DEFAULT_PER_PAGE
    ): array {
        $filters = $this->normalizePublicFilters($search, $chip, $governorate);
        $perPage = max(1, min(30, $perPage));
        $page = max(1, $page);

        $conditions = ["e.status = 'approved'"];
        $conditions[] = $archive ? 'e.end_datetime < NOW()' : 'e.end_datetime >= NOW()';
        $strParams = [];

        $this->applyPublicFilterConditions($filters, $conditions, $strParams, 'g');

        if ($categoryId > 0) {
            $conditions[] = 'e.category_id = :category_id';
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM events e
             INNER JOIN users u ON u.id = e.organizer_id'
            . $where
        );
        foreach ($strParams as $key => $val) {
            $countStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        if ($categoryId > 0) {
            $countStmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $order = $archive ? 'e.end_datetime DESC' : 'e.start_datetime ASC';
        $listStmt = $this->db->prepare(
            $this->baseEventSelect()
            . ' ' . $this->baseEventFrom()
            . $where
            . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($strParams as $key => $val) {
            $listStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        if ($categoryId > 0) {
            $listStmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();

        return [
            'events' => array_map([EventModel::class, 'fromArray'], $listStmt->fetchAll()),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'filters' => $filters,
            'categoryId' => $categoryId,
            'archive' => $archive,
        ];
    }

    /**
     * Load a single event with strict visibility protection for non-approved events.
     */
    public function getEventForView(int $id): array
    {
        $event = $this->findById($id);
        if ($event === null) {
            return ['success' => false, 'status' => 404, 'errors' => ['event' => 'Event not found.'], 'event' => null];
        }

        $viewerId = (int) ($_SESSION['user_id'] ?? 0);
        $isAdmin = $this->auth->hasRole('admin');
        $isOwner = $viewerId > 0 && $viewerId === $event->getOrganizerId();

        if ($event->getStatus() !== 'approved' && !$isAdmin && !$isOwner) {
            return ['success' => false, 'status' => 403, 'errors' => ['event' => 'This event is not publicly available.'], 'event' => null];
        }

        return ['success' => true, 'status' => 200, 'errors' => [], 'event' => $event];
    }

    public function getUserParticipationStatus(int $eventId, int $userId): ?string
    {
        if ($eventId <= 0 || $userId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT status FROM event_participations WHERE event_id = :event_id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute([
            ':event_id' => $eventId,
            ':user_id' => $userId,
        ]);
        $row = $stmt->fetch();

        return $row ? (string) $row['status'] : null;
    }

    public function createEvent(array $post, array $files): array
    {
        $this->auth->requireRole('agriculteur');

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($userId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode and cannot create events.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $validated = $this->validateEventInput($post, true);
        if (!empty($validated['errors'])) {
            return ['success' => false, 'errors' => $validated['errors']];
        }

        $upload = $this->handleImageUpload($files['image'] ?? []);
        if (!$upload['success']) {
            return ['success' => false, 'errors' => ['image' => $upload['error']]];
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO events (
                    organizer_id, category_id, title, description, governorate, address,
                    start_datetime, end_datetime, is_free, price, capacity, contact_phone,
                    image_path, status
                ) VALUES (
                    :organizer_id, :category_id, :title, :description, :governorate, :address,
                    :start_datetime, :end_datetime, :is_free, :price, :capacity, :contact_phone,
                    :image_path, :status
                )'
            );
            $stmt->execute([
                ':organizer_id' => $userId,
                ':category_id' => $validated['category_id'],
                ':title' => $validated['title'],
                ':description' => $validated['description'],
                ':governorate' => $validated['governorate'],
                ':address' => $validated['address'],
                ':start_datetime' => $validated['start_datetime'],
                ':end_datetime' => $validated['end_datetime'],
                ':is_free' => $validated['is_free'],
                ':price' => $validated['price'],
                ':capacity' => $validated['capacity'],
                ':contact_phone' => $validated['contact_phone'],
                ':image_path' => $upload['path'],
                ':status' => 'pending',
            ]);
        } catch (PDOException $e) {
            $this->deleteImageFile($upload['path']);
            return ['success' => false, 'errors' => ['general' => 'Failed to save event. Please try again.']];
        }

        return ['success' => true, 'errors' => [], 'event_id' => (int) $this->db->lastInsertId()];
    }

    public function updateEvent(int $id, array $post, array $files): array
    {
        $this->auth->requireAuth();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $isAdmin = $this->auth->hasRole('admin');
        $isFarmer = $this->auth->hasRole('agriculteur');

        if (!$isAdmin && !$isFarmer) {
            http_response_code(403);
            exit('403 Forbidden');
        }

        if (!$this->hasLiveWriteAccess($userId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $existing = $this->findById($id);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.']];
        }

        if (!$isAdmin && $existing->getOrganizerId() !== $userId) {
            return ['success' => false, 'errors' => ['ownership' => 'You are not allowed to edit this event.']];
        }

        $validated = $this->validateEventInput($post, false, $existing->getCategoryId());
        if (!empty($validated['errors'])) {
            return ['success' => false, 'errors' => $validated['errors']];
        }

        $upload = $this->handleImageUpload($files['image'] ?? []);
        if (!$upload['success']) {
            return ['success' => false, 'errors' => ['image' => $upload['error']]];
        }

        $newImagePath = $existing->getImagePath();
        $removeImage = isset($post['remove_image']) && $post['remove_image'] === '1';
        $oldFileToDelete = null;

        if ($upload['path'] !== null) {
            $oldFileToDelete = $existing->getImagePath();
            $newImagePath = $upload['path'];
        } elseif ($removeImage) {
            $oldFileToDelete = $existing->getImagePath();
            $newImagePath = null;
        }

        $newStatus = $existing->getStatus();
        $rejectionReason = $existing->getRejectionReason();
        $reviewedBy = $existing->getReviewedBy();
        $reviewedAt = $existing->getReviewedAt();

        // Editing an approved or rejected event as a farmer triggers re-moderation while keeping registrations.
        if (!$isAdmin && in_array($existing->getStatus(), ['approved', 'rejected'], true)) {
            $newStatus = 'pending';
            $rejectionReason = null;
            $reviewedBy = null;
            $reviewedAt = null;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE events
                 SET category_id = :category_id,
                     title = :title,
                     description = :description,
                     governorate = :governorate,
                     address = :address,
                     start_datetime = :start_datetime,
                     end_datetime = :end_datetime,
                     is_free = :is_free,
                     price = :price,
                     capacity = :capacity,
                     contact_phone = :contact_phone,
                     image_path = :image_path,
                     status = :status,
                     rejection_reason = :rejection_reason,
                     reviewed_by = :reviewed_by,
                     reviewed_at = :reviewed_at
                 WHERE id = :id'
            );
            $stmt->execute([
                ':category_id' => $validated['category_id'],
                ':title' => $validated['title'],
                ':description' => $validated['description'],
                ':governorate' => $validated['governorate'],
                ':address' => $validated['address'],
                ':start_datetime' => $validated['start_datetime'],
                ':end_datetime' => $validated['end_datetime'],
                ':is_free' => $validated['is_free'],
                ':price' => $validated['price'],
                ':capacity' => $validated['capacity'],
                ':contact_phone' => $validated['contact_phone'],
                ':image_path' => $newImagePath,
                ':status' => $newStatus,
                ':rejection_reason' => $rejectionReason,
                ':reviewed_by' => $reviewedBy,
                ':reviewed_at' => $reviewedAt,
                ':id' => $id,
            ]);
        } catch (PDOException $e) {
            if ($upload['path'] !== null) {
                $this->deleteImageFile($upload['path']);
            }
            return ['success' => false, 'errors' => ['general' => 'Failed to update event. Please try again.']];
        }

        if ($oldFileToDelete !== null && $oldFileToDelete !== $newImagePath) {
            $this->deleteImageFile($oldFileToDelete);
        }

        return ['success' => true, 'errors' => [], 'status' => $newStatus];
    }

    public function cancelOwnEvent(int $id, array $post): array
    {
        $this->auth->requireRole('agriculteur');

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($userId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $event = $this->findById($id);
        if ($event === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.']];
        }

        if ($event->getOrganizerId() !== $userId) {
            return ['success' => false, 'errors' => ['ownership' => 'You are not allowed to cancel this event.']];
        }

        $stmt = $this->db->prepare("UPDATE events SET status = 'cancelled', is_featured = 0 WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return ['success' => true, 'errors' => []];
    }

    public function deleteEvent(int $id, array $post): array
    {
        $this->auth->requireAuth();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $isAdmin = $this->auth->hasRole('admin');
        $isFarmer = $this->auth->hasRole('agriculteur');

        if (!$isAdmin && !$isFarmer) {
            http_response_code(403);
            exit('403 Forbidden');
        }

        if (!$this->hasLiveWriteAccess($userId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $event = $this->findById($id);
        if ($event === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.']];
        }

        if (!$isAdmin && $event->getOrganizerId() !== $userId) {
            return ['success' => false, 'errors' => ['ownership' => 'You are not allowed to delete this event.']];
        }

        $imagePath = $event->getImagePath();
        $stmt = $this->db->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $this->deleteImageFile($imagePath);

        return ['success' => true, 'errors' => []];
    }

    /**
     * Farmer's own events list.
     *
     * @return EventModel[]
     */
    public function listMyEvents(int $organizerId): array
    {
        $stmt = $this->db->prepare(
            $this->baseEventSelect()
            . ' ' . $this->baseEventFrom()
            . ' WHERE e.organizer_id = :organizer_id ORDER BY e.created_at DESC, e.id DESC'
        );
        $stmt->execute([':organizer_id' => $organizerId]);

        return array_map([EventModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Registered participants list (restricted to the event owner or admin).
     */
    public function getEventParticipants(int $eventId): array
    {
        $this->auth->requireAuth();

        $event = $this->findById($eventId);
        if ($event === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.'], 'participants' => [], 'event' => null];
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->auth->hasRole('admin') && $event->getOrganizerId() !== $userId) {
            return ['success' => false, 'errors' => ['ownership' => 'You are not allowed to view participants for this event.'], 'participants' => [], 'event' => null];
        }

        $stmt = $this->db->prepare(
            "SELECT ep.id, ep.event_id, ep.user_id, ep.status, ep.registered_at,
                    u.username AS username, u.role AS user_role
             FROM event_participations ep
             INNER JOIN users u ON u.id = ep.user_id
             WHERE ep.event_id = :event_id AND ep.status = 'registered'
             ORDER BY ep.registered_at ASC"
        );
        $stmt->execute([':event_id' => $eventId]);

        return [
            'success' => true,
            'errors' => [],
            'event' => $event,
            'participants' => array_map([EventParticipationModel::class, 'fromArray'], $stmt->fetchAll()),
        ];
    }

    /**
     * Join an approved, upcoming, non-full event inside a transaction with row locking.
     */
    public function joinEvent(int $eventId, array $post): array
    {
        $this->auth->requireAuth();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($userId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode and cannot join events.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        if ($eventId <= 0) {
            return ['success' => false, 'errors' => ['event' => 'Invalid event.']];
        }

        try {
            $this->db->beginTransaction();

            // Row lock prevents concurrent registrations from exceeding capacity.
            $lockStmt = $this->db->prepare(
                'SELECT id, organizer_id, status, end_datetime, capacity
                 FROM events
                 WHERE id = :id
                 FOR UPDATE'
            );
            $lockStmt->execute([':id' => $eventId]);
            $eventRow = $lockStmt->fetch();

            if (!$eventRow) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['event' => 'Event not found.']];
            }

            if ((int) $eventRow['organizer_id'] === $userId) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['organizer' => 'You cannot join your own event.']];
            }

            if ($eventRow['status'] !== 'approved') {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['status' => 'Registration is not open for this event.']];
            }

            $endTs = strtotime((string) $eventRow['end_datetime']);
            if ($endTs === false || $endTs < time()) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['closed' => 'This event has already ended.']];
            }

            $partStmt = $this->db->prepare(
                'SELECT id, status
                 FROM event_participations
                 WHERE event_id = :event_id AND user_id = :user_id
                 LIMIT 1
                 FOR UPDATE'
            );
            $partStmt->execute([':event_id' => $eventId, ':user_id' => $userId]);
            $existingPart = $partStmt->fetch();

            if ($existingPart && $existingPart['status'] === 'registered') {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['duplicate' => 'You are already registered for this event.']];
            }

            if ($eventRow['capacity'] !== null) {
                $countStmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM event_participations WHERE event_id = :event_id AND status = 'registered'"
                );
                $countStmt->execute([':event_id' => $eventId]);
                if ((int) $countStmt->fetchColumn() >= (int) $eventRow['capacity']) {
                    $this->db->rollBack();
                    return ['success' => false, 'errors' => ['capacity' => 'This event is already full.']];
                }
            }

            if ($existingPart) {
                $participationId = (int) $existingPart['id'];
                $reactivate = $this->db->prepare(
                    "UPDATE event_participations SET status = 'registered', registered_at = NOW() WHERE id = :id"
                );
                $reactivate->execute([':id' => $participationId]);
            } else {
                $insert = $this->db->prepare(
                    "INSERT INTO event_participations (event_id, user_id, status) VALUES (:event_id, :user_id, 'registered')"
                );
                $insert->execute([':event_id' => $eventId, ':user_id' => $userId]);
                $participationId = (int) $this->db->lastInsertId();
            }

            $this->db->commit();

            try {
                (new EventPayment($this->db))->createPendingForParticipation($participationId);
            } catch (Throwable $e) {
                error_log('payment row not created: ' . $e->getMessage());
            }
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'errors' => ['general' => 'Could not complete registration. Please try again.']];
        }

        return ['success' => true, 'errors' => []];
    }

    public function cancelParticipation(int $eventId, array $post): array
    {
        $this->auth->requireAuth();

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($userId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $stmt = $this->db->prepare(
            "UPDATE event_participations
             SET status = 'cancelled'
             WHERE event_id = :event_id AND user_id = :user_id AND status = 'registered'"
        );
        $stmt->execute([':event_id' => $eventId, ':user_id' => $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['participation' => 'Active registration not found.']];
        }

        return ['success' => true, 'errors' => []];
    }

    public function listMyRegistrations(int $userId): array
    {
        $stmt = $this->db->prepare(
            $this->baseEventSelect()
            . ", ep.registered_at AS participation_date
               FROM event_participations ep
               INNER JOIN events e ON e.id = ep.event_id
               INNER JOIN users u ON u.id = e.organizer_id
               INNER JOIN event_categories c ON c.id = e.category_id
               WHERE ep.user_id = :user_id AND ep.status = 'registered'
               ORDER BY e.start_datetime ASC"
        );
        $stmt->execute([':user_id' => $userId]);

        $upcoming = [];
        $past = [];
        foreach ($stmt->fetchAll() as $row) {
            $event = EventModel::fromArray($row);
            $entry = [
                'event' => $event,
                'registered_at' => (string) ($row['participation_date'] ?? ''),
            ];
            if ($event->isPast() || $event->getStatus() === 'cancelled') {
                $past[] = $entry;
            } else {
                $upcoming[] = $entry;
            }
        }

        return ['upcoming' => $upcoming, 'past' => $past];
    }

    public function getPendingCount(): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM events WHERE status = :status");
        $stmt->execute([':status' => 'pending']);

        return (int) $stmt->fetchColumn();
    }

    public function getAdminStats(): array
    {
        $stats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'participants' => 0,
        ];

        $stmt = $this->db->prepare('SELECT status, COUNT(*) AS cnt FROM events GROUP BY status');
        $stmt->execute();
        foreach ($stmt->fetchAll() as $row) {
            $status = (string) ($row['status'] ?? '');
            $cnt = (int) ($row['cnt'] ?? 0);
            $stats['total'] += $cnt;
            if (array_key_exists($status, $stats)) {
                $stats[$status] = $cnt;
            }
        }

        $pStmt = $this->db->prepare("SELECT COUNT(*) FROM event_participations WHERE status = :status");
        $pStmt->execute([':status' => 'registered']);
        $stats['participants'] = (int) $pStmt->fetchColumn();

        return $stats;
    }

    public function listAdminEvents(
        string $search = '',
        string $status = '',
        int $categoryId = 0,
        string $dateFilter = '',
        int $page = 1,
        int $perPage = 12
    ): array {
        $this->auth->requireRole('admin');

        $search = trim($search);
        $status = trim($status);
        if (!in_array($status, self::ALL_STATUSES, true)) {
            $status = '';
        }
        $dateFilter = in_array($dateFilter, ['upcoming', 'past'], true) ? $dateFilter : '';
        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);

        $conditions = [];
        $strParams = [];

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%' . $escaped . '%';
            $conditions[] = '(e.title LIKE :adm_title OR e.governorate LIKE :adm_gov OR u.username LIKE :adm_org)';
            $strParams[':adm_title'] = $like;
            $strParams[':adm_gov'] = $like;
            $strParams[':adm_org'] = $like;
        }

        if ($status !== '') {
            $conditions[] = 'e.status = :status';
            $strParams[':status'] = $status;
        }

        if ($categoryId > 0) {
            $conditions[] = 'e.category_id = :category_id';
        }

        if ($dateFilter === 'upcoming') {
            $conditions[] = 'e.end_datetime >= NOW()';
        } elseif ($dateFilter === 'past') {
            $conditions[] = 'e.end_datetime < NOW()';
        }

        $where = empty($conditions) ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $countStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM events e INNER JOIN users u ON u.id = e.organizer_id' . $where
        );
        foreach ($strParams as $key => $val) {
            $countStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        if ($categoryId > 0) {
            $countStmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $listStmt = $this->db->prepare(
            $this->baseEventSelect()
            . ' ' . $this->baseEventFrom()
            . $where
            . ' ORDER BY FIELD(e.status, "pending", "approved", "rejected", "cancelled"), e.start_datetime ASC LIMIT :limit OFFSET :offset'
        );
        foreach ($strParams as $key => $val) {
            $listStmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        if ($categoryId > 0) {
            $listStmt->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        }
        $listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $listStmt->execute();

        return [
            'events' => array_map([EventModel::class, 'fromArray'], $listStmt->fetchAll()),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'search' => $search,
            'status' => $status,
            'categoryId' => $categoryId,
            'dateFilter' => $dateFilter,
        ];
    }

    public function approveEvent(int $id, array $post): array
    {
        $this->auth->requireRole('admin');

        $adminId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($adminId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        if ($this->findById($id) === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.']];
        }

        $stmt = $this->db->prepare(
            "UPDATE events
             SET status = 'approved', rejection_reason = NULL, reviewed_by = :reviewed_by, reviewed_at = NOW()
             WHERE id = :id"
        );
        $stmt->execute([
            ':reviewed_by' => $adminId,
            ':id' => $id,
        ]);

        return ['success' => true, 'errors' => []];
    }

    public function rejectEvent(int $id, array $post): array
    {
        $this->auth->requireRole('admin');

        $adminId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($adminId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        if ($this->findById($id) === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.']];
        }

        $reason = trim((string) ($post['rejection_reason'] ?? ''));
        if ($reason === '' || mb_strlen($reason) < 5) {
            return ['success' => false, 'errors' => ['rejection_reason' => 'A rejection reason (at least 5 characters) is required.']];
        }

        $stmt = $this->db->prepare(
            "UPDATE events
             SET status = 'rejected', rejection_reason = :reason, is_featured = 0, reviewed_by = :reviewed_by, reviewed_at = NOW()
             WHERE id = :id"
        );
        $stmt->execute([
            ':reason' => $reason,
            ':reviewed_by' => $adminId,
            ':id' => $id,
        ]);

        return ['success' => true, 'errors' => []];
    }

    public function toggleFeatured(int $id, array $post): array
    {
        $this->auth->requireRole('admin');

        $adminId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$this->hasLiveWriteAccess($adminId)) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only mode.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $event = $this->findById($id);
        if ($event === null) {
            return ['success' => false, 'errors' => ['event' => 'Event not found.']];
        }

        $newFeatured = $event->isFeatured() ? 0 : 1;
        $stmt = $this->db->prepare('UPDATE events SET is_featured = :is_featured WHERE id = :id');
        $stmt->execute([
            ':is_featured' => $newFeatured,
            ':id' => $id,
        ]);

        return ['success' => true, 'errors' => [], 'is_featured' => $newFeatured];
    }

    private function baseEventSelect(): string
    {
        return "SELECT e.id, e.organizer_id, e.category_id, e.title, e.description,
                       e.governorate, e.address, e.start_datetime, e.end_datetime,
                       e.is_free, e.price, e.capacity, e.contact_phone, e.image_path,
                       e.status, e.rejection_reason, e.is_featured, e.reviewed_by,
                       e.reviewed_at, e.created_at, e.updated_at,
                       u.username AS organizer_name,
                       c.name AS category_name,
                       c.slug AS category_slug,
                       c.icon AS category_icon,
                       (SELECT COUNT(*) FROM event_participations ep
                        WHERE ep.event_id = e.id AND ep.status = 'registered') AS registered_count";
    }

    private function baseEventFrom(): string
    {
        return 'FROM events e
                INNER JOIN users u ON u.id = e.organizer_id
                INNER JOIN event_categories c ON c.id = e.category_id';
    }

    private function normalizePublicFilters(string $search, string $chip, string $governorate): array
    {
        $search = trim($search);
        $chip = in_array($chip, self::ALLOWED_CHIPS, true) ? $chip : 'all';
        $governorate = in_array($governorate, self::GOVERNORATES, true) ? $governorate : '';

        return [
            'search' => $search,
            'chip' => $chip,
            'governorate' => $governorate,
        ];
    }

    private function applyPublicFilterConditions(array $filters, array &$conditions, array &$params, string $prefix): void
    {
        if ($filters['search'] !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filters['search']);
            $like = '%' . $escaped . '%';
            $k1 = ':' . $prefix . '_t';
            $k2 = ':' . $prefix . '_g';
            $k3 = ':' . $prefix . '_a';
            $k4 = ':' . $prefix . '_o';
            $conditions[] = "(e.title LIKE $k1 OR e.governorate LIKE $k2 OR e.address LIKE $k3 OR u.username LIKE $k4)";
            $params[$k1] = $like;
            $params[$k2] = $like;
            $params[$k3] = $like;
            $params[$k4] = $like;
        }

        if ($filters['governorate'] !== '') {
            $kg = ':' . $prefix . '_gov';
            $conditions[] = "e.governorate = $kg";
            $params[$kg] = $filters['governorate'];
        }

        if ($filters['chip'] === 'today') {
            $conditions[] = "e.start_datetime <= CONCAT(CURDATE(), ' 23:59:59') AND e.end_datetime >= CURDATE()";
        } elseif ($filters['chip'] === 'week') {
            $conditions[] = 'e.start_datetime <= DATE_ADD(NOW(), INTERVAL 7 DAY)';
        } elseif ($filters['chip'] === 'free') {
            $conditions[] = 'e.is_free = 1';
        }
    }

    private function validateEventInput(array $post, bool $isCreate, ?int $existingCategoryId = null): array
    {
        $title = trim((string) ($post['title'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $categoryId = (int) (filter_var($post['category_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0);
        $governorate = trim((string) ($post['governorate'] ?? ''));
        $address = trim((string) ($post['address'] ?? ''));
        $startRaw = trim((string) ($post['start_datetime'] ?? ''));
        $endRaw = trim((string) ($post['end_datetime'] ?? ''));
        $isFreeFlag = isset($post['is_free']) && (string) $post['is_free'] === '1';
        $priceRaw = trim((string) ($post['price'] ?? ''));
        $capacityRaw = trim((string) ($post['capacity'] ?? ''));
        $contactPhone = trim((string) ($post['contact_phone'] ?? ''));

        $errors = [];

        $titleLen = mb_strlen($title);
        if ($title === '' || $titleLen < 3 || $titleLen > 120) {
            $errors['title'] = 'Title must be between 3 and 120 characters.';
        }

        if ($description === '' || mb_strlen($description) < 30) {
            $errors['description'] = 'Description must be at least 30 characters.';
        }

        if ($categoryId <= 0 || !$this->categoryIsValid($categoryId, $existingCategoryId)) {
            $errors['category_id'] = 'Please select a valid active category.';
        }

        if (!in_array($governorate, self::GOVERNORATES, true)) {
            $errors['governorate'] = 'Please select a valid governorate.';
        }

        if ($address === '' || mb_strlen($address) > 255) {
            $errors['address'] = 'Address is required (max 255 characters).';
        }

        $startDt = $this->parseDatetime($startRaw);
        $endDt = $this->parseDatetime($endRaw);

        if ($startDt === null) {
            $errors['start_datetime'] = 'Please provide a valid start date and time.';
        } elseif ($isCreate && $startDt->getTimestamp() <= time()) {
            $errors['start_datetime'] = 'Start date and time must be in the future.';
        }

        if ($endDt === null) {
            $errors['end_datetime'] = 'Please provide a valid end date and time.';
        } elseif ($startDt !== null && $endDt < $startDt) {
            $errors['end_datetime'] = 'End date and time must be on or after the start date.';
        }

        $price = null;
        if (!$isFreeFlag) {
            if ($priceRaw === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 999999.99) {
                $errors['price'] = 'Please enter a valid price greater than 0 DT for a paid event.';
            } else {
                $price = round((float) $priceRaw, 2);
            }
        }

        $capacity = null;
        if ($capacityRaw !== '') {
            $capVal = filter_var($capacityRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
            if ($capVal === false) {
                $errors['capacity'] = 'Capacity must be a whole number between 1 and 1,000,000.';
            } else {
                $capacity = (int) $capVal;
            }
        }

        if ($contactPhone !== '' && (!preg_match('/^[0-9+\-\s().]{6,30}$/', $contactPhone) || !preg_match('/\d/', $contactPhone))) {
            $errors['contact_phone'] = 'Contact phone format is invalid (6 to 30 characters).';
        }

        return [
            'errors' => $errors,
            'category_id' => $categoryId,
            'title' => $title,
            'description' => $description,
            'governorate' => $governorate,
            'address' => $address,
            'start_datetime' => $startDt ? $startDt->format('Y-m-d H:i:s') : '',
            'end_datetime' => $endDt ? $endDt->format('Y-m-d H:i:s') : '',
            'is_free' => $isFreeFlag ? 1 : 0,
            'price' => $price,
            'capacity' => $capacity,
            'contact_phone' => $contactPhone !== '' ? $contactPhone : null,
        ];
    }

    private function categoryIsValid(int $categoryId, ?int $existingCategoryId = null): bool
    {
        if ($existingCategoryId !== null && $categoryId === $existingCategoryId) {
            $stmt = $this->db->prepare('SELECT id FROM event_categories WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $categoryId]);
            return (bool) $stmt->fetch();
        }

        $stmt = $this->db->prepare('SELECT id FROM event_categories WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $categoryId]);

        return (bool) $stmt->fetch();
    }

    private function parseDatetime(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        $formats = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'];
        foreach ($formats as $format) {
            $dt = DateTimeImmutable::createFromFormat($format, $value);
            if ($dt instanceof DateTimeImmutable && $dt->format($format) === $value) {
                return $dt;
            }
        }

        return null;
    }

    private function handleImageUpload(array $file): array
    {
        if (empty($file) || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['success' => true, 'path' => null, 'error' => ''];
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'path' => null, 'error' => 'File upload failed. Please try again.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            return ['success' => false, 'path' => null, 'error' => 'Image must be 2 MB or smaller.'];
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return ['success' => false, 'path' => null, 'error' => 'Invalid uploaded file.'];
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExt, true)) {
            return ['success' => false, 'path' => null, 'error' => 'Only JPG, JPEG, PNG and WebP images are allowed.'];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpName) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $mimeMap = [
            'image/jpeg' => ['jpg', 'jpeg'],
            'image/png' => ['png'],
            'image/webp' => ['webp'],
        ];

        if (!isset($mimeMap[$mime]) || !in_array($ext, $mimeMap[$mime], true) || @getimagesize($tmpName) === false) {
            return ['success' => false, 'path' => null, 'error' => 'Uploaded file is not a valid JPG, PNG or WebP image.'];
        }

        $uploadDir = dirname(__DIR__) . '/' . self::UPLOAD_REL_DIR;
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'path' => null, 'error' => 'Could not prepare upload directory.'];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpName, $target)) {
            return ['success' => false, 'path' => null, 'error' => 'Could not save uploaded image.'];
        }

        return [
            'success' => true,
            'path' => self::UPLOAD_REL_DIR . '/' . $filename,
            'error' => '',
        ];
    }

    private function deleteImageFile(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        if (strpos($relativePath, self::UPLOAD_REL_DIR . '/') !== 0 || strpos($relativePath, '..') !== false) {
            return;
        }

        $fullPath = dirname(__DIR__) . '/' . $relativePath;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
