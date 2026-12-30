<?php

class AbdoDoctorPortalModel extends AbdoModel
{
    private $nom_complet = null;
    private $email = null;
    private $created_at = null;

    public function __construct($id = null, $nom_complet = null, $email = null, $created_at = null) {
        $this->setId($id);
        $this->setNomComplet($nom_complet);
        $this->setEmail($email);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getNomComplet() { return $this->nom_complet; }
    public function setNomComplet($value): void { $this->nom_complet = $value; }

    public function getEmail() { return $this->email; }
    public function setEmail($value): void { $this->email = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
