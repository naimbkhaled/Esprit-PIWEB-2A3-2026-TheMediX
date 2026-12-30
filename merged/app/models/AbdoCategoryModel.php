<?php

class AbdoCategoryModel extends AbdoModel
{
    private $nom = null;
    private $created_at = null;

    public function __construct($id = null, $nom = null, $created_at = null) {
        $this->setId($id);
        $this->setNom($nom);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getNom() { return $this->nom; }
    public function setNom($value): void { $this->nom = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
