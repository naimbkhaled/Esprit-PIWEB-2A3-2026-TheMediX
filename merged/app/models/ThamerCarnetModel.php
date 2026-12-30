<?php
class ThamerCarnetModel {
    private $id, $patientId, $groupe, $allergies;
    public function __construct($id = null, $patientId = 0, $groupe = '', $allergies = '') {
        $this->id = $id; $this->patientId = $patientId; $this->groupe = $groupe; $this->allergies = $allergies;
    }
    public function getId() { return $this->id; }               public function setId($v) { $this->id = $v; }
    public function getPatientId() { return $this->patientId; } public function setPatientId($v) { $this->patientId = $v; }
    public function getGroupe() { return $this->groupe; }       public function setGroupe($v) { $this->groupe = $v; }
    public function getAllergies() { return $this->allergies; } public function setAllergies($v) { $this->allergies = $v; }
}
