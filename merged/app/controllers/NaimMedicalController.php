<?php
require_once ROOT . '/app/config/NaimDatabase.php';
require_once ROOT . '/app/models/NaimDossierMedicalModel.php';
require_once ROOT . '/app/models/NaimAntecedentMedicalModel.php';

class NaimMedicalController
{
    private PDO $db;
    private NaimAuthController $auth;

    public function __construct(NaimAuthController $auth)
    {
        $this->db   = NaimDatabase::getConnexion();
        $this->auth = $auth;
    }

    // ============================ DOSSIER ============================
    public function findDossierByUser(int $userId): ?NaimDossierMedicalModel
    {
        $stmt = $this->db->prepare('SELECT * FROM dossier_medical WHERE user_id = :u LIMIT 1');
        $stmt->execute(['u' => $userId]);
        $row = $stmt->fetch();
        return $row ? NaimDossierMedicalModel::fromArray($row) : null;
    }

public function saveDossier(int $userId, array $post): array
{
    if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
        return ["Jeton de sécurité invalide. Veuillez réessayer."];
    }

    $f = fn(string $k) => trim((string) ($post[$k] ?? ''));
    $groupe = $f('groupe_sanguin');
    $taille = $f('taille_cm');
    $poids  = $f('poids_kg');
    $dn     = $f('date_naissance');
    $sexe   = $f('sexe');
    $tel    = $f('telephone');
    $telU   = $f('contact_urgence_tel');
    $phoneRx = '/^[0-9+\s().-]{6,20}$/';
    $errors = [];

