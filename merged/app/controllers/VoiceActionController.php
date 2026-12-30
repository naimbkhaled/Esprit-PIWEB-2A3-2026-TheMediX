<?php

class VoiceActionController
{
    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    public const ANTECEDENT_TYPES = [
        'maladie_chronique' => 'Maladie chronique',
        'chirurgie' => 'Intervention chirurgicale',
        'hospitalisation' => 'Hospitalisation',
        'familial' => 'Antécédent familial',
        'autre' => 'Autre',
    ];
    public const POST_CATEGORIES = ['Diabète', 'Nutrition', 'Sport', 'Bien-être', 'Prévention', 'Autre'];
    public const POST_TYPES = ['question', 'experience', 'conseil'];
    public const DIABETES_TYPES = ['Type 1', 'Type 2', 'Gestationnel'];
    public const RDV_SLOTS = [
        '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
    ];

    private static function db(string $dbName): PDO
    {
        $host = getenv('MERGED_AUTH_DB_HOST') ?: '127.0.0.1';
        $port = getenv('MERGED_AUTH_DB_PORT') ?: '3306';
        $user = getenv('MERGED_AUTH_DB_USER') ?: 'root';
        $pass = getenv('MERGED_AUTH_DB_PASS') ?: '';
        return new PDO("mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public static function getTaskUserId(int $mergedUserId, string $task): ?int
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT task_user_id FROM task_links WHERE user_id = :uid AND task = :task LIMIT 1'
        );
        $stmt->execute(['uid' => $mergedUserId, 'task' => $task]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null && (int) $val > 0) ? (int) $val : null;
    }

    public static function getAllContext(int $mergedUserId, string $role): array
    {
        return [
            'groups' => self::getAccessibleGroups($mergedUserId),
            'posts' => self::getAccessiblePosts($mergedUserId),
            'dossier' => self::getMedicalDossier($mergedUserId),
            'antecedents' => self::getAntecedents($mergedUserId),
            'glycemie_carnets' => self::getGlycemieCarnets($role),
            'doctors' => self::getDoctors(),
            'rdv_slots' => self::RDV_SLOTS,
            'rendez_vous' => self::getRendezVous($mergedUserId, $role),
            'ordonnances' => self::getOrdonnances($mergedUserId, $role),
            'vaccination' => self::getVaccinationCarnet($role),
        ];
    }

