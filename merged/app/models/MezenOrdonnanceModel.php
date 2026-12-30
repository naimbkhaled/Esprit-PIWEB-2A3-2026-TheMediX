<?php

class MezenOrdonnanceModel extends MezenModel
{
    private $medecin_id = null;
    private $patient_id = null;
    private $rendez_vous_id = null;
    private $date_emission = null;
    private $diagnostic = null;
    private $remarques = null;
    private $created_at = null;

    public function __construct($id = null, $medecin_id = null, $patient_id = null, $rendez_vous_id = null, $date_emission = null, $diagnostic = null, $remarques = null, $created_at = null) {
        $this->setId($id);
        $this->setMedecinId($medecin_id);
        $this->setPatientId($patient_id);
        $this->setRendezVousId($rendez_vous_id);
        $this->setDateEmission($date_emission);
        $this->setDiagnostic($diagnostic);
        $this->setRemarques($remarques);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getMedecinId() { return $this->medecin_id; }
    public function setMedecinId($value): void { $this->medecin_id = $value; }

    public function getPatientId() { return $this->patient_id; }
    public function setPatientId($value): void { $this->patient_id = $value; }

    public function getRendezVousId() { return $this->rendez_vous_id; }
    public function setRendezVousId($value): void { $this->rendez_vous_id = $value; }

    public function getDateEmission() { return $this->date_emission; }
    public function setDateEmission($value): void { $this->date_emission = $value; }

    public function getDiagnostic() { return $this->diagnostic; }
    public function setDiagnostic($value): void { $this->diagnostic = $value; }

    public function getRemarques() { return $this->remarques; }
    public function setRemarques($value): void { $this->remarques = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
