<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/EventCategoryModel.php';
require_once __DIR__ . '/AuthController.php';

class EventCategoryController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    /**
     * Fetch active categories for public feed and event creation form.
     *
     * @return EventCategoryModel[]
     */
    public function getActiveCategories(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, slug, icon, description, is_active, created_at
             FROM event_categories
             WHERE is_active = 1
             ORDER BY id ASC'
        );
        $stmt->execute();

        return array_map([EventCategoryModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Fetch all categories along with their event counts for back office.
     *
     * @return EventCategoryModel[]
     */
    public function getAllCategoriesWithCounts(): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.name, c.slug, c.icon, c.description, c.is_active, c.created_at,
                    COUNT(e.id) AS event_count
             FROM event_categories c
             LEFT JOIN events e ON e.category_id = c.id
             GROUP BY c.id, c.name, c.slug, c.icon, c.description, c.is_active, c.created_at
             ORDER BY c.id ASC'
        );
        $stmt->execute();

        return array_map([EventCategoryModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function findById(int $id): ?EventCategoryModel
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id, name, slug, icon, description, is_active, created_at
             FROM event_categories
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? EventCategoryModel::fromArray($row) : null;
    }

    public function createCategory(array $post): array
    {
        $this->auth->requireRole('admin');

        if (!$this->hasLiveWriteAccess()) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only access.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $validated = $this->validateCategoryInput($post);
        if (!empty($validated['errors'])) {
            return ['success' => false, 'errors' => $validated['errors']];
        }

        if ($this->slugExists($validated['slug'])) {
            return ['success' => false, 'errors' => ['name' => 'A category with a similar name or slug already exists.']];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO event_categories (name, slug, icon, description, is_active)
             VALUES (:name, :slug, :icon, :description, :is_active)'
        );
        $stmt->execute([
            ':name' => $validated['name'],
            ':slug' => $validated['slug'],
            ':icon' => $validated['icon'],
            ':description' => $validated['description'],
            ':is_active' => $validated['is_active'],
        ]);

        return ['success' => true, 'errors' => [], 'category_id' => (int) $this->db->lastInsertId()];
    }

    public function updateCategory(int $id, array $post): array
    {
        $this->auth->requireRole('admin');

        if (!$this->hasLiveWriteAccess()) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only access.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        if ($this->findById($id) === null) {
            return ['success' => false, 'errors' => ['category' => 'Category not found.']];
        }

        $validated = $this->validateCategoryInput($post);
        if (!empty($validated['errors'])) {
            return ['success' => false, 'errors' => $validated['errors']];
        }

        if ($this->slugExists($validated['slug'], $id)) {
            return ['success' => false, 'errors' => ['name' => 'Another category already uses this slug.']];
        }

        $stmt = $this->db->prepare(
            'UPDATE event_categories
             SET name = :name, slug = :slug, icon = :icon, description = :description, is_active = :is_active
             WHERE id = :id'
        );
        $stmt->execute([
            ':name' => $validated['name'],
            ':slug' => $validated['slug'],
            ':icon' => $validated['icon'],
            ':description' => $validated['description'],
            ':is_active' => $validated['is_active'],
            ':id' => $id,
        ]);

        return ['success' => true, 'errors' => []];
    }

    public function toggleCategory(int $id, array $post): array
    {
        $this->auth->requireRole('admin');

        if (!$this->hasLiveWriteAccess()) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only access.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        $category = $this->findById($id);
        if ($category === null) {
            return ['success' => false, 'errors' => ['category' => 'Category not found.']];
        }

        $newState = $category->isActive() ? 0 : 1;
        $stmt = $this->db->prepare('UPDATE event_categories SET is_active = :is_active WHERE id = :id');
        $stmt->execute([':is_active' => $newState, ':id' => $id]);

        return ['success' => true, 'errors' => []];
    }

    public function deleteCategory(int $id, array $post): array
    {
        $this->auth->requireRole('admin');

        if (!$this->hasLiveWriteAccess()) {
            return ['success' => false, 'errors' => ['access' => 'Your account is restricted to read-only access.']];
        }

        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['success' => false, 'errors' => ['csrf' => 'Invalid or expired security token.']];
        }

        if ($this->findById($id) === null) {
            return ['success' => false, 'errors' => ['category' => 'Category not found.']];
        }

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM events WHERE category_id = :id');
        $countStmt->execute([':id' => $id]);
        if ((int) $countStmt->fetchColumn() > 0) {
            return ['success' => false, 'errors' => ['category' => 'Cannot delete a category that has existing events. Deactivate it instead.']];
        }

        $stmt = $this->db->prepare('DELETE FROM event_categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return ['success' => true, 'errors' => []];
    }

    private function validateCategoryInput(array $post): array
    {
        $name = trim((string) ($post['name'] ?? ''));
        $icon = trim((string) ($post['icon'] ?? '🌱'));
        $description = trim((string) ($post['description'] ?? ''));
        $isActive = (string) ($post['is_active'] ?? '1');
        $errors = [];

        $nameLen = mb_strlen($name);
        if ($name === '' || $nameLen < 2 || $nameLen > 100) {
            $errors['name'] = 'Category name must be between 2 and 100 characters.';
        }

        if ($icon === '' || mb_strlen($icon) > 16) {
            $errors['icon'] = 'Please provide a valid short icon or emoji.';
        }

        if ($description !== '' && mb_strlen($description) > 500) {
            $errors['description'] = 'Description must be at most 500 characters.';
        }

        if (!in_array($isActive, ['0', '1'], true)) {
            $errors['is_active'] = 'Invalid active status.';
        }

        $slug = $this->slugify($name);
        if ($slug === '') {
            $errors['name'] = 'Category name must contain letters or numbers.';
        }

        return [
            'name' => $name,
            'slug' => $slug,
            'icon' => $icon,
            'description' => $description !== '' ? $description : null,
            'is_active' => (int) $isActive,
            'errors' => $errors,
        ];
    }

    private function slugify(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $replaced = preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $lower) ?: $lower);
        return trim((string) $replaced, '-');
    }

    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare('SELECT id FROM event_categories WHERE slug = :slug AND id != :id LIMIT 1');
            $stmt->execute([':slug' => $slug, ':id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT id FROM event_categories WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $slug]);
        }

        return (bool) $stmt->fetch();
    }

    private function hasLiveWriteAccess(): bool
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare('SELECT can_write FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        $canWrite = $row ? ((int) $row['can_write'] === 1) : false;
        $_SESSION['can_write'] = $canWrite ? 1 : 0;

        return $canWrite;
    }
}
