<?php
// =============================================================================
// MODÈLE DemandeAdhesion : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class GabsiDemandeAdhesion
{
    private $idUser;
    private $nomUser;
    private $emailUser;
    private $idGroupe;
    private $nomGroupe;
    private $statut;
    private $dateDemande;

    public function __construct(
        $idUser = null,
        $nomUser = null,
        $emailUser = null,
        $idGroupe = null,
        $nomGroupe = null,
        $statut = null,
        $dateDemande = null
    ) {
        $this->idUser = $idUser;
        $this->nomUser = $nomUser;
        $this->emailUser = $emailUser;
        $this->idGroupe = $idGroupe;
        $this->nomGroupe = $nomGroupe;
        $this->statut = $statut;
        $this->dateDemande = $dateDemande;
    }

    public function getIdUser() { return $this->idUser; }
    public function setIdUser($idUser) { $this->idUser = $idUser; }

    public function getNomUser() { return $this->nomUser; }
    public function setNomUser($nomUser) { $this->nomUser = $nomUser; }

    public function getEmailUser() { return $this->emailUser; }
    public function setEmailUser($emailUser) { $this->emailUser = $emailUser; }

    public function getIdGroupe() { return $this->idGroupe; }
    public function setIdGroupe($idGroupe) { $this->idGroupe = $idGroupe; }

    public function getNomGroupe() { return $this->nomGroupe; }
    public function setNomGroupe($nomGroupe) { $this->nomGroupe = $nomGroupe; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }

    public function getDateDemande() { return $this->dateDemande; }
    public function setDateDemande($dateDemande) { $this->dateDemande = $dateDemande; }
}
