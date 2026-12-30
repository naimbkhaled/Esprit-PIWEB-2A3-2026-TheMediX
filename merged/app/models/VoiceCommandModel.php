<?php

class VoiceCommandModel
{
    private ?int $id;
    private string $phrase;
    private string $actionType;
    private string $cible;
    private string $roleCible;
    private string $description;
    private bool $actif;
    private string $createdAt;

    public function __construct(
        ?int $id = null,
        string $phrase = '',
        string $actionType = 'navigation',
        string $cible = '',
        string $roleCible = 'all',
        string $description = '',
        bool $actif = true,
        string $createdAt = ''
    ) {
        $this->id = $id;
        $this->phrase = $phrase;
        $this->actionType = $actionType;
        $this->cible = $cible;
        $this->roleCible = $roleCible;
        $this->description = $description;
        $this->actif = $actif;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getPhrase(): string { return $this->phrase; }
    public function setPhrase(string $phrase): void { $this->phrase = $phrase; }

    public function getActionType(): string { return $this->actionType; }
    public function setActionType(string $actionType): void { $this->actionType = $actionType; }

    public function getCible(): string { return $this->cible; }
    public function setCible(string $cible): void { $this->cible = $cible; }

    public function getRoleCible(): string { return $this->roleCible; }
    public function setRoleCible(string $roleCible): void { $this->roleCible = $roleCible; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): void { $this->actif = $actif; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
}
