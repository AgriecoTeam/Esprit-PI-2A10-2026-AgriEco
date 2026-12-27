<?php

declare(strict_types=1);

class CategoryModel
{
    private int $id;
    private string $name;
    private ?string $description;
    private ?string $image;
    private ?string $createdAt;
    private int $productCount;

    public function __construct(
        int $id = 0,
        string $name = '',
        ?string $description = null,
        ?string $image = null,
        ?string $createdAt = null,
        int $productCount = 0
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->image = $image;
        $this->createdAt = $createdAt;
        $this->productCount = $productCount;
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (string) ($row['name'] ?? ''),
            isset($row['description']) && $row['description'] !== '' ? (string) $row['description'] : null,
            isset($row['image']) && $row['image'] !== '' ? (string) $row['image'] : null,
            isset($row['created_at']) ? (string) $row['created_at'] : null,
            (int) ($row['product_count'] ?? 0)
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getProductCount(): int
    {
        return $this->productCount;
    }
}