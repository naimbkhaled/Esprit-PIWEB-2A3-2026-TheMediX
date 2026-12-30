<?php
// =============================================================================
// MODÈLE Invitation : attributs, constructeur, getters et setters uniquement
// (Aucune logique métier, aucun SQL)
// =============================================================================
class GabsiInvitation
{
    private $id;
    private $idGroupe;
    private $nomGroupe;
    private $idInvite;
    private $nomInvite;
    private $idInviteur;
    private $nomInviteur;
    private $statut;
    private $dateInvitation;

    public function __construct(
        $id = null,
        $idGroupe = null,
        $nomGroupe = null,
        $idInvite = null,
        $nomInvite = null,
        $idInviteur = null,
        $nomInviteur = null,
        $statut = null,
        $dateInvitation = null
    ) {
        $this->id = $id;
        $this->idGroupe = $idGroupe;
        $this->nomGroupe = $nomGroupe;
        $this->idInvite = $idInvite;
        $this->nomInvite = $nomInvite;
        $this->idInviteur = $idInviteur;
        $this->nomInviteur = $nomInviteur;
        $this->statut = $statut;
        $this->dateInvitation = $dateInvitation;
    }

    public function getId() { return $this->id; }
    public function setId($id) { $this->id = $id; }

    public function getIdGroupe() { return $this->idGroupe; }
    public function setIdGroupe($idGroupe) { $this->idGroupe = $idGroupe; }

    public function getNomGroupe() { return $this->nomGroupe; }
    public function setNomGroupe($nomGroupe) { $this->nomGroupe = $nomGroupe; }

    public function getIdInvite() { return $this->idInvite; }
    public function setIdInvite($idInvite) { $this->idInvite = $idInvite; }

    public function getNomInvite() { return $this->nomInvite; }
    public function setNomInvite($nomInvite) { $this->nomInvite = $nomInvite; }

    public function getIdInviteur() { return $this->idInviteur; }
    public function setIdInviteur($idInviteur) { $this->idInviteur = $idInviteur; }

    public function getNomInviteur() { return $this->nomInviteur; }
    public function setNomInviteur($nomInviteur) { $this->nomInviteur = $nomInviteur; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }

    public function getDateInvitation() { return $this->dateInvitation; }
    public function setDateInvitation($dateInvitation) { $this->dateInvitation = $dateInvitation; }
}
