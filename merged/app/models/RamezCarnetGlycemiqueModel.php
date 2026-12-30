<?php

class RamezCarnetGlycemiqueModel extends RamezModel
{
    private $patient_nom = null;
    private $type_diabete = null;
    private $objectif_min = null;
    private $objectif_max = null;
    private $remarques = null;
    private $created_at = null;

    public function __construct($id = null, $patient_nom = null, $type_diabete = null, $objectif_min = null, $objectif_max = null, $remarques = null, $created_at = null) {
        $this->setId($id);
        $this->setPatientNom($patient_nom);
        $this->setTypeDiabete($type_diabete);
        $this->setObjectifMin($objectif_min);
        $this->setObjectifMax($objectif_max);
        $this->setRemarques($remarques);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getPatientNom() { return $this->patient_nom; }
    public function setPatientNom($value): void { $this->patient_nom = $value; }

    public function getTypeDiabete() { return $this->type_diabete; }
    public function setTypeDiabete($value): void { $this->type_diabete = $value; }

    public function getObjectifMin() { return $this->objectif_min; }
    public function setObjectifMin($value): void { $this->objectif_min = $value; }

    public function getObjectifMax() { return $this->objectif_max; }
    public function setObjectifMax($value): void { $this->objectif_max = $value; }

    public function getRemarques() { return $this->remarques; }
    public function setRemarques($value): void { $this->remarques = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
