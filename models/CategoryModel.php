<?php

declare(strict_types=1);

class CategoryModel
{
    private ?int $id = null;
    private string $name = '';
    private ?string $description = null;
    private ?string $image = null;
    private ?string $createdAt = null;
    private int $productCount = 0;

    public static function fromArray(array $row): self
    {
        $category = new self();
        $category->setId(isset($row['id']) ? (int) $row['id'] : null);
        $category->setName((string) ($row['name'] ?? ''));
        $category->setDescription(isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null);
        $category->setImage(isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null);
        $category->setCreatedAt(isset($row['created_at']) ? (string) $row['created_at'] : null);
        $category->setProductCount((int) ($row['product_count'] ?? 0));

        return $category;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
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

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getProductCount(): int
    {
        return $this->productCount;
    }

    public function setProductCount(int $productCount): void
    {
        $this->productCount = $productCount;
    }
}