<?php

declare(strict_types=1);

class ProduitChimiqueModel
{
    private array $data;

    private function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    public function getId(): int
    {
        return (int) ($this->data['id'] ?? 0);
    }

    public function getNom(): string
    {
        return (string) ($this->data['nom'] ?? '');
    }

    public function getType(): string
    {
        return (string) ($this->data['type'] ?? 'autre');
    }

    public function getCoefficientToxicite(): float
    {
        return (float) ($this->data['coefficient_toxicite'] ?? 0.0);
    }

    public function getUnite(): string
    {
        return (string) ($this->data['unite'] ?? 'kg');
    }

    public function isActif(): bool
    {
        return (int) ($this->data['actif'] ?? 0) === 1;
    }

    public function toArray(): array
    {
        return $this->data;
    }
}
