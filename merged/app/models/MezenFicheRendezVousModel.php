<?php

class MezenFicheRendezVousModel extends MezenModel
{
    private $rendez_vous_id = null;
    private $symptomes = null;
    private $antecedents = null;
    private $medicaments_en_cours = null;
    private $allergies = null;
    private $questions_au_medecin = null;
    private $remarques = null;
    private $created_at = null;

    public function __construct($id = null, $rendez_vous_id = null, $symptomes = null, $antecedents = null, $medicaments_en_cours = null, $allergies = null, $questions_au_medecin = null, $remarques = null, $created_at = null) {
        $this->setId($id);
        $this->setRendezVousId($rendez_vous_id);
        $this->setSymptomes($symptomes);
        $this->setAntecedents($antecedents);
        $this->setMedicamentsEnCours($medicaments_en_cours);
        $this->setAllergies($allergies);
        $this->setQuestionsAuMedecin($questions_au_medecin);
        $this->setRemarques($remarques);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getRendezVousId() { return $this->rendez_vous_id; }
    public function setRendezVousId($value): void { $this->rendez_vous_id = $value; }

    public function getSymptomes() { return $this->symptomes; }
    public function setSymptomes($value): void { $this->symptomes = $value; }

    public function getAntecedents() { return $this->antecedents; }
    public function setAntecedents($value): void { $this->antecedents = $value; }

    public function getMedicamentsEnCours() { return $this->medicaments_en_cours; }
    public function setMedicamentsEnCours($value): void { $this->medicaments_en_cours = $value; }

    public function getAllergies() { return $this->allergies; }
    public function setAllergies($value): void { $this->allergies = $value; }

    public function getQuestionsAuMedecin() { return $this->questions_au_medecin; }
    public function setQuestionsAuMedecin($value): void { $this->questions_au_medecin = $value; }

    public function getRemarques() { return $this->remarques; }
    public function setRemarques($value): void { $this->remarques = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
