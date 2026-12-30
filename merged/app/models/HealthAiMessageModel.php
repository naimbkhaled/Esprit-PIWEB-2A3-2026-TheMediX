<?php

class HealthAiMessageModel
{
    private ?int $id;
    private string $sender;
    private string $message;
    private string $modelName;
    private string $source;
    private string $userRole;
    private string $createdAt;

    public function __construct(
        ?int $id = null,
        string $sender = 'user',
        string $message = '',
        string $modelName = '',
        string $source = '',
        string $userRole = 'patient',
        string $createdAt = ''
    ) {
        $this->id = $id;
        $this->sender = $sender;
        $this->message = $message;
        $this->modelName = $modelName;
        $this->source = $source;
        $this->userRole = $userRole;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getSender(): string { return $this->sender; }
    public function setSender(string $sender): void { $this->sender = $sender; }

    public function getMessage(): string { return $this->message; }
    public function setMessage(string $message): void { $this->message = $message; }

    public function getModelName(): string { return $this->modelName; }
    public function setModelName(string $modelName): void { $this->modelName = $modelName; }

    public function getSource(): string { return $this->source; }
    public function setSource(string $source): void { $this->source = $source; }

    public function getUserRole(): string { return $this->userRole; }
    public function setUserRole(string $userRole): void { $this->userRole = $userRole; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
}
