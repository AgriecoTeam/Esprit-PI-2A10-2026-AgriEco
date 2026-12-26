<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ProductModel.php';

class ProductController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * @return ProductModel[]
     */
    public function listAll(string $search = '', ?int $categoryId = null): array
    {
        $sql = 'SELECT p.id, p.category_id, p.seller_id, p.label, p.description, p.image, p.quantity, p.price,
                       p.eco_score, p.is_active, p.created_at, p.updated_at,
                       c.name AS category_name, u.username AS seller_username
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                INNER JOIN users u ON u.id = p.seller_id
                WHERE p.is_active = 1';
        $params = [];

        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' AND (p.label LIKE :search_label OR p.description LIKE :search_desc OR c.name LIKE :search_cat)';
            $params[':search_label'] = $term;
            $params[':search_desc'] = $term;
            $params[':search_cat'] = $term;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND p.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): ProductModel => ProductModel::fromArray($row), $rows);
    }

    /**
     * @return ProductModel[]
     */
    public function listFeatured(int $limit = 4): array
    {
        $safeLimit = max(1, min(12, $limit));
        $stmt = $this->db->prepare(
            "SELECT p.id, p.category_id, p.seller_id, p.label, p.description, p.image, p.quantity, p.price,
                    p.eco_score, p.is_active, p.created_at, p.updated_at,
                    c.name AS category_name, u.username AS seller_username
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN users u ON u.id = p.seller_id
             WHERE p.is_active = 1
             ORDER BY p.id ASC
             LIMIT {$safeLimit}"
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $row): ProductModel => ProductModel::fromArray($row), $rows);
    }

    public function findById(int $id): ?ProductModel
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.category_id, p.seller_id, p.label, p.description, p.image, p.quantity, p.price,
                    p.eco_score, p.is_active, p.created_at, p.updated_at,
                    c.name AS category_name, u.username AS seller_username
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             INNER JOIN users u ON u.id = p.seller_id
             WHERE p.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? ProductModel::fromArray($row) : null;
    }

    public function create(array $input, int $sellerId): array
    {
        $categoryId = (int) ($input['category_id'] ?? 0);
        $label = trim((string) ($input['label'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $image = basename(trim((string) ($input['image'] ?? '')));
        $quantityRaw = trim((string) ($input['quantity'] ?? ''));
        $priceRaw = trim((string) ($input['price'] ?? ''));
        $ecoScore = strtoupper(trim((string) ($input['eco_score'] ?? 'B')));

        $errors = $this->validateProductInput($categoryId, $label, $quantityRaw, $priceRaw, $ecoScore);
        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO products (category_id, seller_id, label, description, image, quantity, price, eco_score)
             VALUES (:category_id, :seller_id, :label, :description, :image, :quantity, :price, :eco_score)'
        );
        $stmt->execute([
            ':category_id' => $categoryId,
            ':seller_id' => $sellerId,
            ':label' => $label,
            ':description' => $description !== '' ? $description : null,
            ':image' => $image !== '' ? $image : null,
            ':quantity' => (int) $quantityRaw,
            ':price' => round((float) $priceRaw, 2),
            ':eco_score' => $ecoScore,
        ]);

        return ['success' => true, 'errors' => []];
    }

    public function update(int $id, array $input, int $userId, string $role): array
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['Product not found.']];
        }

        if ($role !== 'admin' && $existing->getSellerId() !== $userId) {
            return ['success' => false, 'errors' => ['You are not allowed to modify this product.']];
        }

        $categoryId = (int) ($input['category_id'] ?? 0);
        $label = trim((string) ($input['label'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $image = basename(trim((string) ($input['image'] ?? '')));
        $quantityRaw = trim((string) ($input['quantity'] ?? ''));
        $priceRaw = trim((string) ($input['price'] ?? ''));
        $ecoScore = strtoupper(trim((string) ($input['eco_score'] ?? 'B')));

        $errors = $this->validateProductInput($categoryId, $label, $quantityRaw, $priceRaw, $ecoScore);
        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'UPDATE products
             SET category_id = :category_id,
                 label = :label,
                 description = :description,
                 image = :image,
                 quantity = :quantity,
                 price = :price,
                 eco_score = :eco_score
             WHERE id = :id'
        );
        $stmt->execute([
            ':category_id' => $categoryId,
            ':label' => $label,
            ':description' => $description !== '' ? $description : null,
            ':image' => $image !== '' ? $image : null,
            ':quantity' => (int) $quantityRaw,
            ':price' => round((float) $priceRaw, 2),
            ':eco_score' => $ecoScore,
            ':id' => $id,
        ]);

        return ['success' => true, 'errors' => []];
    }

    public function delete(int $id, int $userId, string $role): array
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return ['success' => false, 'errors' => ['Product not found.']];
        }

        if ($role !== 'admin' && $existing->getSellerId() !== $userId) {
            return ['success' => false, 'errors' => ['You are not allowed to delete this product.']];
        }

        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return ['success' => true, 'errors' => []];
    }

    public function placeCommand(int $productId, int $qty, int $userId): array
    {
        if ($qty <= 0) {
            return ['success' => false, 'errors' => ['Quantity must be at least 1.']];
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                'SELECT id, quantity, price, is_active FROM products WHERE id = :id FOR UPDATE'
            );
            $stmt->execute([':id' => $productId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row || !(bool) $row['is_active']) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['Product is unavailable.']];
            }

            $available = (int) $row['quantity'];
            if ($available < $qty) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['Requested quantity exceeds available stock (' . $available . ').']];
            }

            $totalPrice = round(((float) $row['price']) * $qty, 2);

            $insertOrder = $this->db->prepare(
                'INSERT INTO orders (user_id, product_id, quantity, total_price, status)
                 VALUES (:user_id, :product_id, :quantity, :total_price, :status)'
            );
            $insertOrder->execute([
                ':user_id' => $userId,
                ':product_id' => $productId,
                ':quantity' => $qty,
                ':total_price' => $totalPrice,
                ':status' => 'confirmed',
            ]);

            $updateStock = $this->db->prepare(
                'UPDATE products SET quantity = quantity - :qty WHERE id = :id'
            );
            $updateStock->execute([
                ':qty' => $qty,
                ':id' => $productId,
            ]);

            $this->db->commit();
            return ['success' => true, 'errors' => [], 'total' => $totalPrice];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['success' => false, 'errors' => ['Could not complete command. Please try again.']];
        }
    }

    /**
     * @return string[]
     */
    private function validateProductInput(
        int $categoryId,
        string $label,
        string $quantityRaw,
        string $priceRaw,
        string $ecoScore
    ): array {
        $errors = [];

        if ($categoryId <= 0) {
            $errors[] = 'Please select a valid category.';
        } else {
            $catStmt = $this->db->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
            $catStmt->execute([':id' => $categoryId]);
            if (!$catStmt->fetch()) {
                $errors[] = 'Selected category does not exist.';
            }
        }

        if ($label === '' || mb_strlen($label) > 150) {
            $errors[] = 'Label is required and must be 150 characters or fewer.';
        }

        if ($quantityRaw === '' || filter_var($quantityRaw, FILTER_VALIDATE_INT) === false || (int) $quantityRaw < 0) {
            $errors[] = 'Quantity must be a whole number of 0 or more.';
        }

        if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) {
            $errors[] = 'Price must be a valid non-negative number.';
        }

        if (!in_array($ecoScore, ['A', 'B', 'C', 'D', 'E'], true)) {
            $errors[] = 'Eco score must be one of A, B, C, D, or E.';
        }

        return $errors;
    }
}