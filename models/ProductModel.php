<?php

declare(strict_types=1);

class ProductModel
{
    private ?int $id = null;
    private int $categoryId = 0;
    private int $sellerId = 0;
    private string $label = '';
    private ?string $description = null;
    private ?string $image = null;
    private int $quantity = 0;
    private float $price = 0.0;
    private string $ecoScore = 'B';
    private bool $isActive = true;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;
    private ?string $categoryName = null;
    private ?string $sellerUsername = null;

    public static function fromArray(array $row): self
    {
        $product = new self();
        $product->setId(isset($row['id']) ? (int) $row['id'] : null);
        $product->setCategoryId((int) ($row['category_id'] ?? 0));
        $product->setSellerId((int) ($row['seller_id'] ?? 0));
        $product->setLabel((string) ($row['label'] ?? ''));
        $product->setDescription(isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null);
        $product->setImage(isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null);
        $product->setQuantity((int) ($row['quantity'] ?? 0));
        $product->setPrice((float) ($row['price'] ?? 0.0));
        $product->setEcoScore((string) ($row['eco_score'] ?? 'B'));
        $product->setIsActive((bool) ($row['is_active'] ?? true));
        $product->setCreatedAt(isset($row['created_at']) ? (string) $row['created_at'] : null);
        $product->setUpdatedAt(isset($row['updated_at']) ? (string) $row['updated_at'] : null);
        $product->setCategoryName(isset($row['category_name']) ? (string) $row['category_name'] : null);
        $product->setSellerUsername(isset($row['seller_username']) ? (string) $row['seller_username'] : null);

        return $product;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function setCategoryId(int $categoryId): void
    {
        $this->categoryId = $categoryId;
    }

    public function getSellerId(): int
    {
        return $this->sellerId;
    }

    public function setSellerId(int $sellerId): void
    {
        $this->sellerId = $sellerId;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): void
    {
        $this->label = $label;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function setPrice(float $price): void
    {
        $this->price = $price;
    }

    public function getEcoScore(): string
    {
        return $this->ecoScore;
    }

    public function setEcoScore(string $ecoScore): void
    {
        $this->ecoScore = $ecoScore;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public function getCategoryName(): ?string
    {
        return $this->categoryName;
    }

    public function setCategoryName(?string $categoryName): void
    {
        $this->categoryName = $categoryName;
    }

    public function getSellerUsername(): ?string
    {
        return $this->sellerUsername;
    }

    public function setSellerUsername(?string $sellerUsername): void
    {
        $this->sellerUsername = $sellerUsername;
    }
}