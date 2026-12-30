<?php

class MergedUserModel
{
    private ?int $id;
    private string $nom;
    private string $prenom;
    private string $displayName;
    private string $dateNaissance;
    private string $genre;
    private string $email;
    private string $telephone;
    private string $hebergement;
    private string $role;
    private string $specialite;
    private string $passwordHash;
    private bool $isActive;

    public function __construct(
        ?int $id = null,
        string $nom = '',
        string $prenom = '',
        string $displayName = '',
        string $dateNaissance = '',
        string $genre = '',
        string $email = '',
        string $telephone = '',
        string $hebergement = '',
        string $role = 'patient',
        string $specialite = '',
        string $passwordHash = '',
        bool $isActive = true
    ) {
        $this->id = $id;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->displayName = $displayName;
        $this->dateNaissance = $dateNaissance;
        $this->genre = $genre;
        $this->email = $email;
        $this->telephone = $telephone;
        $this->hebergement = $hebergement;
        $this->role = $role;
        $this->specialite = $specialite;
        $this->passwordHash = $passwordHash;
        $this->isActive = $isActive;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): void { $this->prenom = $prenom; }

    public function getDisplayName(): string { return $this->displayName; }
    public function setDisplayName(string $displayName): void { $this->displayName = $displayName; }

    public function getDateNaissance(): string { return $this->dateNaissance; }
    public function setDateNaissance(string $dateNaissance): void { $this->dateNaissance = $dateNaissance; }

    public function getGenre(): string { return $this->genre; }
    public function setGenre(string $genre): void { $this->genre = $genre; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): void { $this->email = $email; }

    public function getTelephone(): string { return $this->telephone; }
    public function setTelephone(string $telephone): void { $this->telephone = $telephone; }

    public function getHebergement(): string { return $this->hebergement; }
    public function setHebergement(string $hebergement): void { $this->hebergement = $hebergement; }

    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void { $this->role = $role; }

    public function getSpecialite(): string { return $this->specialite; }
    public function setSpecialite(string $specialite): void { $this->specialite = $specialite; }

    public function getPasswordHash(): string { return $this->passwordHash; }
    public function setPasswordHash(string $passwordHash): void { $this->passwordHash = $passwordHash; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): void { $this->isActive = $isActive; }
}
