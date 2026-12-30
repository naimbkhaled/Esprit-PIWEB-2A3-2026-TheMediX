<?php

class MezenLigneOrdonnanceModel extends MezenModel
{
    private $ordonnance_id = null;
    private $medicament = null;
    private $dosage = null;
    private $forme = null;
    private $frequence = null;
    private $duree = null;
    private $quantite = null;
    private $instructions = null;

    public function __construct($id = null, $ordonnance_id = null, $medicament = null, $dosage = null, $forme = null, $frequence = null, $duree = null, $quantite = null, $instructions = null) {
        $this->setId($id);
        $this->setOrdonnanceId($ordonnance_id);
        $this->setMedicament($medicament);
        $this->setDosage($dosage);
        $this->setForme($forme);
        $this->setFrequence($frequence);
        $this->setDuree($duree);
        $this->setQuantite($quantite);
        $this->setInstructions($instructions);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getOrdonnanceId() { return $this->ordonnance_id; }
    public function setOrdonnanceId($value): void { $this->ordonnance_id = $value; }

    public function getMedicament() { return $this->medicament; }
    public function setMedicament($value): void { $this->medicament = $value; }

    public function getDosage() { return $this->dosage; }
    public function setDosage($value): void { $this->dosage = $value; }

    public function getForme() { return $this->forme; }
    public function setForme($value): void { $this->forme = $value; }

    public function getFrequence() { return $this->frequence; }
    public function setFrequence($value): void { $this->frequence = $value; }

    public function getDuree() { return $this->duree; }
    public function setDuree($value): void { $this->duree = $value; }

    public function getQuantite() { return $this->quantite; }
    public function setQuantite($value): void { $this->quantite = $value; }

    public function getInstructions() { return $this->instructions; }
    public function setInstructions($value): void { $this->instructions = $value; }

}
