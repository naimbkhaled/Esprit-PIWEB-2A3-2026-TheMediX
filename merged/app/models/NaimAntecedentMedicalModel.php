<?php
class NaimAntecedentMedicalModel
{
    public const TYPES = [
        'maladie_chronique' => 'Maladie chronique',
        'chirurgie'         => 'Intervention chirurgicale',
        'hospitalisation'   => 'Hospitalisation',
        'familial'          => 'Antécédent familial',
        'autre'             => 'Autre',
    ];

    private int $id = 0;
    private int $dossierId = 0;
    private string $type = 'autre';
    private string $titre = '';
    private string $description = '';
    private string $dateEvenement = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getDossierId(): int { return $this->dossierId; }
    public function getType(): string { return $this->type; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getDateEvenement(): string { return $this->dateEvenement; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $v): void { $this->id = $v; }
    public function setDossierId(int $v): void { $this->dossierId = $v; }
    public function setType(string $v): void { $this->type = $v; }
    public function setTitre(string $v): void { $this->titre = $v; }
    public function setDescription(string $v): void { $this->description = $v; }
    public function setDateEvenement(string $v): void { $this->dateEvenement = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }

    public static function fromArray(array $row): self
    {
        $a = new self();
        $a->setId((int) ($row['id'] ?? 0));
        $a->setDossierId((int) ($row['dossier_id'] ?? 0));
        $a->setType((string) ($row['type'] ?? 'autre'));
        $a->setTitre((string) ($row['titre'] ?? ''));
        $a->setDescription((string) ($row['description'] ?? ''));
        $a->setDateEvenement((string) ($row['date_evenement'] ?? ''));
        $a->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $a;
    }
}