<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/CategoryModel.php';

class CategoryController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * @return CategoryModel[]
     */
    public function listAll(string $search = ''): array
    {
        $sql = 'SELECT c.id, c.name, c.description, c.image, c.created_at, COUNT(p.id) AS product_count
                FROM categories c
                LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1';
        $params = [];

        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' WHERE c.name LIKE :search_name OR c.description LIKE :search_desc';
            $params[':search_name'] = $term;
            $params[':search_desc'] = $term;
        }

        $sql .= ' GROUP BY c.id, c.name, c.description, c.image, c.created_at
                  ORDER BY c.name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): CategoryModel => CategoryModel::fromArray($row), $rows);
    }

    public function findById(int $id): ?CategoryModel
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.name, c.description, c.image, c.created_at, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
             WHERE c.id = :id
             GROUP BY c.id, c.name, c.description, c.image, c.created_at
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? CategoryModel::fromArray($row) : null;
    }

    public function create(array $input, string $role = 'client'): array
    {
        if ($role !== 'admin') {
            return ['success' => false, 'errors' => ['Only administrators can create categories.']];
        }

        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $image = basename(trim((string) ($input['image'] ?? '')));
        $errors = [];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Category name is required and must be 100 characters or fewer.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $checkStmt = $this->db->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
        $checkStmt->execute([':name' => $name]);
        if ($checkStmt->fetch()) {
            return ['success' => false, 'errors' => ['A category with this name already exists.']];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO categories (name, description, image) VALUES (:name, :description, :image)'
        );
        $stmt->execute([
            ':name' => $name,
            ':description' => $description !== '' ? $description : null,
            ':image' => $image !== '' ? $image : null,
        ]);

        return ['success' => true, 'errors' => []];
    }

    public function delete(int $id, string $role = 'client'): array
    {
        if ($role !== 'admin') {
            return ['success' => false, 'errors' => ['Only administrators can delete categories.']];
        }

        if ($id <= 0) {
            return ['success' => false, 'errors' => ['Invalid category ID.']];
        }

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $countStmt->execute([':id' => $id]);
        if ((int) $countStmt->fetchColumn() > 0) {
            return ['success' => false, 'errors' => ['Cannot delete a category that still has products.']];
        }

        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return ['success' => true, 'errors' => []];
    }
}