<?php
// =============================================================================
// MODÈLE Groupe : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class GabsiGroupe
{
    private $id;
    private $nom;
    private $description;
    private $regles;
    private $logo;
    private $statut;
    private $motifRejet;
    private $dateCreation;
    private $idCreateur;
    private $nomCreateur;
    private $nbMembres;
    private $estMembre;
    private $statutAdhesion;
    private $estCreateur;
    private $nbPublications;
    private $nbCommentaires;

    public function __construct(
        $id = null,
        $nom = null,
        $description = null,
        $regles = null,
        $logo = null,
        $statut = null,
        $motifRejet = null,
        $dateCreation = null,
        $idCreateur = null,
        $nomCreateur = null,
        $nbMembres = 0,
        $estMembre = false,
        $statutAdhesion = null,
        $estCreateur = false,
        $nbPublications = 0,
        $nbCommentaires = 0
    ) {
        $this->id = $id;
        $this->nom = $nom;
        $this->description = $description;
        $this->regles = $regles;
        $this->logo = $logo;
        $this->statut = $statut;
        $this->motifRejet = $motifRejet;
        $this->dateCreation = $dateCreation;
        $this->idCreateur = $idCreateur;
        $this->nomCreateur = $nomCreateur;
        $this->nbMembres = $nbMembres;
        $this->estMembre = $estMembre;
        $this->statutAdhesion = $statutAdhesion;
        $this->estCreateur = $estCreateur;
        $this->nbPublications = $nbPublications;
        $this->nbCommentaires = $nbCommentaires;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getNom() { return $this->nom; }
    public function setNom($nom) { $this->nom = $nom; }

    public function getDescription() { return $this->description; }
    public function setDescription($description) { $this->description = $description; }

    public function getRegles() { return $this->regles; }
    public function setRegles($regles) { $this->regles = $regles; }

    public function getLogo() { return $this->logo; }
    public function setLogo($logo) { $this->logo = $logo; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }

    public function getMotifRejet() { return $this->motifRejet; }
    public function setMotifRejet($motifRejet) { $this->motifRejet = $motifRejet; }

    public function getDateCreation() { return $this->dateCreation; }
    public function setDateCreation($dateCreation) { $this->dateCreation = $dateCreation; }

    public function getIdCreateur() { return $this->idCreateur; }
    public function setIdCreateur($idCreateur) { $this->idCreateur = $idCreateur; }

    public function getNomCreateur() { return $this->nomCreateur; }
    public function setNomCreateur($nomCreateur) { $this->nomCreateur = $nomCreateur; }

    public function getNbMembres() { return (int)$this->nbMembres; }
    public function setNbMembres($nbMembres) { $this->nbMembres = $nbMembres; }

    public function getEstMembre() { return (bool)$this->estMembre; }
    public function setEstMembre($estMembre) { $this->estMembre = $estMembre; }

    public function getStatutAdhesion() { return $this->statutAdhesion; }
    public function setStatutAdhesion($statutAdhesion) { $this->statutAdhesion = $statutAdhesion; }

    public function getEstCreateur() { return (bool)$this->estCreateur; }
    public function setEstCreateur($estCreateur) { $this->estCreateur = $estCreateur; }

    public function getNbPublications() { return (int)$this->nbPublications; }
    public function setNbPublications($nbPublications) { $this->nbPublications = $nbPublications; }

    public function getNbCommentaires() { return (int)$this->nbCommentaires; }
    public function setNbCommentaires($nbCommentaires) { $this->nbCommentaires = $nbCommentaires; }
}
