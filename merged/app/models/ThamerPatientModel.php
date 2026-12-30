<?php
// Stand-in for the User of your login project (not one of the 2 main entities).
class ThamerPatientModel {
    private $id, $nom, $prenom, $naissance, $telephone;
    public function __construct($id = null, $nom = '', $prenom = '', $naissance = '', $telephone = '') {
        $this->id = $id; $this->nom = $nom; $this->prenom = $prenom; $this->naissance = $naissance; $this->telephone = $telephone;
    }
    public function getId() { return $this->id; }               public function setId($v) { $this->id = $v; }
    public function getNom() { return $this->nom; }             public function setNom($v) { $this->nom = $v; }
    public function getPrenom() { return $this->prenom; }       public function setPrenom($v) { $this->prenom = $v; }
    public function getNaissance() { return $this->naissance; } public function setNaissance($v) { $this->naissance = $v; }
    public function getTelephone() { return $this->telephone; } public function setTelephone($v) { $this->telephone = $v; }
}
