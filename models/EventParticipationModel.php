<?php

class EventParticipationModel
{
    private ?int $id = null;
    private int $eventId = 0;
    private int $userId = 0;
    private string $status = 'registered';
    private ?string $registeredAt = null;

    private string $username = '';
    private string $userRole = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getEventId(): int
    {
        return $this->eventId;
    }

    public function setEventId(int $eventId): self
    {
        $this->eventId = $eventId;
        return $this;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;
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

    public function getRegisteredAt(): ?string
    {
        return $this->registeredAt;
    }

    public function setRegisteredAt(?string $registeredAt): self
    {
        $this->registeredAt = $registeredAt;
        return $this;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function getUserRole(): string
    {
        return $this->userRole;
    }

    public function setUserRole(string $userRole): self
    {
        $this->userRole = $userRole;
        return $this;
    }

    public static function fromArray(array $row): self
    {
        $item = new self();

        if (isset($row['id'])) {
            $item->setId((int) $row['id']);
        }
        if (isset($row['event_id'])) {
            $item->setEventId((int) $row['event_id']);
        }
        if (isset($row['user_id'])) {
            $item->setUserId((int) $row['user_id']);
        }
        if (isset($row['status'])) {
            $item->setStatus((string) $row['status']);
        }
        if (isset($row['registered_at'])) {
            $item->setRegisteredAt((string) $row['registered_at']);
        }
        if (isset($row['username'])) {
            $item->setUsername((string) $row['username']);
        }
        if (isset($row['user_role'])) {
            $item->setUserRole((string) $row['user_role']);
        }

        return $item;
    }
}
