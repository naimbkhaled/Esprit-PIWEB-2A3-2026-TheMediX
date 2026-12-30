<?php

class MezenRendezVousModel extends MezenModel
{
    private $patient_id = null;
    private $medecin_id = null;
    private $date_heure = null;
    private $motif = null;
    private $mode_consultation = null;
    private $email_meet = null;
    private $lien_meet = null;
    private $statut = null;
    private $motif_refus = null;
    private $created_at = null;

    public function __construct($id = null, $patient_id = null, $medecin_id = null, $date_heure = null, $motif = null, $statut = null, $motif_refus = null, $created_at = null, $mode_consultation = 'presentiel', $email_meet = null, $lien_meet = null) {
        $this->setId($id);
        $this->setPatientId($patient_id);
        $this->setMedecinId($medecin_id);
        $this->setDateHeure($date_heure);
        $this->setMotif($motif);
        $this->setModeConsultation($mode_consultation);
        $this->setEmailMeet($email_meet);
        $this->setLienMeet($lien_meet);
        $this->setStatut($statut);
        $this->setMotifRefus($motif_refus);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getPatientId() { return $this->patient_id; }
    public function setPatientId($value): void { $this->patient_id = $value; }

    public function getMedecinId() { return $this->medecin_id; }
    public function setMedecinId($value): void { $this->medecin_id = $value; }

    public function getDateHeure() { return $this->date_heure; }
    public function setDateHeure($value): void { $this->date_heure = $value; }

    public function getMotif() { return $this->motif; }
    public function setMotif($value): void { $this->motif = $value; }

    public function getModeConsultation() { return $this->mode_consultation; }
    public function setModeConsultation($value): void { $this->mode_consultation = $value; }

    public function getEmailMeet() { return $this->email_meet; }
    public function setEmailMeet($value): void { $this->email_meet = $value; }

    public function getLienMeet() { return $this->lien_meet; }
    public function setLienMeet($value): void { $this->lien_meet = $value; }

    public function getStatut() { return $this->statut; }
    public function setStatut($value): void { $this->statut = $value; }

    public function getMotifRefus() { return $this->motif_refus; }
    public function setMotifRefus($value): void { $this->motif_refus = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
