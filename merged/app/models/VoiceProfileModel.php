<?php

class VoiceProfileModel
{
    private ?int $id;
    private int $userId;
    private string $nom;
    private string $prenom;
    private string $langue;
    private float $vitesse;
    private float $tonalite;
    private bool $lectureAuto;
    private bool $confirmationVocale;
    private string $modeContraste;
    private string $updatedAt;

    public function __construct(
        ?int $id = null,
        int $userId = 0,
        string $nom = '',
        string $prenom = '',
        string $langue = 'fr-FR',
        float $vitesse = 1.0,
        float $tonalite = 1.0,
        bool $lectureAuto = false,
        bool $confirmationVocale = true,
        string $modeContraste = 'normal',
        string $updatedAt = ''
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->langue = $langue;
        $this->vitesse = $vitesse;
        $this->tonalite = $tonalite;
        $this->lectureAuto = $lectureAuto;
        $this->confirmationVocale = $confirmationVocale;
        $this->modeContraste = $modeContraste;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): void { $this->prenom = $prenom; }

    public function getLangue(): string { return $this->langue; }
    public function setLangue(string $langue): void { $this->langue = $langue; }

    public function getVitesse(): float { return $this->vitesse; }
    public function setVitesse(float $vitesse): void { $this->vitesse = $vitesse; }

    public function getTonalite(): float { return $this->tonalite; }
    public function setTonalite(float $tonalite): void { $this->tonalite = $tonalite; }

    public function isLectureAuto(): bool { return $this->lectureAuto; }
    public function setLectureAuto(bool $lectureAuto): void { $this->lectureAuto = $lectureAuto; }

    public function isConfirmationVocale(): bool { return $this->confirmationVocale; }
    public function setConfirmationVocale(bool $confirmationVocale): void { $this->confirmationVocale = $confirmationVocale; }

    public function getModeContraste(): string { return $this->modeContraste; }
    public function setModeContraste(string $modeContraste): void { $this->modeContraste = $modeContraste; }

    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }
}
