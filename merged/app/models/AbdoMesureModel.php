<?php

class AbdoMesureModel extends AbdoModel
{
    private $valeur = null;
    private $unite = null;
    private $horodatage = null;
    private $source = null;

    public function __construct($id = null, $valeur = null, $unite = null, $horodatage = null, $source = null) {
        $this->setId($id);
        $this->setValeur($valeur);
        $this->setUnite($unite);
        $this->setHorodatage($horodatage);
        $this->setSource($source);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getValeur() { return $this->valeur; }
    public function setValeur($value): void { $this->valeur = $value; }

    public function getUnite() { return $this->unite; }
    public function setUnite($value): void { $this->unite = $value; }

    public function getHorodatage() { return $this->horodatage; }
    public function setHorodatage($value): void { $this->horodatage = $value; }

    public function getSource() { return $this->source; }
    public function setSource($value): void { $this->source = $value; }

}
