<?php

class AbdoArticleModel extends AbdoModel
{
    private $titre = null;
    private $category_id = null;
    private $doctor_id = null;
    private $date_publication = null;
    private $source = null;
    private $image = null;
    private $chapeau = null;
    private $contenu = null;
    private $statut = null;
    private $votes = null;
    private $created_at = null;
    private $reviewed_at = null;

    public function __construct($id = null, $titre = null, $category_id = null, $doctor_id = null, $date_publication = null, $source = null, $image = null, $chapeau = null, $contenu = null, $statut = null, $votes = null, $created_at = null, $reviewed_at = null) {
        $this->setId($id);
        $this->setTitre($titre);
        $this->setCategoryId($category_id);
        $this->setDoctorId($doctor_id);
        $this->setDatePublication($date_publication);
        $this->setSource($source);
        $this->setImage($image);
        $this->setChapeau($chapeau);
        $this->setContenu($contenu);
        $this->setStatut($statut);
        $this->setVotes($votes);
        $this->setCreatedAt($created_at);
        $this->setReviewedAt($reviewed_at);
    }

    public function getId() { return $this->id; }
    public function setId($value): void { $this->id = $value; }

    public function getTitre() { return $this->titre; }
    public function setTitre($value): void { $this->titre = $value; }

    public function getCategoryId() { return $this->category_id; }
    public function setCategoryId($value): void { $this->category_id = $value; }

    public function getDoctorId() { return $this->doctor_id; }
    public function setDoctorId($value): void { $this->doctor_id = $value; }

    public function getDatePublication() { return $this->date_publication; }
    public function setDatePublication($value): void { $this->date_publication = $value; }

    public function getSource() { return $this->source; }
    public function setSource($value): void { $this->source = $value; }

    public function getImage() { return $this->image; }
    public function setImage($value): void { $this->image = $value; }

    public function getChapeau() { return $this->chapeau; }
    public function setChapeau($value): void { $this->chapeau = $value; }

    public function getContenu() { return $this->contenu; }
    public function setContenu($value): void { $this->contenu = $value; }

    public function getStatut() { return $this->statut; }
    public function setStatut($value): void { $this->statut = $value; }

    public function getVotes() { return $this->votes; }
    public function setVotes($value): void { $this->votes = $value; }

    public function getCreatedAt() { return $this->created_at; }
    public function setCreatedAt($value): void { $this->created_at = $value; }

    public function getReviewedAt() { return $this->reviewed_at; }
    public function setReviewedAt($value): void { $this->reviewed_at = $value; }

}
