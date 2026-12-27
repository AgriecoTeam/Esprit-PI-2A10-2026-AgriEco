<?php

class EventModel
{
    private ?int $id = null;
    private int $organizerId = 0;
    private int $categoryId = 0;
    private string $title = '';
    private string $description = '';
    private string $governorate = '';
    private string $address = '';
    private string $startDatetime = '';
    private string $endDatetime = '';
    private bool $isFree = true;
    private ?float $price = null;
    private ?int $capacity = null;
    private ?string $contactPhone = null;
    private ?string $imagePath = null;
    private string $status = 'pending';
    private ?string $rejectionReason = null;
    private bool $isFeatured = false;
    private ?int $reviewedBy = null;
    private ?string $reviewedAt = null;
    private ?string $createdAt = null;
    private ?string $updatedAt = null;

    private string $organizerName = '';
    private string $categoryName = '';
    private string $categorySlug = '';
    private string $categoryIcon = '🌱';
    private int $registeredCount = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getOrganizerId(): int
    {
        return $this->organizerId;
    }

    public function setOrganizerId(int $organizerId): self
    {
        $this->organizerId = $organizerId;
        return $this;
    }

    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    public function setCategoryId(int $categoryId): self
    {
        $this->categoryId = $categoryId;
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getGovernorate(): string
    {
        return $this->governorate;
    }

    public function setGovernorate(string $governorate): self
    {
        $this->governorate = $governorate;
        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): self
    {
        $this->address = $address;
        return $this;
    }

    public function getStartDatetime(): string
    {
        return $this->startDatetime;
    }

    public function setStartDatetime(string $startDatetime): self
    {
        $this->startDatetime = $startDatetime;
        return $this;
    }

    public function getEndDatetime(): string
    {
        return $this->endDatetime;
    }

    public function setEndDatetime(string $endDatetime): self
    {
        $this->endDatetime = $endDatetime;
        return $this;
    }

    public function isFree(): bool
    {
        return $this->isFree;
    }

    public function setIsFree(bool $isFree): self
    {
        $this->isFree = $isFree;
        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(?float $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(?int $capacity): self
    {
        $this->capacity = $capacity;
        return $this;
    }

    public function getContactPhone(): ?string
    {
        return $this->contactPhone;
    }

    public function setContactPhone(?string $contactPhone): self
    {
        $this->contactPhone = $contactPhone;
        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(?string $imagePath): self
    {
        $this->imagePath = $imagePath;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function setRejectionReason(?string $rejectionReason): self
    {
        $this->rejectionReason = $rejectionReason;
        return $this;
    }

    public function isFeatured(): bool
    {
        return $this->isFeatured;
    }

    public function setIsFeatured(bool $isFeatured): self
    {
        $this->isFeatured = $isFeatured;
        return $this;
    }

    public function getReviewedBy(): ?int
    {
        return $this->reviewedBy;
    }

    public function setReviewedBy(?int $reviewedBy): self
    {
        $this->reviewedBy = $reviewedBy;
        return $this;
    }

    public function getReviewedAt(): ?string
    {
        return $this->reviewedAt;
    }

    public function setReviewedAt(?string $reviewedAt): self
    {
        $this->reviewedAt = $reviewedAt;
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

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?string $updatedAt): self
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getOrganizerName(): string
    {
        return $this->organizerName;
    }

    public function setOrganizerName(string $organizerName): self
    {
        $this->organizerName = $organizerName;
        return $this;
    }

    public function getCategoryName(): string
    {
        return $this->categoryName;
    }

    public function setCategoryName(string $categoryName): self
    {
        $this->categoryName = $categoryName;
        return $this;
    }

    public function getCategorySlug(): string
    {
        return $this->categorySlug;
    }

    public function setCategorySlug(string $categorySlug): self
    {
        $this->categorySlug = $categorySlug;
        return $this;
    }

    public function getCategoryIcon(): string
    {
        return $this->categoryIcon;
    }

    public function setCategoryIcon(string $categoryIcon): self
    {
        $this->categoryIcon = $categoryIcon;
        return $this;
    }

    public function getRegisteredCount(): int
    {
        return $this->registeredCount;
    }

    public function setRegisteredCount(int $registeredCount): self
    {
        $this->registeredCount = $registeredCount;
        return $this;
    }

    public function isPast(): bool
    {
        if ($this->endDatetime === '') {
            return false;
        }
        $ts = strtotime($this->endDatetime);
        return $ts !== false && $ts < time();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->registeredCount >= $this->capacity;
    }

    public function getSeatsLeft(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }
        return max(0, $this->capacity - $this->registeredCount);
    }

    public static function fromArray(array $row): self
    {
        $event = new self();

        if (isset($row['id'])) {
            $event->setId((int) $row['id']);
        }
        if (isset($row['organizer_id'])) {
            $event->setOrganizerId((int) $row['organizer_id']);
        }
        if (isset($row['category_id'])) {
            $event->setCategoryId((int) $row['category_id']);
        }
        if (isset($row['title'])) {
            $event->setTitle((string) $row['title']);
        }
        if (isset($row['description'])) {
            $event->setDescription((string) $row['description']);
        }
        if (isset($row['governorate'])) {
            $event->setGovernorate((string) $row['governorate']);
        }
        if (isset($row['address'])) {
            $event->setAddress((string) $row['address']);
        }
        if (isset($row['start_datetime'])) {
            $event->setStartDatetime((string) $row['start_datetime']);
        }
        if (isset($row['end_datetime'])) {
            $event->setEndDatetime((string) $row['end_datetime']);
        }
        if (isset($row['is_free'])) {
            $event->setIsFree((int) $row['is_free'] === 1);
        }
        if (array_key_exists('price', $row)) {
            $event->setPrice($row['price'] !== null ? (float) $row['price'] : null);
        }
        if (array_key_exists('capacity', $row)) {
            $event->setCapacity($row['capacity'] !== null ? (int) $row['capacity'] : null);
        }
        if (array_key_exists('contact_phone', $row)) {
            $event->setContactPhone($row['contact_phone'] !== null ? (string) $row['contact_phone'] : null);
        }
        if (array_key_exists('image_path', $row)) {
            $event->setImagePath($row['image_path'] !== null ? (string) $row['image_path'] : null);
        }
        if (isset($row['status'])) {
            $event->setStatus((string) $row['status']);
        }
        if (array_key_exists('rejection_reason', $row)) {
            $event->setRejectionReason($row['rejection_reason'] !== null ? (string) $row['rejection_reason'] : null);
        }
        if (isset($row['is_featured'])) {
            $event->setIsFeatured((int) $row['is_featured'] === 1);
        }
        if (array_key_exists('reviewed_by', $row)) {
            $event->setReviewedBy($row['reviewed_by'] !== null ? (int) $row['reviewed_by'] : null);
        }
        if (array_key_exists('reviewed_at', $row)) {
            $event->setReviewedAt($row['reviewed_at'] !== null ? (string) $row['reviewed_at'] : null);
        }
        if (isset($row['created_at'])) {
            $event->setCreatedAt((string) $row['created_at']);
        }
        if (isset($row['updated_at'])) {
            $event->setUpdatedAt((string) $row['updated_at']);
        }
        if (isset($row['organizer_name'])) {
            $event->setOrganizerName((string) $row['organizer_name']);
        }
        if (isset($row['category_name'])) {
            $event->setCategoryName((string) $row['category_name']);
        }
        if (isset($row['category_slug'])) {
            $event->setCategorySlug((string) $row['category_slug']);
        }
        if (isset($row['category_icon'])) {
            $event->setCategoryIcon((string) $row['category_icon']);
        }
        if (isset($row['registered_count'])) {
            $event->setRegisteredCount((int) $row['registered_count']);
        }

        return $event;
    }
}
