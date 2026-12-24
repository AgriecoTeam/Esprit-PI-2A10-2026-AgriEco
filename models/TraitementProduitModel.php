<?php

declare(strict_types=1);

class TraitementProduitModel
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

    public function getIdAgriculteur(): int
    {
        return (int) ($this->data['id_agriculteur'] ?? 0);
    }

    public function getParcelleId(): ?int
    {
        return isset($this->data['parcelle_id']) && $this->data['parcelle_id'] !== null
            ? (int) $this->data['parcelle_id']
            : null;
    }

    public function getParcelleLibelle(): string
    {
        return (string) ($this->data['parcelle_libelle'] ?? '');
    }

    public function getNomMethode(): string
    {
        return (string) ($this->data['nom_methode'] ?? '');
    }

    public function getDescription(): string
    {
        return (string) ($this->data['description'] ?? '');
    }

    public function getFrequenceArrosage(): string
    {
        return (string) ($this->data['frequence_arrosage'] ?? '');
    }

    public function getDureeDeveloppementJours(): ?int
    {
        return isset($this->data['duree_developpement_jours']) && $this->data['duree_developpement_jours'] !== null
            ? (int) $this->data['duree_developpement_jours']
            : null;
    }

    public function getPeriodeCulture(): string
    {
        return (string) ($this->data['periode_culture'] ?? '');
    }

    public function toArray(): array
    {
        return $this->data;
    }
}
