<?php

class MezenUserModel extends MezenModel
{
    private $nom = null;
    private $prenom = null;
    private $email = null;
    private $mot_de_passe = null;
    private $role = null;
    private $telephone = null;
    private $statut = null;
    private $created_at = null;

    public function __construct($id = null, $nom = null, $prenom = null, $email = null, $mot_de_passe = null, $role = null, $telephone = null, $statut = null, $created_at = null) {
        $this->setId($id);
        $this->setNom($nom);
        $this->setPrenom($prenom);
        $this->setEmail($email);
        $this->setMotDePasse($mot_de_passe);
        $this->setRole($role);
        $this->setTelephone($telephone);
        $this->setStatut($statut);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getNom() { return $this->nom; }
    public function setNom($value): void { $this->nom = $value; }

    public function getPrenom() { return $this->prenom; }
    public function setPrenom($value): void { $this->prenom = $value; }

    public function getEmail() { return $this->email; }
    public function setEmail($value): void { $this->email = $value; }

    public function getMotDePasse() { return $this->mot_de_passe; }
    public function setMotDePasse($value): void { $this->mot_de_passe = $value; }

    public function getRole() { return $this->role; }
    public function setRole($value): void { $this->role = $value; }

    public function getTelephone() { return $this->telephone; }
    public function setTelephone($value): void { $this->telephone = $value; }

    public function getStatut() { return $this->statut; }
    public function setStatut($value): void { $this->statut = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
