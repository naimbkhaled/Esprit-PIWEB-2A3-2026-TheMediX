<?php
// =============================================================================
// MODÈLE Commentaire : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class GabsiCommentaire
{
    private $id;
    private $contenu;
    private $dateCommentaire;
    private $idPublication;
    private $titrePublication;
    private $nomGroupe;
    private $idUtilisateur;
    private $nomAuteur;
    private $idParent;
    private $statut;
    private $nbLikes;
    private $estLike;
    private $reponses;

    public function __construct(
        $id = null,
        $contenu = null,
        $dateCommentaire = null,
        $idPublication = null,
        $idUtilisateur = null,
        $nomAuteur = null,
        $idParent = null,
        $statut = null,
        $nbLikes = 0,
        $estLike = false,
        $reponses = [],
        $titrePublication = null,
        $nomGroupe = null
    ) {
        $this->id = $id;
        $this->contenu = $contenu;
        $this->dateCommentaire = $dateCommentaire;
        $this->idPublication = $idPublication;
        $this->idUtilisateur = $idUtilisateur;
        $this->nomAuteur = $nomAuteur;
        $this->idParent = $idParent;
        $this->statut = $statut;
        $this->nbLikes = $nbLikes;
        $this->estLike = $estLike;
        $this->reponses = $reponses;
        $this->titrePublication = $titrePublication;
        $this->nomGroupe = $nomGroupe;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getContenu() { return $this->contenu; }
    public function setContenu($contenu) { $this->contenu = $contenu; }

    public function getDateCommentaire() { return $this->dateCommentaire; }
    public function setDateCommentaire($dateCommentaire) { $this->dateCommentaire = $dateCommentaire; }

    public function getIdPublication() { return $this->idPublication; }
    public function setIdPublication($idPublication) { $this->idPublication = $idPublication; }

    public function getTitrePublication() { return $this->titrePublication; }
    public function setTitrePublication($titrePublication) { $this->titrePublication = $titrePublication; }

    public function getNomGroupe() { return $this->nomGroupe; }
    public function setNomGroupe($nomGroupe) { $this->nomGroupe = $nomGroupe; }

    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function setIdUtilisateur($idUtilisateur) { $this->idUtilisateur = $idUtilisateur; }

    public function getNomAuteur() { return $this->nomAuteur; }
    public function setNomAuteur($nomAuteur) { $this->nomAuteur = $nomAuteur; }

    public function getIdParent() { return $this->idParent; }
    public function setIdParent($idParent) { $this->idParent = $idParent; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }

    public function getNbLikes() { return (int)$this->nbLikes; }
    public function setNbLikes($nbLikes) { $this->nbLikes = $nbLikes; }

    public function getEstLike() { return (bool)$this->estLike; }
    public function setEstLike($estLike) { $this->estLike = $estLike; }

    public function getReponses() { return (array)$this->reponses; }
    public function setReponses($reponses) { $this->reponses = $reponses; }
}