    // =========================================================================
    // 1. COMMUNAUTÉ (healthconnect): Groupes, Posts, Commentaires
    // =========================================================================
    public static function getAccessibleGroups(int $mergedUserId): array
    {
        $hcUid = self::getTaskUserId($mergedUserId, 'gabsi_community_and_forum');
        try {
            $db = self::db('healthconnect');
            if ($hcUid) {
                $stmt = $db->prepare(
                    "SELECT g.id, g.nom, g.statut,
                            IF(m.statut = 'accepte', 1, 0) AS est_membre
                     FROM groupe g
                     LEFT JOIN membre_groupe m ON m.id_groupe = g.id AND m.id_user = :uid
                     WHERE g.statut = 'approuve' OR g.id_createur = :uid2
                     ORDER BY est_membre DESC, g.id DESC
                     LIMIT 30"
                );
                $stmt->execute(['uid' => $hcUid, 'uid2' => $hcUid]);
                return $stmt->fetchAll();
            }
            return $db->query("SELECT id, nom, statut, 0 AS est_membre FROM groupe WHERE statut = 'approuve' ORDER BY id DESC LIMIT 20")->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getAccessiblePosts(int $mergedUserId): array
    {
        $hcUid = self::getTaskUserId($mergedUserId, 'gabsi_community_and_forum');
        try {
            $db = self::db('healthconnect');
            if ($hcUid) {
                $stmt = $db->prepare(
                    "SELECT p.id, p.titre, p.categorie, p.type_publication, g.nom AS groupe_nom, g.id AS groupe_id
                     FROM publication p
                     JOIN groupe g ON g.id = p.id_groupe
                     JOIN membre_groupe m ON m.id_groupe = g.id AND m.id_user = :uid AND m.statut = 'accepte'
                     WHERE p.statut IN ('publiee', 'signalee')
                       AND (g.statut = 'approuve' OR g.id_createur = :uid2)
                     ORDER BY p.id DESC
                     LIMIT 30"
                );
                $stmt->execute(['uid' => $hcUid, 'uid2' => $hcUid]);
                return $stmt->fetchAll();
            }
            return $db->query(
                "SELECT p.id, p.titre, p.categorie, p.type_publication, g.nom AS groupe_nom, g.id AS groupe_id
                 FROM publication p
                 JOIN groupe g ON g.id = p.id_groupe
                 WHERE p.statut = 'publiee' AND g.statut = 'approuve'
                 ORDER BY p.id DESC LIMIT 20"
            )->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function createGroup(int $mergedUserId, array $post): array
    {
        $hcUid = self::getTaskUserId($mergedUserId, 'gabsi_community_and_forum');
        if (!$hcUid) {
            return ['ok' => false, 'errors' => ['general' => 'Compte communauté non lié à votre profil.']];
        }

        $nom = trim((string) ($post['nom'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $regles = trim((string) ($post['regles'] ?? ''));

        $errors = [];
        $rules = [
            'nom' => [3, 50, 'Le nom du groupe'],
            'description' => [10, 300, 'La description'],
            'regles' => [10, 500, 'Les règles du groupe'],
        ];
        foreach ($rules as $key => [$min, $max, $label]) {
            $len = mb_strlen($$key, 'UTF-8');
            if ($len === 0) {
                $errors[$key] = "{$label} est obligatoire.";
            } elseif ($len < $min) {
                $errors[$key] = "{$label} doit contenir au moins {$min} caractères.";
            } elseif ($len > $max) {
                $errors[$key] = "{$label} ne doit pas dépasser {$max} caractères.";
            }
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $db = self::db('healthconnect');
        $db->prepare(
            "INSERT INTO groupe (nom, description, regles, logo, statut, id_createur)
             VALUES (:nom, :description, :regles, NULL, 'en_attente', :uid)"
        )->execute([
            'nom' => $nom,
            'description' => $description,
            'regles' => $regles,
            'uid' => $hcUid,
        ]);
        $newId = (int) $db->lastInsertId();

        $db->prepare(
            "INSERT INTO membre_groupe (id_user, id_groupe, statut, date_demande, date_adhesion)
             VALUES (:uid, :gid, 'accepte', NOW(), NOW())"
        )->execute(['uid' => $hcUid, 'gid' => $newId]);

        return [
            'ok' => true,
            'id' => $newId,
            'spoken_reply' => "Le groupe « {$nom} » a été créé avec succès et vous y êtes inscrit. Il est en attente de validation.",
            'navigate_url' => 'index.php?page=gabsi_community_and_forum&controller=groupe&action=detail&id=' . $newId,
        ];
    }

    public static function publishPost(int $mergedUserId, array $post): array
    {
        $hcUid = self::getTaskUserId($mergedUserId, 'gabsi_community_and_forum');
        if (!$hcUid) {
            return ['ok' => false, 'errors' => ['general' => 'Compte communauté non lié à votre profil.']];
        }

        $gid = (int) ($post['groupe_id'] ?? 0);
        $titre = trim((string) ($post['titre'] ?? ''));
        $contenu = trim((string) ($post['contenu'] ?? ''));
        $categorie = trim((string) ($post['categorie'] ?? 'Diabète'));
        $type = trim((string) ($post['type_publication'] ?? 'question'));

        $errors = [];
        $db = self::db('healthconnect');

        if ($gid <= 0) {
            $errors['groupe_id'] = 'Veuillez choisir un groupe.';
        } else {
            $chk = $db->prepare(
                "SELECT COUNT(*) FROM membre_groupe m
                 JOIN groupe g ON g.id = m.id_groupe
                 WHERE m.id_user = :u AND m.id_groupe = :g AND m.statut = 'accepte'
                   AND (g.statut = 'approuve' OR g.id_createur = :u2)"
            );
            $chk->execute(['u' => $hcUid, 'u2' => $hcUid, 'g' => $gid]);
            if ((int) $chk->fetchColumn() === 0) {
                $errors['groupe_id'] = 'Vous devez être membre actif du groupe pour y publier.';
            }
        }

        if ($titre === '') {
            $errors['titre'] = 'Le titre de la publication est obligatoire.';
        } elseif (mb_strlen($titre, 'UTF-8') < 5 || mb_strlen($titre, 'UTF-8') > 150) {
            $errors['titre'] = 'Le titre doit contenir entre 5 et 150 caractères.';
        }

        if ($contenu === '') {
            $errors['contenu'] = 'Le contenu de la publication est obligatoire.';
        } elseif (mb_strlen($contenu, 'UTF-8') < 10) {
            $errors['contenu'] = 'Le contenu doit comporter au moins 10 caractères.';
        }

        if (!in_array($categorie, self::POST_CATEGORIES, true)) {
            $errors['categorie'] = 'Catégorie invalide.';
        }
        if (!in_array($type, self::POST_TYPES, true)) {
            $errors['type_publication'] = 'Type de publication invalide.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $db->prepare(
            "INSERT INTO publication (titre, contenu, categorie, type_publication, statut, id_utilisateur, id_groupe)
             VALUES (:titre, :contenu, :categorie, :type_pub, 'publiee', :uid, :gid)"
        )->execute([
            'titre' => $titre,
            'contenu' => $contenu,
            'categorie' => $categorie,
            'type_pub' => $type,
            'uid' => $hcUid,
            'gid' => $gid,
        ]);
        $newId = (int) $db->lastInsertId();

        return [
            'ok' => true,
            'id' => $newId,
            'spoken_reply' => "Votre publication « {$titre} » a été publiée dans le groupe.",
            'navigate_url' => 'index.php?page=gabsi_community_and_forum&controller=publication&action=detail&id=' . $newId,
        ];
    }

    public static function addComment(int $mergedUserId, array $post): array
    {
        $hcUid = self::getTaskUserId($mergedUserId, 'gabsi_community_and_forum');
        if (!$hcUid) {
            return ['ok' => false, 'errors' => ['general' => 'Compte communauté non lié à votre profil.']];
        }

        $pid = (int) ($post['id_publication'] ?? 0);
        $contenu = trim((string) ($post['contenu'] ?? ''));

        $errors = [];
        $db = self::db('healthconnect');
        if ($pid <= 0) {
            $errors['id_publication'] = 'Veuillez sélectionner une publication.';
        } else {
            $chk = $db->prepare(
                "SELECT COUNT(*) FROM publication p
                 JOIN groupe g ON g.id = p.id_groupe
                 JOIN membre_groupe m ON m.id_groupe = g.id
                 WHERE p.id = :pid AND m.id_user = :u AND m.statut = 'accepte'
                   AND (g.statut = 'approuve' OR g.id_createur = :u2)"
            );
            $chk->execute(['pid' => $pid, 'u' => $hcUid, 'u2' => $hcUid]);
            if ((int) $chk->fetchColumn() === 0) {
                $errors['id_publication'] = 'Vous devez être membre du groupe pour commenter cette publication.';
            }
        }

        if ($contenu === '' || mb_strlen($contenu, 'UTF-8') < 2) {
            $errors['contenu'] = 'Votre commentaire doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($contenu, 'UTF-8') > 1000) {
            $errors['contenu'] = 'Votre commentaire ne doit pas dépasser 1000 caractères.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $db->prepare(
            "INSERT INTO commentaire (contenu, date_commentaire, id_publication, id_utilisateur, id_parent, statut)
             VALUES (:contenu, NOW(), :pid, :uid, NULL, 'publie')"
        )->execute([
            'contenu' => $contenu,
            'pid' => $pid,
            'uid' => $hcUid,
        ]);

        return [
            'ok' => true,
            'spoken_reply' => 'Votre commentaire a été publié sous la publication.',
            'navigate_url' => 'index.php?page=gabsi_community_and_forum&controller=publication&action=detail&id=' . $pid,
        ];
    }

    // =========================================================================
    // 2. DOSSIER MÉDICAL & ANTÉCÉDENTS (bibli)
    // =========================================================================
    public static function getMedicalDossier(int $mergedUserId): ?array
    {
        $bibliUid = self::getTaskUserId($mergedUserId, 'naim_doissier_medicale');
        if (!$bibliUid) {
            return null;
        }
        try {
            $db = self::db('bibli');
            $stmt = $db->prepare('SELECT * FROM dossier_medical WHERE user_id = :u LIMIT 1');
            $stmt->execute(['u' => $bibliUid]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function getAntecedents(int $mergedUserId): array
    {
        $dossier = self::getMedicalDossier($mergedUserId);
        if (!$dossier) {
            return [];
        }
        try {
            $db = self::db('bibli');
            $stmt = $db->prepare(
                'SELECT * FROM antecedent_medical WHERE dossier_id = :d ORDER BY date_evenement DESC, id DESC'
            );
            $stmt->execute(['d' => (int) $dossier['id']]);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function saveDossier(int $mergedUserId, array $post): array
    {
        $bibliUid = self::getTaskUserId($mergedUserId, 'naim_doissier_medicale');
        if (!$bibliUid) {
            return ['ok' => false, 'errors' => ['general' => 'Compte dossier médical non lié.']];
        }

        $f = static fn(string $k): string => trim((string) ($post[$k] ?? ''));
        $groupe = $f('groupe_sanguin');
        $taille = $f('taille_cm');
        $poids = str_replace(',', '.', $f('poids_kg'));
        $dn = $f('date_naissance');
        $sexe = $f('sexe');
        $tel = $f('telephone');
        $telU = $f('contact_urgence_tel');
        $assurance = $f('numero_assurance');
        $profession = $f('profession');
        $medecin = $f('medecin_traitant');
        $urgenceNom = $f('contact_urgence_nom');
        $allergies = $f('allergies');
        $traitements = $f('traitements_en_cours');

        $errors = [];
        $phoneRx = '/^[0-9+\s().-]{6,20}$/';

        if ($groupe !== '' && !in_array($groupe, self::BLOOD_GROUPS, true)) {
            $errors['groupe_sanguin'] = 'Groupe sanguin invalide (A+, A-, B+, B-, AB+, AB-, O+, O-).';
        }
        if ($taille !== '' && (!ctype_digit($taille) || (int) $taille < 30 || (int) $taille > 250)) {
            $errors['taille_cm'] = 'La taille doit être comprise entre 30 et 250 cm.';
        }
        if ($poids !== '' && (!preg_match('/^\d+(\.\d+)?$/', $poids) || (float) $poids < 1 || (float) $poids > 500)) {
            $errors['poids_kg'] = 'Le poids doit être compris entre 1 et 500 kg.';
        }
        if ($dn !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $dn);
            if (!$d || $d->format('Y-m-d') !== $dn || $d > new DateTime('today') || $d < new DateTime('1900-01-01')) {
                $errors['date_naissance'] = 'Date de naissance invalide (format AAAA-MM-JJ).';
            }
        }
        if ($sexe !== '' && !in_array($sexe, ['M', 'F'], true)) {
            $errors['sexe'] = 'Sexe invalide (M ou F).';
        }
        if ($tel !== '' && (!preg_match($phoneRx, $tel) || strlen((string) preg_replace('/\D/', '', $tel)) < 6)) {
            $errors['telephone'] = 'Numéro de téléphone invalide.';
        }
        if ($telU !== '' && (!preg_match($phoneRx, $telU) || strlen((string) preg_replace('/\D/', '', $telU)) < 6)) {
            $errors['contact_urgence_tel'] = 'Numéro de téléphone d’urgence invalide.';
        }
        if ($assurance !== '' && !preg_match('/^[A-Za-z0-9\- ]{1,50}$/', $assurance)) {
            $errors['numero_assurance'] = 'Numéro d’assurance invalide.';
        }
        foreach ([
            'profession' => [$profession, 100],
            'medecin_traitant' => [$medecin, 100],
            'contact_urgence_nom' => [$urgenceNom, 100],
            'allergies' => [$allergies, 2000],
            'traitements_en_cours' => [$traitements, 2000],
        ] as $field => [$val, $max]) {
            if (mb_strlen($val, 'UTF-8') > $max) {
                $errors[$field] = "Le champ dépasse {$max} caractères.";
            }
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $n = static fn(string $v): ?string => $v === '' ? null : $v;
        $params = [
            'g' => $n($groupe),
            't' => $taille === '' ? null : (int) $taille,
            'p' => $poids === '' ? null : (float) $poids,
            'a' => $n($allergies),
            'm' => $n($medecin),
            'dn' => $n($dn),
            'sx' => $n($sexe),
            'tl' => $n($tel),
            'pr' => $n($profession),
            'cn' => $n($urgenceNom),
            'ct' => $n($telU),
            'tr' => $n($traitements),
            'na' => $n($assurance),
            'u' => $bibliUid,
        ];

        $db = self::db('bibli');
        $exists = $db->prepare('SELECT id FROM dossier_medical WHERE user_id = :u LIMIT 1');
        $exists->execute(['u' => $bibliUid]);
        if ($exists->fetchColumn()) {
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
        $db->prepare($sql)->execute($params);

        return [
            'ok' => true,
            'spoken_reply' => 'Votre dossier médical a été mis à jour avec succès.',
            'navigate_url' => 'index.php?page=naim_doissier_medicale&action=dossier',
        ];
    }

    public static function addAntecedent(int $mergedUserId, array $post): array
    {
        $bibliUid = self::getTaskUserId($mergedUserId, 'naim_doissier_medicale');
        if (!$bibliUid) {
            return ['ok' => false, 'errors' => ['general' => 'Compte dossier médical non lié.']];
        }

        $type = trim((string) ($post['type'] ?? 'autre'));
        $titre = trim((string) ($post['titre'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        $date = trim((string) ($post['date_evenement'] ?? ''));

        $errors = [];
        if (!array_key_exists($type, self::ANTECEDENT_TYPES)) {
            $errors['type'] = 'Type d’antécédent invalide.';
        }
        if ($titre === '' || mb_strlen($titre, 'UTF-8') < 2 || mb_strlen($titre, 'UTF-8') > 150) {
            $errors['titre'] = 'Le titre est obligatoire (2 à 150 caractères).';
        }
        if (mb_strlen($desc, 'UTF-8') > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2000 caractères.';
        }
        if ($date !== '') {
            $d = DateTime::createFromFormat('Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date || $d > new DateTime('today')) {
                $errors['date_evenement'] = 'La date doit être valide (AAAA-MM-JJ) et non future.';
            }
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $db = self::db('bibli');
        $stmt = $db->prepare('SELECT id FROM dossier_medical WHERE user_id = :u LIMIT 1');
        $stmt->execute(['u' => $bibliUid]);
        $dossierId = (int) $stmt->fetchColumn();
        if ($dossierId <= 0) {
            $db->prepare('INSERT INTO dossier_medical (user_id) VALUES (:u)')->execute(['u' => $bibliUid]);
            $dossierId = (int) $db->lastInsertId();
        }

        $db->prepare(
            'INSERT INTO antecedent_medical (dossier_id, type, titre, description, date_evenement)
             VALUES (:d, :type, :titre, :desc, :date)'
        )->execute([
            'd' => $dossierId,
            'type' => $type,
            'titre' => $titre,
            'desc' => $desc === '' ? null : $desc,
            'date' => $date === '' ? null : $date,
        ]);

        return [
            'ok' => true,
            'spoken_reply' => "L’antécédent « {$titre} » a été ajouté à votre dossier médical.",
            'navigate_url' => 'index.php?page=naim_doissier_medicale&action=antecedents',
        ];
    }

    public static function summarizeDossier(int $mergedUserId): string
    {
        $d = self::getMedicalDossier($mergedUserId);
        $ants = self::getAntecedents($mergedUserId);
        if (!$d) {
            return 'Votre dossier médical est encore vide. Dites « modifier dossier médical » ou « ajouter un antécédent » pour le compléter.';
        }
        $parts = ['Voici votre dossier médical.'];
        $parts[] = 'Groupe sanguin : ' . ($d['groupe_sanguin'] ?: 'non renseigné') . '.';
        if (!empty($d['taille_cm'])) $parts[] = 'Taille : ' . $d['taille_cm'] . ' centimètres.';
        if (!empty($d['poids_kg'])) $parts[] = 'Poids : ' . $d['poids_kg'] . ' kilogrammes.';
        $parts[] = 'Allergies : ' . ($d['allergies'] ?: 'aucune renseignée') . '.';
        $parts[] = 'Traitements en cours : ' . ($d['traitements_en_cours'] ?: 'aucun') . '.';
        $parts[] = 'Médecin traitant : ' . ($d['medecin_traitant'] ?: 'non renseigné') . '.';
        $parts[] = 'Vous avez ' . count($ants) . ' antécédent(s) médical(aux).';
        foreach (array_slice($ants, 0, 5) as $a) {
            $parts[] = ($a['titre'] ?? '') . ($a['date_evenement'] ? ' le ' . $a['date_evenement'] : '') . '.';
        }
        return implode(' ', $parts);
    }

    // =========================================================================
    // 3. SUIVI GLYCÉMIE (medix_glycemie)
    // =========================================================================
    public static function getGlycemieCarnets(string $role): array
    {
        try {
            $db = self::db('medix_glycemie');
            $ids = $role === 'patient' ? MergedAuth::linkedResources(5) : null;
            if ($ids === []) {
                return [];
            }
            $sql = 'SELECT c.*,
                           COUNT(m.id) AS nb_mesures,
                           ROUND(AVG(m.valeur), 2) AS moyenne,
                           (SELECT m2.valeur FROM mesure_glycemique m2 WHERE m2.carnet_id = c.id ORDER BY m2.date_mesure DESC, m2.id DESC LIMIT 1) AS derniere_valeur,
                           (SELECT m3.date_mesure FROM mesure_glycemique m3 WHERE m3.carnet_id = c.id ORDER BY m3.date_mesure DESC, m3.id DESC LIMIT 1) AS derniere_date
                    FROM carnet_glycemique c
                    LEFT JOIN mesure_glycemique m ON m.carnet_id = c.id
                    ' . ($ids === null ? '' : 'WHERE c.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')') . '
                    GROUP BY c.id
                    ORDER BY c.id DESC';
            $stmt = $db->prepare($sql);
            $stmt->execute($ids ?? []);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function createGlycemieCarnet(string $role, array $post): array
    {
        $nom = trim((string) ($post['patient_nom'] ?? ''));
        $type = trim((string) ($post['type_diabete'] ?? 'Type 2'));
        $minRaw = str_replace(',', '.', trim((string) ($post['objectif_min'] ?? '0.70')));
        $maxRaw = str_replace(',', '.', trim((string) ($post['objectif_max'] ?? '1.20')));
        $remarques = trim((string) ($post['remarques'] ?? ''));

        $errors = [];
        if ($nom === '' || mb_strlen($nom, 'UTF-8') < 2 || mb_strlen($nom, 'UTF-8') > 100 || !preg_match("/^[\p{L}\s'\-\.]+$/u", $nom)) {
            $errors['patient_nom'] = 'Nom du patient invalide (2 à 100 lettres).';
        }
        if (!in_array($type, self::DIABETES_TYPES, true)) {
            $errors['type_diabete'] = 'Type de diabète invalide (Type 1, Type 2, Gestationnel).';
        }
        if (!is_numeric($minRaw) || (float) $minRaw < 0.30 || (float) $minRaw > 2.00) {
            $errors['objectif_min'] = 'L’objectif minimum doit être entre 0.30 et 2.00 g/L.';
        }
        if (!is_numeric($maxRaw) || (float) $maxRaw < 0.30 || (float) $maxRaw > 3.00) {
            $errors['objectif_max'] = 'L’objectif maximum doit être entre 0.30 et 3.00 g/L.';
        }
        if (!isset($errors['objectif_min'], $errors['objectif_max']) && (float) $minRaw >= (float) $maxRaw) {
            $errors['objectif_max'] = 'L’objectif maximum doit être supérieur au minimum.';
        }
        if (mb_strlen($remarques, 'UTF-8') > 1000) {
            $errors['remarques'] = 'Les remarques ne doivent pas dépasser 1000 caractères.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $db = self::db('medix_glycemie');
        $db->prepare(
            'INSERT INTO carnet_glycemique (patient_nom, type_diabete, objectif_min, objectif_max, remarques)
             VALUES (:patient_nom, :type_diabete, :min, :max, :remarques)'
        )->execute([
            'patient_nom' => $nom,
            'type_diabete' => $type,
            'min' => number_format((float) $minRaw, 2, '.', ''),
            'max' => number_format((float) $maxRaw, 2, '.', ''),
            'remarques' => $remarques === '' ? null : $remarques,
        ]);
        $newId = (int) $db->lastInsertId();

        if ($role === 'patient') {
            MergedAuth::linkResource(5, $newId);
        }

        return [
            'ok' => true,
            'id' => $newId,
            'spoken_reply' => "Carnet glycémique créé pour {$nom}, {$type}, avec objectif de {$minRaw} à {$maxRaw} grammes par litre.",
            'navigate_url' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=show&c=carnet&a=show&id=' . $newId,
        ];
    }

    public static function summarizeGlycemie(string $role): string
    {
        $carnets = self::getGlycemieCarnets($role);
        if ($carnets === []) {
            return 'Vous n’avez aucun carnet glycémique pour le moment. Dites « créer un carnet glycémie » pour en créer un.';
        }
        $parts = ['Vous avez ' . count($carnets) . ' carnet(s) glycémique(s).'];
        foreach (array_slice($carnets, 0, 5) as $idx => $c) {
            $line = 'Carnet ' . ($idx + 1) . ' : ' . $c['patient_nom'] . ', ' . $c['type_diabete']
                . ', objectif entre ' . $c['objectif_min'] . ' et ' . $c['objectif_max'] . ' grammes par litre, '
                . (int) $c['nb_mesures'] . ' mesure(s)';
            if ($c['moyenne'] !== null) {
                $line .= ', moyenne ' . $c['moyenne'] . ' grammes par litre';
            }
            if ($c['derniere_valeur'] !== null) {
                $line .= ', dernière mesure ' . $c['derniere_valeur'] . ' le ' . $c['derniere_date'];
            }
            $parts[] = $line . '.';
        }
        return implode(' ', $parts);
    }

    // =========================================================================
    // 4. RENDEZ-VOUS & ORDONNANCES (medix)
    // =========================================================================
    public static function getDoctors(): array
    {
        try {
            $db = self::db('medix');
            return $db->query(
                "SELECT u.id, u.nom, u.prenom, m.specialite, m.cabinet
                 FROM users u
                 INNER JOIN medecins m ON m.user_id = u.id
                 WHERE u.role = 'medecin' AND u.statut = 'actif'
                 ORDER BY u.nom ASC, u.prenom ASC"
            )->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getRendezVous(int $mergedUserId, string $role): array
    {
        $mezenUid = self::getTaskUserId($mergedUserId, 'mezen_rendez_vous');
        if (!$mezenUid) {
            return [];
        }
        try {
            $db = self::db('medix');
            $where = '1=1';
            $params = [];
            if ($role === 'patient') {
                $where = 'r.patient_id = :uid';
                $params['uid'] = $mezenUid;
            } elseif ($role === 'doctor') {
                $where = 'r.medecin_id = :uid';
                $params['uid'] = $mezenUid;
            }
            $stmt = $db->prepare(
                "SELECT r.id, r.date_heure, r.motif, r.statut,
                        d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                        med.specialite AS medecin_specialite,
                        p.nom AS patient_nom, p.prenom AS patient_prenom
                 FROM rendez_vous r
                 INNER JOIN users d ON d.id = r.medecin_id
                 INNER JOIN users p ON p.id = r.patient_id
                 LEFT JOIN medecins med ON med.user_id = d.id
                 WHERE {$where}
                 ORDER BY r.date_heure DESC
                 LIMIT 25"
            );
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function bookRendezVous(int $mergedUserId, string $role, array $post): array
    {
        if ($role !== 'patient') {
            return ['ok' => false, 'errors' => ['general' => 'La prise de rendez-vous vocal est disponible pour un compte patient.']];
        }
        $mezenUid = self::getTaskUserId($mergedUserId, 'mezen_rendez_vous');
        if (!$mezenUid) {
            return ['ok' => false, 'errors' => ['general' => 'Compte rendez-vous non lié.']];
        }

        $medecinId = (int) ($post['medecin_id'] ?? 0);
        $date = trim((string) ($post['date'] ?? ''));
        $heure = trim((string) ($post['heure'] ?? ''));
        $motif = trim((string) ($post['motif'] ?? ''));

        $errors = [];
        $db = self::db('medix');

        $docStmt = $db->prepare("SELECT id, nom, prenom, role, statut FROM users WHERE id = :id LIMIT 1");
        $docStmt->execute(['id' => $medecinId]);
        $doctor = $docStmt->fetch();
        if (!$doctor || $doctor['role'] !== 'medecin' || $doctor['statut'] !== 'actif') {
            $errors['medecin_id'] = 'Veuillez sélectionner un médecin actif.';
        }

        $dt = DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $heure);
        if (!$dt || $dt->format('Y-m-d H:i') !== ($date . ' ' . $heure)) {
            $errors['date'] = 'Veuillez fournir une date (AAAA-MM-JJ) et une heure (HH:MM) valides.';
        } else {
            $dateHeure = $dt->format('Y-m-d H:i:s');
            if ($dateHeure <= date('Y-m-d H:i:s')) {
                $errors['date'] = 'Le rendez-vous doit être dans le futur.';
            } elseif ($medecinId > 0) {
                $slotStmt = $db->prepare('SELECT 1 FROM rendez_vous WHERE medecin_id = :m AND date_heure = :dh LIMIT 1');
                $slotStmt->execute(['m' => $medecinId, 'dh' => $dateHeure]);
                if ($slotStmt->fetchColumn()) {
                    $errors['heure'] = 'Ce créneau horaire est déjà réservé. Choisissez une autre heure.';
                }
            }
        }

        if ($motif === '' || mb_strlen($motif, 'UTF-8') < 5) {
            $errors['motif'] = 'Le motif de consultation est obligatoire (5 caractères minimum).';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors];
        }

        $db->prepare(
            "INSERT INTO rendez_vous (patient_id, medecin_id, date_heure, motif, statut)
             VALUES (:pid, :mid, :dh, :motif, 'en_attente')"
        )->execute([
            'pid' => $mezenUid,
            'mid' => $medecinId,
            'dh' => $dt->format('Y-m-d H:i:s'),
            'motif' => $motif,
        ]);
        $newId = (int) $db->lastInsertId();
        $docName = 'Docteur ' . $doctor['prenom'] . ' ' . $doctor['nom'];

        return [
            'ok' => true,
            'id' => $newId,
            'spoken_reply' => "Rendez-vous demandé avec {$docName} le {$date} à {$heure} pour {$motif}.",
            'navigate_url' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=patientShow&id=' . $newId,
        ];
    }

    public static function summarizeRendezVous(int $mergedUserId, string $role): string
    {
        $list = self::getRendezVous($mergedUserId, $role);
        if ($list === []) {
            return 'Vous n’avez aucun rendez-vous enregistré. Dites « prendre un rendez-vous » pour en réserver un.';
        }
        $parts = ['Vous avez ' . count($list) . ' rendez-vous.'];
        foreach (array_slice($list, 0, 6) as $idx => $r) {
            $doc = 'Docteur ' . $r['medecin_prenom'] . ' ' . $r['medecin_nom'];
            $spec = !empty($r['medecin_specialite']) ? ' (' . $r['medecin_specialite'] . ')' : '';
            $parts[] = 'Rendez-vous ' . ($idx + 1) . ' : le ' . $r['date_heure'] . ' avec ' . $doc . $spec
                . ', motif : ' . $r['motif'] . ', statut : ' . str_replace('_', ' ', $r['statut']) . '.';
        }
        return implode(' ', $parts);
    }

    public static function getOrdonnances(int $mergedUserId, string $role): array
    {
        $mezenUid = self::getTaskUserId($mergedUserId, 'mezen_rendez_vous');
        if (!$mezenUid) {
            return [];
        }
        try {
            $db = self::db('medix');
            $where = '1=1';
            $params = [];
            if ($role === 'patient') {
                $where = 'o.patient_id = :uid';
                $params['uid'] = $mezenUid;
            } elseif ($role === 'doctor') {
                $where = 'o.medecin_id = :uid';
                $params['uid'] = $mezenUid;
            }
            $stmt = $db->prepare(
                "SELECT o.id, o.date_emission, o.diagnostic, o.remarques,
                        d.nom AS medecin_nom, d.prenom AS medecin_prenom,
                        med.specialite AS medecin_specialite
                 FROM ordonnances o
                 INNER JOIN users d ON d.id = o.medecin_id
                 LEFT JOIN medecins med ON med.user_id = d.id
                 WHERE {$where}
                 ORDER BY o.date_emission DESC, o.id DESC
                 LIMIT 20"
            );
            $stmt->execute($params);
            $ords = $stmt->fetchAll();
            $lineStmt = $db->prepare('SELECT medicament, dosage, forme, frequence, duree, quantite, instructions FROM lignes_ordonnance WHERE ordonnance_id = :oid');
            foreach ($ords as &$o) {
                $lineStmt->execute(['oid' => (int) $o['id']]);
                $o['lignes'] = $lineStmt->fetchAll();
            }
            return $ords;
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function summarizeOrdonnances(int $mergedUserId, string $role): string
    {
        $list = self::getOrdonnances($mergedUserId, $role);
        if ($list === []) {
            return 'Vous n’avez aucune ordonnance enregistrée pour le moment.';
        }
        $parts = ['Vous avez ' . count($list) . ' ordonnance(s).'];
        foreach (array_slice($list, 0, 5) as $idx => $o) {
            $meds = [];
            foreach ($o['lignes'] ?? [] as $l) {
                $meds[] = $l['medicament'] . ' ' . $l['dosage'] . ', ' . $l['frequence'] . ' pendant ' . $l['duree'];
            }
            $medText = $meds !== [] ? implode(' ; ', $meds) : 'aucun médicament détaillé';
            $parts[] = 'Ordonnance ' . ($idx + 1) . ' du ' . $o['date_emission']
                . ' par Docteur ' . $o['medecin_prenom'] . ' ' . $o['medecin_nom']
                . ', diagnostic : ' . $o['diagnostic'] . '. Médicaments : ' . $medText . '.';
        }
        return implode(' ', $parts);
    }

    // =========================================================================
    // 5. VACCINATION (vaccin)
    // =========================================================================
    public static function getVaccinationCarnet(string $role): array
    {
        try {
            $db = self::db('vaccin');
            if ($role === 'patient') {
                $ids = MergedAuth::linkedResources(6);
                if ($ids === []) {
                    return ['carnet' => null, 'vaccinations' => []];
                }
                $pid = (int) $ids[0];
                $stmt = $db->prepare(
                    'SELECT c.id, c.patient_id, c.groupe, c.allergies, p.nom, p.prenom, p.naissance, p.telephone
                     FROM carnet c JOIN patient p ON p.id = c.patient_id
                     WHERE c.patient_id = :pid LIMIT 1'
                );
                $stmt->execute(['pid' => $pid]);
            } else {
                $stmt = $db->query(
                    'SELECT c.id, c.patient_id, c.groupe, c.allergies, p.nom, p.prenom, p.naissance, p.telephone
                     FROM carnet c JOIN patient p ON p.id = c.patient_id
                     ORDER BY c.id DESC LIMIT 1'
                );
            }
            $carnet = $stmt->fetch();
            if (!$carnet) {
                return ['carnet' => null, 'vaccinations' => []];
            }
            $vStmt = $db->prepare('SELECT * FROM vaccination WHERE carnet_id = :cid ORDER BY date_vaccin DESC, id DESC');
            $vStmt->execute(['cid' => (int) $carnet['id']]);
            return ['carnet' => $carnet, 'vaccinations' => $vStmt->fetchAll()];
        } catch (Throwable $e) {
            return ['carnet' => null, 'vaccinations' => []];
        }
    }

    public static function summarizeVaccination(string $role): string
    {
        $data = self::getVaccinationCarnet($role);
        $carnet = $data['carnet'];
        $vacs = $data['vaccinations'];
        if (!$carnet) {
            return 'Aucun carnet de vaccination trouvé pour votre compte.';
        }
        $parts = [
            'Carnet de vaccination de ' . $carnet['prenom'] . ' ' . $carnet['nom']
            . ', groupe sanguin ' . ($carnet['groupe'] ?: 'non renseigné')
            . ', allergies : ' . ($carnet['allergies'] ?: 'aucune')
            . '. Il contient ' . count($vacs) . ' vaccination(s).',
        ];
        $today = date('Y-m-d');
        foreach (array_slice($vacs, 0, 8) as $v) {
            $statut = !empty($v['fait'])
                ? 'effectuée'
                : ($v['date_vaccin'] < $today ? 'en retard' : 'prévue');
            $line = $v['vaccin'] . ' dose ' . $v['dose'] . ', date ' . $v['date_vaccin'] . ', ' . $statut;
            if (!empty($v['prochaine'])) {
                $line .= ', prochaine dose le ' . $v['prochaine'];
            }
            $parts[] = $line . '.';
        }
        return implode(' ', $parts);
    }
}
