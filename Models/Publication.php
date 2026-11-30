<?php
// =============================================================================
// MODÈLE Publication : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class Publication
{
    private $id;
    private $titre;
    private $contenu;
    private $categorie;
    private $typePublication;
    private $statut;
    private $datePublication;
    private $idUtilisateur;
    private $nomAuteur;
    private $idGroupe;
    private $nomGroupe;
    private $nbLikes;
    private $nbCommentaires;
    private $estLike;

    public function __construct(
        $id = null,
        $titre = null,
        $contenu = null,
        $categorie = null,
        $typePublication = null,
        $statut = null,
        $datePublication = null,
        $idUtilisateur = null,
        $nomAuteur = null,
        $idGroupe = null,
        $nomGroupe = null,
        $nbLikes = 0,
        $nbCommentaires = 0,
        $estLike = false
    ) {
        $this->id = $id;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->categorie = $categorie;
        $this->typePublication = $typePublication;
        $this->statut = $statut;
        $this->datePublication = $datePublication;
        $this->idUtilisateur = $idUtilisateur;
        $this->nomAuteur = $nomAuteur;
        $this->idGroupe = $idGroupe;
        $this->nomGroupe = $nomGroupe;
        $this->nbLikes = $nbLikes;
        $this->nbCommentaires = $nbCommentaires;
        $this->estLike = $estLike;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getTitre() { return $this->titre; }
    public function setTitre($titre) { $this->titre = $titre; }

    public function getContenu() { return $this->contenu; }
    public function setContenu($contenu) { $this->contenu = $contenu; }

    public function getCategorie() { return $this->categorie; }
    public function setCategorie($categorie) { $this->categorie = $categorie; }

    public function getTypePublication() { return $this->typePublication; }
    public function setTypePublication($typePublication) { $this->typePublication = $typePublication; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }

    public function getDatePublication() { return $this->datePublication; }
    public function setDatePublication($datePublication) { $this->datePublication = $datePublication; }

    public function getIdUtilisateur() { return $this->idUtilisateur; }
    public function setIdUtilisateur($idUtilisateur) { $this->idUtilisateur = $idUtilisateur; }

    public function getNomAuteur() { return $this->nomAuteur; }
    public function setNomAuteur($nomAuteur) { $this->nomAuteur = $nomAuteur; }

    public function getIdGroupe() { return $this->idGroupe; }
    public function setIdGroupe($idGroupe) { $this->idGroupe = $idGroupe; }

    public function getNomGroupe() { return $this->nomGroupe; }
    public function setNomGroupe($nomGroupe) { $this->nomGroupe = $nomGroupe; }

    public function getNbLikes() { return (int)$this->nbLikes; }
    public function setNbLikes($nbLikes) { $this->nbLikes = $nbLikes; }

    public function getNbCommentaires() { return (int)$this->nbCommentaires; }
    public function setNbCommentaires($nbCommentaires) { $this->nbCommentaires = $nbCommentaires; }

    public function getEstLike() { return (bool)$this->estLike; }
    public function setEstLike($estLike) { $this->estLike = $estLike; }
}
