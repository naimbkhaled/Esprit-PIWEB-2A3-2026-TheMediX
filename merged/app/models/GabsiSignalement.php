<?php
// =============================================================================
// MODÈLE Signalement : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class GabsiSignalement
{
    private $id;
    private $typeCible;
    private $idCible;
    private $extraitCible;
    private $idPublication;
    private $idGroupe;
    private $nomGroupe;
    private $titrePublication;
    private $idSignaleur;
    private $nomSignaleur;
    private $nomAuteurCible;
    private $motif;
    private $statut;
    private $statutCible;
    private $dateSignalement;

    public function __construct(
        $id = null,
        $typeCible = null,
        $idCible = null,
        $extraitCible = null,
        $idPublication = null,
        $idGroupe = null,
        $nomGroupe = null,
        $titrePublication = null,
        $idSignaleur = null,
        $nomSignaleur = null,
        $nomAuteurCible = null,
        $motif = null,
        $statut = null,
        $statutCible = null,
        $dateSignalement = null
    ) {
        $this->id = $id;
        $this->typeCible = $typeCible;
        $this->idCible = $idCible;
        $this->extraitCible = $extraitCible;
        $this->idPublication = $idPublication;
        $this->idGroupe = $idGroupe;
        $this->nomGroupe = $nomGroupe;
        $this->titrePublication = $titrePublication;
        $this->idSignaleur = $idSignaleur;
        $this->nomSignaleur = $nomSignaleur;
        $this->nomAuteurCible = $nomAuteurCible;
        $this->motif = $motif;
        $this->statut = $statut;
        $this->statutCible = $statutCible;
        $this->dateSignalement = $dateSignalement;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getTypeCible() { return $this->typeCible; }
    public function setTypeCible($typeCible) { $this->typeCible = $typeCible; }

    public function getIdCible() { return $this->idCible; }
    public function setIdCible($idCible) { $this->idCible = $idCible; }

    public function getExtraitCible() { return $this->extraitCible; }
    public function setExtraitCible($extraitCible) { $this->extraitCible = $extraitCible; }

    public function getIdPublication() { return $this->idPublication; }
    public function setIdPublication($idPublication) { $this->idPublication = $idPublication; }

    public function getIdGroupe() { return $this->idGroupe; }
    public function setIdGroupe($idGroupe) { $this->idGroupe = $idGroupe; }

    public function getNomGroupe() { return $this->nomGroupe; }
    public function setNomGroupe($nomGroupe) { $this->nomGroupe = $nomGroupe; }

    public function getTitrePublication() { return $this->titrePublication; }
    public function setTitrePublication($titrePublication) { $this->titrePublication = $titrePublication; }

    public function getIdSignaleur() { return $this->idSignaleur; }
    public function setIdSignaleur($idSignaleur) { $this->idSignaleur = $idSignaleur; }

    public function getNomSignaleur() { return $this->nomSignaleur; }
    public function setNomSignaleur($nomSignaleur) { $this->nomSignaleur = $nomSignaleur; }

    public function getNomAuteurCible() { return $this->nomAuteurCible; }
    public function setNomAuteurCible($nomAuteurCible) { $this->nomAuteurCible = $nomAuteurCible; }

    public function getMotif() { return $this->motif; }
    public function setMotif($motif) { $this->motif = $motif; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }

    public function getStatutCible() { return $this->statutCible; }
    public function setStatutCible($statutCible) { $this->statutCible = $statutCible; }

    public function getDateSignalement() { return $this->dateSignalement; }
    public function setDateSignalement($dateSignalement) { $this->dateSignalement = $dateSignalement; }
}
