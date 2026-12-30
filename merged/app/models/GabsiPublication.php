<?php
// =============================================================================
// MODÈLE Publication : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class GabsiPublication
{
    private $id;
    private $titre;
    private $contenu;
    private $categorie;
    private $typePublication;
    private $imagePath;
    private $fichierPath;
    private $fichierNom;
    private $lienExterne;
    private $statut;
    private $datePublication;
    private $idUtilisateur;
    private $nomAuteur;
    private $idGroupe;
    private $nomGroupe;
    private $nbLikes;
    private $nbDislikes;
    private $nbCommentaires;
    private $userReaction;

    public function __construct(
        $id = null,
        $titre = null,
        $contenu = null,
        $categorie = null,
        $typePublication = null,
        $imagePath = null,
        $fichierPath = null,
        $fichierNom = null,
        $lienExterne = null,
        $statut = null,
        $datePublication = null,
        $idUtilisateur = null,
        $nomAuteur = null,
        $idGroupe = null,
        $nomGroupe = null,
        $nbLikes = 0,
        $nbDislikes = 0,
        $nbCommentaires = 0,
        $userReaction = null
    ) {
        $this->id = $id;
        $this->titre = $titre;
        $this->contenu = $contenu;
        $this->categorie = $categorie;
        $this->typePublication = $typePublication;
        $this->imagePath = $imagePath;
        $this->fichierPath = $fichierPath;
        $this->fichierNom = $fichierNom;
        $this->lienExterne = $lienExterne;
        $this->statut = $statut;
        $this->datePublication = $datePublication;
        $this->idUtilisateur = $idUtilisateur;
        $this->nomAuteur = $nomAuteur;
        $this->idGroupe = $idGroupe;
        $this->nomGroupe = $nomGroupe;
        $this->nbLikes = $nbLikes;
        $this->nbDislikes = $nbDislikes;
        $this->nbCommentaires = $nbCommentaires;
        $this->userReaction = $userReaction;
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

    public function getImagePath() { return $this->imagePath; }
    public function setImagePath($imagePath) { $this->imagePath = $imagePath; }

    public function getFichierPath() { return $this->fichierPath; }
    public function setFichierPath($fichierPath) { $this->fichierPath = $fichierPath; }

    public function getFichierNom() { return $this->fichierNom; }
    public function setFichierNom($fichierNom) { $this->fichierNom = $fichierNom; }

    public function getLienExterne() { return $this->lienExterne; }
    public function setLienExterne($lienExterne) { $this->lienExterne = $lienExterne; }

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

    public function getNbDislikes() { return (int)$this->nbDislikes; }
    public function setNbDislikes($nbDislikes) { $this->nbDislikes = $nbDislikes; }

    public function getNbCommentaires() { return (int)$this->nbCommentaires; }
    public function setNbCommentaires($nbCommentaires) { $this->nbCommentaires = $nbCommentaires; }

    public function getUserReaction() { return $this->userReaction; }
    public function setUserReaction($userReaction) { $this->userReaction = $userReaction; }

    public function getEstLike() { return $this->userReaction === 'like'; }
    public function getEstDislike() { return $this->userReaction === 'dislike'; }
}