    if ($groupe !== '' && !in_array($groupe, NaimDossierMedicalModel::BLOOD_GROUPS, true)) {
        $errors[] = "Groupe sanguin invalide.";
    }
    if ($taille !== '' && (!ctype_digit($taille) || (int) $taille < 30 || (int) $taille > 250)) {
        $errors[] = "La taille doit être comprise entre 30 et 250 cm.";
    }
    if ($poids !== '' && (!preg_match('/^\d+(\.\d+)?$/', $poids) || (float) $poids < 1 || (float) $poids > 500)) {
        $errors[] = "Le poids doit être compris entre 1 et 500 kg.";
    }
    if ($dn !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $dn);
        if (!$d || $d->format('Y-m-d') !== $dn) {
            $errors[] = "Date de naissance invalide.";
        } elseif ($d > new DateTime('today') || $d < new DateTime('1900-01-01')) {
            $errors[] = "La date de naissance est hors limites.";
        }
    }
    if ($sexe !== '' && !in_array($sexe, ['M', 'F'], true)) {
        $errors[] = "Sexe invalide.";
    }
    if ($tel !== '' && (!preg_match($phoneRx, $tel) || strlen(preg_replace('/\D/', '', $tel)) < 6)) {
        $errors[] = "Numéro de téléphone invalide.";
    }
    if ($telU !== '' && (!preg_match($phoneRx, $telU) || strlen(preg_replace('/\D/', '', $telU)) < 6)) {
        $errors[] = "Numéro de téléphone d'urgence invalide.";
    }
    if ($f('numero_assurance') !== '' && !preg_match('/^[A-Za-z0-9\- ]{1,50}$/', $f('numero_assurance'))) {
        $errors[] = "Numéro d'assurance invalide.";
    }
    $fieldLabels = [
        'profession'           => 'Profession',
        'medecin_traitant'     => 'Médecin traitant',
        'contact_urgence_nom'  => "Nom du contact d'urgence",
        'allergies'            => 'Allergies',
        'traitements_en_cours' => 'Traitements en cours',
    ];
    foreach (['profession' => 100, 'medecin_traitant' => 100, 'contact_urgence_nom' => 100,
              'allergies' => 2000, 'traitements_en_cours' => 2000] as $field => $max) {
        if (mb_strlen($f($field)) > $max) {
            $label = $fieldLabels[$field] ?? $field;
            $errors[] = "Le champ « $label » est trop long ($max caractères maximum).";
        }
    }
    if (!empty($errors)) {
        return $errors;
    }

    $n = fn(string $v) => $v === '' ? null : $v;
    $params = [
        'g'  => $n($groupe),
        't'  => $taille === '' ? null : (int) $taille,
        'p'  => $poids === '' ? null : (float) $poids,
        'a'  => $n($f('allergies')),
        'm'  => $n($f('medecin_traitant')),
        'dn' => $n($dn),
        'sx' => $n($sexe),
        'tl' => $n($tel),
        'pr' => $n($f('profession')),
        'cn' => $n($f('contact_urgence_nom')),
        'ct' => $n($telU),
        'tr' => $n($f('traitements_en_cours')),
        'na' => $n($f('numero_assurance')),
        'u'  => $userId,
    ];

    if ($this->findDossierByUser($userId)) {
        $sql = 'UPDATE dossier_medical SET
                  groupe_sanguin = :g, taille_cm = :t, poids_kg = :p, allergies = :a,
                  medecin_traitant = :m, date_naissance = :dn, sexe = :sx, telephone = :tl,
                  profession = :pr, contact_urgence_nom = :cn, contact_urgence_tel = :ct,
                  traitements_en_cours = :tr, numero_assurance = :na
                WHERE user_id = :u';
    } else {
        $sql = 'INSERT INTO dossier_medical
                  (user_id, groupe_sanguin, taille_cm, poids_kg, allergies, medecin_traitant,
                   date_naissance, sexe, telephone, profession, contact_urgence_nom,
                   contact_urgence_tel, traitements_en_cours, numero_assurance)
                VALUES (:u, :g, :t, :p, :a, :m, :dn, :sx, :tl, :pr, :cn, :ct, :tr, :na)';
    }
    $this->db->prepare($sql)->execute($params);
    return [];
}

    // ============================ ANTECEDENTS ============================
    /** @return NaimAntecedentMedicalModel[] */
    public function getAntecedents(int $dossierId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM antecedent_medical WHERE dossier_id = :d
             ORDER BY date_evenement DESC, id DESC'
        );
        $stmt->execute(['d' => $dossierId]);
        return array_map(fn(array $r) => NaimAntecedentMedicalModel::fromArray($r), $stmt->fetchAll());
    }

    /** The dossier_id condition prevents reading another patient's antecedent */
    public function findAntecedent(int $id, int $dossierId): ?NaimAntecedentMedicalModel
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM antecedent_medical WHERE id = :id AND dossier_id = :d LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'd' => $dossierId]);
        $row = $stmt->fetch();
        return $row ? NaimAntecedentMedicalModel::fromArray($row) : null;
    }

    /** Adds (id = 0) or updates (id > 0) an antecedent */
    public function saveAntecedent(int $dossierId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $errors = [];
        $id    = (int) ($post['id'] ?? 0);
        $type  = trim($post['type'] ?? '');
        $titre = trim($post['titre'] ?? '');
        $desc  = trim($post['description'] ?? '');
        $date  = trim($post['date_evenement'] ?? '');

        if (!array_key_exists($type, NaimAntecedentMedicalModel::TYPES)) {
            $errors[] = "Type invalide.";
        }
        if ($titre === '' || mb_strlen($titre) > 150) {
            $errors[] = "Le titre est obligatoire (150 caractères maximum).";
        }
        if (mb_strlen($desc) > 2000) {
            $errors[] = "La description est trop longue (2000 caractères maximum).";
        }
        if ($date !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date) {
                $errors[] = "Date invalide.";
            } elseif ($d > new DateTime('today')) {
                $errors[] = "La date ne peut pas être dans le futur.";
            }
        }
        if (!empty($errors)) {
            return $errors;
        }

        $params = [
            'type'  => $type,
            'titre' => $titre,
            'desc'  => $desc === '' ? null : $desc,
            'date'  => $date === '' ? null : $date,
            'd'     => $dossierId,
        ];

        if ($id > 0) {
            if (!$this->findAntecedent($id, $dossierId)) {
                return ["Antécédent introuvable."];
            }
            $params['id'] = $id;
            $sql = 'UPDATE antecedent_medical
                    SET type = :type, titre = :titre, description = :desc, date_evenement = :date
                    WHERE id = :id AND dossier_id = :d';
        } else {
            $sql = 'INSERT INTO antecedent_medical (dossier_id, type, titre, description, date_evenement)
                    VALUES (:d, :type, :titre, :desc, :date)';
        }
        $this->db->prepare($sql)->execute($params);
        return [];
    }

    public function deleteAntecedent(int $dossierId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }
        $stmt = $this->db->prepare('DELETE FROM antecedent_medical WHERE id = :id AND dossier_id = :d');
        $stmt->execute(['id' => (int) ($post['id'] ?? 0), 'd' => $dossierId]);
        return $stmt->rowCount() === 1 ? [] : ["Antécédent introuvable."];
    }
    /** Consultation notes of a dossier, with the doctor's name */
public function getConsultations(int $dossierId): array
{
    $stmt = $this->db->prepare(
        'SELECT c.*, u.username AS doctor_name
         FROM consultation_note c JOIN users u ON u.id = c.doctor_id
         WHERE c.dossier_id = :d ORDER BY c.created_at DESC, c.id DESC'
    );
    $stmt->execute(['d' => $dossierId]);
    return $stmt->fetchAll();
}
}