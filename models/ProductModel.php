<?php

declare(strict_types=1);

class ProductModel
{
    private int $id;
    private int $categoryId;
    private int $sellerId;
    private string $label;
    private ?string $description;
    private ?string $image;
    private int $quantity;
    private float $price;
    private string $ecoScore;
    private bool $isActive;
    private ?string $createdAt;
    private ?string $updatedAt;
    private ?string $categoryName;
    private ?string $sellerUsername;

    public function __construct(
        int $id = 0,
        int $categoryId = 0,
        int $sellerId = 0,
        string $label = '',
        ?string $description = null,
        ?string $image = null,
        int $quantity = 0,
        float $price = 0.0,
        string $ecoScore = 'B',
        bool $isActive = true,
        ?string $createdAt = null,
        ?string $updatedAt = null,
        ?string $categoryName = null,
        ?string $sellerUsername = null
    ) {
        $this->id = $id;
        $this->categoryId = $categoryId;
        $this->sellerId = $sellerId;
        $this->label = $label;
        $this->description = $description;
        $this->image = $image;
        $this->quantity = $quantity;
        $this->price = $price;
        $this->ecoScore = $ecoScore;
        $this->isActive = $isActive;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->categoryName = $categoryName;
        $this->sellerUsername = $sellerUsername;
    }

    public static function fromArray(array $row): self
    {
        $eco = strtoupper((string) ($row['eco_score'] ?? 'B'));
        if (!in_array($eco, ['A', 'B', 'C', 'D', 'E'], true)) {
            $eco = 'B';
        }

        return new self(
            (int) ($row['id'] ?? 0),
            (int) ($row['category_id'] ?? 0),
            (int) ($row['seller_id'] ?? 0),
            (string) ($row['label'] ?? ''),
            isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null,
            isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null,
            (int) ($row['quantity'] ?? 0),
            (float) ($row['price'] ?? 0.0),
            $eco,
            !array_key_exists('is_active', $row) || (bool) $row['is_active'],
            isset($row['created_at']) ? (string) $row['created_at'] : null,
            isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            isset($row['category_name']) ? (string) $row['category_name'] : null,
            isset($row['seller_username']) ? (string) $row['seller_username'] : null
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function getSellerId(): int
    {
        return $this->sellerId;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getEcoScore(): string
    {
        return $this->ecoScore;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function getCategoryName(): ?string
    {
        return $this->categoryName;
    }

    public function getSellerUsername(): ?string
    {
        return $this->sellerUsername;
    }
}