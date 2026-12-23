<?php

class EventCategoryModel
{
    private ?int $id = null;
    private string $name = '';
    private string $slug = '';
    private string $icon = '🌱';
    private ?string $description = null;
    private bool $isActive = true;
    private ?string $createdAt = null;
    private int $eventCount = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
        return $this;
    }

    public function getIcon(): string
    {
        return $this->icon;
    }

    public function setIcon(string $icon): self
    {
        $this->icon = $icon;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getEventCount(): int
    {
        return $this->eventCount;
    }

    public function setEventCount(int $eventCount): self
    {
        $this->eventCount = $eventCount;
        return $this;
    }

    public static function fromArray(array $row): self
    {
        $category = new self();

        if (isset($row['id'])) {
            $category->setId((int) $row['id']);
        }
        if (isset($row['name'])) {
            $category->setName((string) $row['name']);
        }
        if (isset($row['slug'])) {
            $category->setSlug((string) $row['slug']);
        }
        if (isset($row['icon'])) {
            $category->setIcon((string) $row['icon']);
        }
        if (array_key_exists('description', $row)) {
            $category->setDescription($row['description'] !== null ? (string) $row['description'] : null);
        }
        if (isset($row['is_active'])) {
            $category->setIsActive((int) $row['is_active'] === 1);
        }
        if (isset($row['created_at'])) {
            $category->setCreatedAt((string) $row['created_at']);
        }
        if (isset($row['event_count'])) {
            $category->setEventCount((int) $row['event_count']);
        }

        return $category;
    }
}
