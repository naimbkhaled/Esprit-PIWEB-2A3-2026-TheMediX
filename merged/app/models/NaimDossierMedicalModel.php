<?php
class NaimDossierMedicalModel
{
    public const BLOOD_GROUPS = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];

    private int $id = 0;
    private int $userId = 0;
    private string $groupeSanguin = '';
    private ?int $tailleCm = null;
    private ?float $poidsKg = null;
    private string $allergies = '';
    private string $medecinTraitant = '';
    private string $createdAt = '';
    private string $dateNaissance = '';
private string $sexe = '';
private string $telephone = '';
private string $profession = '';
private string $contactUrgenceNom = '';
private string $contactUrgenceTel = '';
private string $traitementsEnCours = '';
private string $numeroAssurance = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getGroupeSanguin(): string { return $this->groupeSanguin; }
    public function getTailleCm(): ?int { return $this->tailleCm; }
    public function getPoidsKg(): ?float { return $this->poidsKg; }
    public function getAllergies(): string { return $this->allergies; }
    public function getMedecinTraitant(): string { return $this->medecinTraitant; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUserId(int $v): void { $this->userId = $v; }
    public function setGroupeSanguin(string $v): void { $this->groupeSanguin = $v; }
    public function setTailleCm(?int $v): void { $this->tailleCm = $v; }
    public function setPoidsKg(?float $v): void { $this->poidsKg = $v; }
    public function setAllergies(string $v): void { $this->allergies = $v; }
    public function setMedecinTraitant(string $v): void { $this->medecinTraitant = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }
    public function getDateNaissance(): string { return $this->dateNaissance; }
public function getSexe(): string { return $this->sexe; }
public function getTelephone(): string { return $this->telephone; }
public function getProfession(): string { return $this->profession; }
public function getContactUrgenceNom(): string { return $this->contactUrgenceNom; }
public function getContactUrgenceTel(): string { return $this->contactUrgenceTel; }
public function getTraitementsEnCours(): string { return $this->traitementsEnCours; }
public function getNumeroAssurance(): string { return $this->numeroAssurance; }

public function setDateNaissance(string $v): void { $this->dateNaissance = $v; }
public function setSexe(string $v): void { $this->sexe = $v; }
public function setTelephone(string $v): void { $this->telephone = $v; }
public function setProfession(string $v): void { $this->profession = $v; }
public function setContactUrgenceNom(string $v): void { $this->contactUrgenceNom = $v; }
public function setContactUrgenceTel(string $v): void { $this->contactUrgenceTel = $v; }
public function setTraitementsEnCours(string $v): void { $this->traitementsEnCours = $v; }
public function setNumeroAssurance(string $v): void { $this->numeroAssurance = $v; }

    public static function fromArray(array $row): self
    {
        $d = new self();
        $d->setId((int) ($row['id'] ?? 0));
        $d->setUserId((int) ($row['user_id'] ?? 0));
        $d->setGroupeSanguin((string) ($row['groupe_sanguin'] ?? ''));
        $d->setTailleCm(isset($row['taille_cm']) ? (int) $row['taille_cm'] : null);
        $d->setPoidsKg(isset($row['poids_kg']) ? (float) $row['poids_kg'] : null);
        $d->setAllergies((string) ($row['allergies'] ?? ''));
        $d->setMedecinTraitant((string) ($row['medecin_traitant'] ?? ''));
        $d->setCreatedAt((string) ($row['created_at'] ?? ''));
        $d->setDateNaissance((string) ($row['date_naissance'] ?? ''));
$d->setSexe((string) ($row['sexe'] ?? ''));
$d->setTelephone((string) ($row['telephone'] ?? ''));
$d->setProfession((string) ($row['profession'] ?? ''));
$d->setContactUrgenceNom((string) ($row['contact_urgence_nom'] ?? ''));
$d->setContactUrgenceTel((string) ($row['contact_urgence_tel'] ?? ''));
$d->setTraitementsEnCours((string) ($row['traitements_en_cours'] ?? ''));
$d->setNumeroAssurance((string) ($row['numero_assurance'] ?? ''));
        return $d;
    }
}