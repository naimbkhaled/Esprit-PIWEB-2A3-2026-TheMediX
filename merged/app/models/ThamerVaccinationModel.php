<?php
class ThamerVaccinationModel {
    private $id, $carnetId, $vaccin, $dose, $dateVaccin, $prochaine, $fait, $relance, $preuve;
    public function __construct($id = null, $carnetId = 0, $vaccin = '', $dose = 1, $dateVaccin = '', $prochaine = '', $fait = false, $relance = false, $preuve = '') {
        $this->id = $id; $this->carnetId = $carnetId; $this->vaccin = $vaccin; $this->dose = $dose; $this->dateVaccin = $dateVaccin;
        $this->prochaine = $prochaine; $this->fait = $fait; $this->relance = $relance; $this->preuve = $preuve;
    }
    public function getId() { return $this->id; }                 public function setId($v) { $this->id = $v; }
    public function getCarnetId() { return $this->carnetId; }     public function setCarnetId($v) { $this->carnetId = $v; }
    public function getVaccin() { return $this->vaccin; }         public function setVaccin($v) { $this->vaccin = $v; }
    public function getDose() { return $this->dose; }             public function setDose($v) { $this->dose = $v; }
    public function getDateVaccin() { return $this->dateVaccin; } public function setDateVaccin($v) { $this->dateVaccin = $v; }
    public function getProchaine() { return $this->prochaine; }   public function setProchaine($v) { $this->prochaine = $v; }
    public function getFait() { return $this->fait; }             public function setFait($v) { $this->fait = $v; }
    public function getRelance() { return $this->relance; }       public function setRelance($v) { $this->relance = $v; }
    public function getPreuve() { return $this->preuve; }         public function setPreuve($v) { $this->preuve = $v; }
}
