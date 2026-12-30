<?php

class RamezMesureGlycemiqueModel extends RamezModel
{
    private $carnet_id = null;
    private $valeur = null;
    private $date_mesure = null;
    private $moment = null;
    private $commentaire = null;
    private $created_at = null;

    public function __construct($id = null, $carnet_id = null, $valeur = null, $date_mesure = null, $moment = null, $commentaire = null, $created_at = null) {
        $this->setId($id);
        $this->setCarnetId($carnet_id);
        $this->setValeur($valeur);
        $this->setDateMesure($date_mesure);
        $this->setMoment($moment);
        $this->setCommentaire($commentaire);
        $this->setCreatedAt($created_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getCarnetId() { return $this->carnet_id; }
    public function setCarnetId($value): void { $this->carnet_id = $value; }

    public function getValeur() { return $this->valeur; }
    public function setValeur($value): void { $this->valeur = $value; }

    public function getDateMesure() { return $this->date_mesure; }
    public function setDateMesure($value): void { $this->date_mesure = $value; }

    public function getMoment() { return $this->moment; }
    public function setMoment($value): void { $this->moment = $value; }

    public function getCommentaire() { return $this->commentaire; }
    public function setCommentaire($value): void { $this->commentaire = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

}
