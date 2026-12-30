<?php

class VoiceLogModel
{
    private ?int $id;
    private int $userId;
    private string $nom;
    private string $prenom;
    private string $commandeTexte;
    private string $reponseTexte;
    private string $typeAction;
    private string $statut;
    private string $createdAt;

    public function __construct(
        ?int $id = null,
        int $userId = 0,
        string $nom = '',
        string $prenom = '',
        string $commandeTexte = '',
        string $reponseTexte = '',
        string $typeAction = 'commande',
        string $statut = 'succes',
        string $createdAt = ''
    ) {
        $this->id = $id;
        $this->userId = $userId;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->commandeTexte = $commandeTexte;
        $this->reponseTexte = $reponseTexte;
        $this->typeAction = $typeAction;
        $this->statut = $statut;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): void { $this->nom = $nom; }

    public function getPrenom(): string { return $this->prenom; }
    public function setPrenom(string $prenom): void { $this->prenom = $prenom; }

    public function getCommandeTexte(): string { return $this->commandeTexte; }
    public function setCommandeTexte(string $commandeTexte): void { $this->commandeTexte = $commandeTexte; }

    public function getReponseTexte(): string { return $this->reponseTexte; }
    public function setReponseTexte(string $reponseTexte): void { $this->reponseTexte = $reponseTexte; }

    public function getTypeAction(): string { return $this->typeAction; }
    public function setTypeAction(string $typeAction): void { $this->typeAction = $typeAction; }

    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $statut): void { $this->statut = $statut; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
}
