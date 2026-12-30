<?php

require_once ROOT . '/app/models/VoiceProfileModel.php';
require_once ROOT . '/app/models/VoiceCommandModel.php';
require_once ROOT . '/app/models/VoiceLogModel.php';
require_once ROOT . '/app/controllers/VoiceActionController.php';

class VoiceController
{
    public const ALLOWED_LANGUAGES = ['fr-FR', 'en-US', 'ar-TN'];
    public const ALLOWED_CONTRASTS = ['normal', 'haut_contraste', 'sombre_contraste'];
    public const ALLOWED_ACTION_TYPES = ['navigation', 'lecture', 'theme', 'interaction', 'reponse'];
    public const ALLOWED_ROLES = ['all', 'patient', 'doctor', 'admin'];

    private static bool $schemaReady = false;

    public function index(): void
    {
        MergedAuth::requireLogin();
        $space = strtolower((string) ($_GET['space'] ?? 'front'));
        if ($space === 'back' && MergedAuth::role() === 'admin') {
            require_once ROOT . '/app/controllers/VoiceBackController.php';
            (new VoiceBackController())->index();
            return;
        }
        require_once ROOT . '/app/controllers/VoiceFrontController.php';
        (new VoiceFrontController())->index();
    }

    public function context(): void
    {
        $this->requireApiAuth();
        self::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'context' => VoiceActionController::getAllContext($userId, $role),
        ]);
    }

    public function performAction(): void
    {
        $this->requireApiAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Méthode POST requise.'], 405);
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $this->json(['ok' => false, 'error' => 'Session expirée. Rechargez la page.'], 403);
        }

        self::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $profile = self::loadOrInitProfile($userId);
        $actionName = trim((string) ($_POST['voice_action'] ?? ''));

        $result = match ($actionName) {
            'create_group' => VoiceActionController::createGroup($userId, $_POST),
            'publish_post' => VoiceActionController::publishPost($userId, $_POST),
            'add_comment' => VoiceActionController::addComment($userId, $_POST),
            'save_dossier' => VoiceActionController::saveDossier($userId, $_POST),
            'add_antecedent' => VoiceActionController::addAntecedent($userId, $_POST),
            'create_glycemie_carnet' => VoiceActionController::createGlycemieCarnet($role, $_POST),
            'book_rdv' => VoiceActionController::bookRendezVous($userId, $role, $_POST),
            default => ['ok' => false, 'errors' => ['general' => 'Action vocale inconnue.']],
        };

        if (empty($result['ok'])) {
            $firstErr = is_array($result['errors'] ?? null) ? reset($result['errors']) : 'Erreur de validation.';
            self::addLog(new VoiceLogModel(
                null,
                $userId,
                $profile->getNom(),
                $profile->getPrenom(),
                $actionName,
                (string) $firstErr,
                'action',
                'erreur',
                date('Y-m-d H:i:s')
            ));
            $this->json([
                'ok' => false,
                'csrf' => MergedAuth::csrfToken(),
                'errors' => $result['errors'] ?? [],
                'error' => (string) $firstErr,
            ], 422);
        }

        self::addLog(new VoiceLogModel(
            null,
            $userId,
            $profile->getNom(),
            $profile->getPrenom(),
            $actionName,
            (string) ($result['spoken_reply'] ?? 'Action effectuée.'),
            'action',
            'succes',
            date('Y-m-d H:i:s')
        ));

        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'spoken_reply' => (string) ($result['spoken_reply'] ?? 'Action effectuée.'),
            'navigate_url' => (string) ($result['navigate_url'] ?? ''),
            'id' => $result['id'] ?? null,
        ]);
    }

    public function state(): void
    {
        $this->requireApiAuth();
        self::ensureTables();

        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $profile = self::loadOrInitProfile($userId);
        $commands = self::activeCommandsForRole($role);

        $serializedCommands = [];
        foreach ($commands as $cmd) {
            $serializedCommands[] = [
                'id' => $cmd->getId(),
                'phrase' => $cmd->getPhrase(),
                'action_type' => $cmd->getActionType(),
                'cible' => $cmd->getCible(),
                'role_cible' => $cmd->getRoleCible(),
                'description' => $cmd->getDescription(),
            ];
        }

        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'role' => $role,
            'profile' => [
                'id' => $profile->getId(),
                'user_id' => $profile->getUserId(),
                'nom' => $profile->getNom(),
                'prenom' => $profile->getPrenom(),
                'langue' => $profile->getLangue(),
                'vitesse' => $profile->getVitesse(),
                'tonalite' => $profile->getTonalite(),
                'lecture_auto' => $profile->isLectureAuto(),
                'confirmation_vocale' => $profile->isConfirmationVocale(),
                'mode_contraste' => $profile->getModeContraste(),
            ],
            'commands' => $serializedCommands,
            'tasks' => MergedAuth::availableTasks(),
        ]);
    }

    public function savePreferences(): void
    {
        $this->requireApiAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Méthode POST requise.'], 405);
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $this->json(['ok' => false, 'error' => 'Session expirée. Rechargez la page.'], 403);
        }

        self::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $current = self::loadOrInitProfile($userId);

        $input = [
            'nom' => $_POST['nom'] ?? $current->getNom(),
            'prenom' => $_POST['prenom'] ?? $current->getPrenom(),
            'langue' => $_POST['langue'] ?? $current->getLangue(),
            'vitesse' => $_POST['vitesse'] ?? (string) $current->getVitesse(),
            'tonalite' => $_POST['tonalite'] ?? (string) $current->getTonalite(),
            'mode_contraste' => $_POST['mode_contraste'] ?? $current->getModeContraste(),
            'lecture_auto' => isset($_POST['lecture_auto']) ? (string) $_POST['lecture_auto'] : ($current->isLectureAuto() ? '1' : '0'),
            'confirmation_vocale' => isset($_POST['confirmation_vocale']) ? (string) $_POST['confirmation_vocale'] : ($current->isConfirmationVocale() ? '1' : '0'),
        ];

        [$profile, $errors] = self::validateProfileInput($input, $userId, $current->getId());
        if ($errors !== []) {
            $this->json([
                'ok' => false,
                'csrf' => MergedAuth::csrfToken(),
                'errors' => $errors,
                'error' => reset($errors),
            ], 422);
        }

        self::saveProfileModel($profile);

        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'profile' => [
                'nom' => $profile->getNom(),
                'prenom' => $profile->getPrenom(),
                'langue' => $profile->getLangue(),
                'vitesse' => $profile->getVitesse(),
                'tonalite' => $profile->getTonalite(),
                'lecture_auto' => $profile->isLectureAuto(),
                'confirmation_vocale' => $profile->isConfirmationVocale(),
                'mode_contraste' => $profile->getModeContraste(),
            ],
        ]);
    }

    public function execute(): void
    {
        $this->requireApiAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'error' => 'Méthode POST requise.'], 405);
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $this->json(['ok' => false, 'error' => 'Session expirée. Rechargez la page.'], 403);
        }

        $rawCommand = is_string($_POST['commande'] ?? null) ? $_POST['commande'] : '';
        $pageTitle = is_string($_POST['page_title'] ?? null) ? trim($_POST['page_title']) : '';
        $currentPage = is_string($_POST['current_page'] ?? null) ? trim($_POST['current_page']) : '';

        [$cleanCmd, $cmdError] = self::validateCommandText($rawCommand);
        if ($cmdError !== '') {
            $this->json([
                'ok' => false,
                'csrf' => MergedAuth::csrfToken(),
                'error' => $cmdError,
            ], 422);
        }

        self::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $profile = self::loadOrInitProfile($userId);

        $result = self::processCommandText($cleanCmd, $role, $profile, $currentPage, $pageTitle);

        $log = new VoiceLogModel(
            null,
            $userId,
            $profile->getNom(),
            $profile->getPrenom(),
            $cleanCmd,
            $result['spoken_reply'],
            $result['action_type'],
            $result['statut'],
            date('Y-m-d H:i:s')
        );
        self::addLog($log);

        $this->json([
            'ok' => true,
            'csrf' => MergedAuth::csrfToken(),
            'action_type' => $result['action_type'],
            'target' => $result['target'],
            'spoken_reply' => $result['spoken_reply'],
            'statut' => $result['statut'],
        ]);
    }

    public static function ensureTables(): void
    {
        if (self::$schemaReady) {
            return;
        }
        $pdo = MergedAuthDatabase::get();

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS voice_profiles (
               id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
               user_id INT UNSIGNED NOT NULL UNIQUE,
               nom VARCHAR(50) NOT NULL,
               prenom VARCHAR(50) NOT NULL,
               langue VARCHAR(10) NOT NULL DEFAULT \'fr-FR\',
               vitesse DECIMAL(3,2) NOT NULL DEFAULT 1.00,
               tonalite DECIMAL(3,2) NOT NULL DEFAULT 1.00,
               lecture_auto TINYINT(1) NOT NULL DEFAULT 0,
               confirmation_vocale TINYINT(1) NOT NULL DEFAULT 1,
               mode_contraste VARCHAR(30) NOT NULL DEFAULT \'normal\',
               updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
               CONSTRAINT fk_voice_profiles_user
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS voice_commands (
               id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
               phrase VARCHAR(120) NOT NULL,
               action_type VARCHAR(30) NOT NULL,
               cible VARCHAR(255) NOT NULL,
               role_cible VARCHAR(20) NOT NULL DEFAULT \'all\',
               description VARCHAR(255) NOT NULL,
               actif TINYINT(1) NOT NULL DEFAULT 1,
               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
               UNIQUE KEY uniq_voice_phrase_role (phrase, role_cible)
             ) ENGINE=InnoDB'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS voice_logs (
               id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
               user_id INT UNSIGNED NOT NULL,
               nom VARCHAR(50) NOT NULL,
               prenom VARCHAR(50) NOT NULL,
               commande_texte VARCHAR(500) NOT NULL,
               reponse_texte TEXT NOT NULL,
               type_action VARCHAR(30) NOT NULL,
               statut VARCHAR(20) NOT NULL DEFAULT \'succes\',
               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
               KEY idx_voice_logs_user (user_id),
               CONSTRAINT fk_voice_logs_user
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB'
        );

        $hasExtended = (bool) $pdo->query("SELECT 1 FROM voice_commands WHERE phrase = 'creer un groupe' LIMIT 1")->fetchColumn();
        if (!$hasExtended) {
            self::seedDefaultCommands($pdo);
        }

        self::$schemaReady = true;
    }

    private static function seedDefaultCommands(PDO $pdo): void
    {
        $defaults = [
            ['aller au tableau de bord', 'navigation', 'index.php?page=dashboard', 'all', 'Ouvrir le tableau de bord principal'],
            ['ouvrir les articles', 'navigation', 'index.php?page=abdo_article', 'all', 'Accéder aux articles de santé'],
            ['ouvrir rendez-vous', 'navigation', 'index.php?page=mezen_rendez_vous', 'all', 'Accéder aux rendez-vous et ordonnances'],
            ['ouvrir dossier medical', 'navigation', 'index.php?page=naim_doissier_medicale', 'all', 'Accéder au dossier médical'],
            ['ouvrir glycemie', 'navigation', 'index.php?page=ramez_glycimie', 'all', 'Accéder au suivi glycémique'],
            ['ouvrir vaccination', 'navigation', 'index.php?page=thamer_vaccination', 'all', 'Accéder au carnet de vaccination'],
            ['ouvrir communaute', 'navigation', 'index.php?page=gabsi_community_and_forum', 'all', 'Accéder aux groupes et au forum santé'],
            ['ouvrir espace vocal', 'navigation', 'index.php?page=voice&controller=front&action=index', 'all', 'Ouvrir mon espace accessibilité vocale'],
            ['ouvrir administration vocale', 'navigation', 'index.php?page=voice&controller=back&action=index', 'admin', 'Ouvrir le back office des commandes vocales'],
            ['creer un groupe', 'interaction', 'wizard:create_group', 'patient', 'Créer un nouveau groupe de soutien par la voix'],
            ['publier un post', 'interaction', 'wizard:publish_post', 'patient', 'Publier une publication dans un groupe par la voix'],
            ['ajouter un commentaire', 'interaction', 'wizard:add_comment', 'patient', 'Ajouter un commentaire sous une publication'],
            ['modifier dossier medical', 'interaction', 'wizard:save_dossier', 'all', 'Modifier mon dossier médical par la voix'],
            ['ajouter un antecedent', 'interaction', 'wizard:add_antecedent', 'all', 'Ajouter un antécédent médical par la voix'],
            ['creer un carnet glycemie', 'interaction', 'wizard:create_glycemie_carnet', 'all', 'Créer un carnet de suivi glycémique'],
            ['prendre un rendez-vous', 'interaction', 'wizard:book_rdv', 'patient', 'Prendre un rendez-vous médical par la voix'],
            ['voir mes rendez-vous', 'lecture', 'read_rdv', 'all', 'Lire à haute voix tous mes rendez-vous'],
            ['voir mes ordonnances', 'lecture', 'read_ordonnances', 'all', 'Lire à haute voix toutes mes ordonnances'],
            ['voir mon carnet glycemie', 'lecture', 'read_glycemie', 'all', 'Lire à haute voix mon carnet glycémique'],
            ['voir mon carnet de vaccination', 'lecture', 'read_vaccination', 'all', 'Lire à haute voix mon carnet de vaccination'],
            ['lire la page', 'lecture', 'read_page', 'all', 'Lire à haute voix le contenu principal de la page'],
            ['lire les liens', 'lecture', 'read_links', 'all', 'Énumérer les liens disponibles sur la page'],
            ['lire les formulaires', 'lecture', 'read_forms', 'all', 'Lire les champs de formulaire présents'],
            ['arreter la lecture', 'lecture', 'stop', 'all', 'Interrompre immédiatement la synthèse vocale'],
            ['mode haut contraste', 'theme', 'haut_contraste', 'all', 'Activer l’affichage très contrasté'],
            ['deconnexion', 'navigation', 'index.php?page=logout', 'all', 'Fermer la session en toute sécurité'],
        ];

        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO voice_commands (phrase, action_type, cible, role_cible, description, actif)
             VALUES (:phrase, :action_type, :cible, :role_cible, :description, 1)'
        );
        foreach ($defaults as $row) {
            $stmt->execute([
                'phrase' => $row[0],
                'action_type' => $row[1],
                'cible' => $row[2],
                'role_cible' => $row[3],
                'description' => $row[4],
            ]);
        }
    }

    public static function loadOrInitProfile(int $userId): VoiceProfileModel
    {
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare('SELECT * FROM voice_profiles WHERE user_id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();

        if ($row) {
            return new VoiceProfileModel(
                (int) $row['id'],
                (int) $row['user_id'],
                (string) $row['nom'],
                (string) $row['prenom'],
                (string) $row['langue'],
                (float) $row['vitesse'],
                (float) $row['tonalite'],
                (bool) $row['lecture_auto'],
                (bool) $row['confirmation_vocale'],
                (string) $row['mode_contraste'],
                (string) $row['updated_at']
            );
        }

        [$defaultPrenom, $defaultNom] = self::resolveUserNames($userId);
        return new VoiceProfileModel(
            null,
            $userId,
            $defaultNom,
            $defaultPrenom,
            'fr-FR',
            1.0,
            1.0,
            false,
            true,
            'normal',
            ''
        );
    }

    public static function resolveUserNames(int $userId): array
    {
        try {
            $pdo = MergedAuthDatabase::get();
            $stmt = $pdo->prepare('SELECT nom, prenom FROM user_profiles WHERE user_id = :user_id LIMIT 1');
            $stmt->execute(['user_id' => $userId]);
            $row = $stmt->fetch();
            if ($row && trim((string) $row['nom']) !== '' && trim((string) $row['prenom']) !== '') {
                return [trim((string) $row['prenom']), trim((string) $row['nom'])];
            }
        } catch (Throwable $e) {
            // Table user_profiles may not exist yet for demo accounts
        }

        $full = trim((string) ($_SESSION['merged_name'] ?? 'Utilisateur MediX'));
        $parts = preg_split('/\s+/u', $full, 2) ?: [];
        $prenom = $parts[0] ?? 'Utilisateur';
        $nom = $parts[1] ?? 'MediX';
        return [$prenom, $nom];
    }

    public static function saveProfileModel(VoiceProfileModel $profile): void
    {
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'INSERT INTO voice_profiles
             (user_id, nom, prenom, langue, vitesse, tonalite, lecture_auto, confirmation_vocale, mode_contraste)
             VALUES
             (:user_id, :nom, :prenom, :langue, :vitesse, :tonalite, :lecture_auto, :confirmation_vocale, :mode_contraste)
             ON DUPLICATE KEY UPDATE
               nom = VALUES(nom),
               prenom = VALUES(prenom),
               langue = VALUES(langue),
               vitesse = VALUES(vitesse),
               tonalite = VALUES(tonalite),
               lecture_auto = VALUES(lecture_auto),
               confirmation_vocale = VALUES(confirmation_vocale),
               mode_contraste = VALUES(mode_contraste)'
        );
        $stmt->execute([
            'user_id' => $profile->getUserId(),
            'nom' => $profile->getNom(),
            'prenom' => $profile->getPrenom(),
            'langue' => $profile->getLangue(),
            'vitesse' => $profile->getVitesse(),
            'tonalite' => $profile->getTonalite(),
            'lecture_auto' => $profile->isLectureAuto() ? 1 : 0,
            'confirmation_vocale' => $profile->isConfirmationVocale() ? 1 : 0,
            'mode_contraste' => $profile->getModeContraste(),
        ]);
    }

    public static function activeCommandsForRole(string $role): array
    {
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'SELECT * FROM voice_commands
             WHERE actif = 1 AND (role_cible = \'all\' OR role_cible = :role)
             ORDER BY id ASC'
        );
        $stmt->execute(['role' => $role]);
        $rows = $stmt->fetchAll();
        $models = [];
        foreach ($rows as $row) {
            $models[] = new VoiceCommandModel(
                (int) $row['id'],
                (string) $row['phrase'],
                (string) $row['action_type'],
                (string) $row['cible'],
                (string) $row['role_cible'],
                (string) $row['description'],
                (bool) $row['actif'],
                (string) $row['created_at']
            );
        }
        return $models;
    }

    public static function addLog(VoiceLogModel $log): void
    {
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'INSERT INTO voice_logs
             (user_id, nom, prenom, commande_texte, reponse_texte, type_action, statut)
             VALUES (:user_id, :nom, :prenom, :commande_texte, :reponse_texte, :type_action, :statut)'
        );
        $stmt->execute([
            'user_id' => $log->getUserId(),
            'nom' => mb_substr($log->getNom(), 0, 50),
            'prenom' => mb_substr($log->getPrenom(), 0, 50),
            'commande_texte' => mb_substr($log->getCommandeTexte(), 0, 500),
            'reponse_texte' => $log->getReponseTexte(),
            'type_action' => mb_substr($log->getTypeAction(), 0, 30),
            'statut' => mb_substr($log->getStatut(), 0, 20),
        ]);
    }

    public static function validateProfileInput(array $post, int $userId, ?int $existingId = null): array
    {
        $errors = [];
        $nom = trim((string) ($post['nom'] ?? ''));
        $prenom = trim((string) ($post['prenom'] ?? ''));
        $langue = trim((string) ($post['langue'] ?? 'fr-FR'));
        $vitesseRaw = str_replace(',', '.', trim((string) ($post['vitesse'] ?? '1.0')));
        $tonaliteRaw = str_replace(',', '.', trim((string) ($post['tonalite'] ?? '1.0')));
        $modeContraste = trim((string) ($post['mode_contraste'] ?? 'normal'));
        $lectureAuto = !empty($post['lecture_auto']) && $post['lecture_auto'] !== '0';
        $confirmationVocale = !empty($post['confirmation_vocale']) && $post['confirmation_vocale'] !== '0';

        $nameRegex = "/^[\\p{L}][\\p{L} '\\-]{1,49}$/u";
        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (!preg_match($nameRegex, $nom)) {
            $errors['nom'] = 'Le nom doit contenir 2 à 50 lettres valides.';
        }

        if ($prenom === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (!preg_match($nameRegex, $prenom)) {
            $errors['prenom'] = 'Le prénom doit contenir 2 à 50 lettres valides.';
        }

        if (!in_array($langue, self::ALLOWED_LANGUAGES, true)) {
            $errors['langue'] = 'Langue vocale non supportée.';
        }

        if (!is_numeric($vitesseRaw) || (float) $vitesseRaw < 0.5 || (float) $vitesseRaw > 2.0) {
            $errors['vitesse'] = 'La vitesse doit être comprise entre 0.5 et 2.0.';
        }

        if (!is_numeric($tonaliteRaw) || (float) $tonaliteRaw < 0.5 || (float) $tonaliteRaw > 1.8) {
            $errors['tonalite'] = 'La tonalité doit être comprise entre 0.5 et 1.8.';
        }

        if (!in_array($modeContraste, self::ALLOWED_CONTRASTS, true)) {
            $errors['mode_contraste'] = 'Mode de contraste invalide.';
        }

        $model = new VoiceProfileModel(
            $existingId,
            $userId,
            $nom,
            $prenom,
            $langue,
            round((float) $vitesseRaw, 2),
            round((float) $tonaliteRaw, 2),
            $lectureAuto,
            $confirmationVocale,
            $modeContraste,
            date('Y-m-d H:i:s')
        );

        return [$model, $errors];
    }

    public static function validateCommandText(string $raw): array
    {
        $clean = trim((string) preg_replace('/[\p{C}&&[^\n\t]]+/u', '', $raw));
        $len = mb_strlen($clean, 'UTF-8');
        if ($len === 0) {
            return ['', 'Veuillez prononcer ou saisir une commande.'];
        }
        if ($len < 2) {
            return ['', 'La commande doit contenir au moins 2 caractères.'];
        }
        if ($len > 500) {
            return ['', 'La commande ne doit pas dépasser 500 caractères.'];
        }
        return [$clean, ''];
    }

    public static function normalizeSpeech(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $map = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'œ' => 'oe',
        ];
        $text = strtr($text, $map);
        $text = (string) preg_replace('/[^\p{L}\p{N}\s\-\?\!]/u', ' ', $text);
        $text = (string) preg_replace('/\s+/u', ' ', $text);
        return trim($text);
    }

    public static function processCommandText(
        string $cleanCmd,
        string $role,
        VoiceProfileModel $profile,
        string $currentPage = '',
        string $pageTitle = ''
    ): array {
        $norm = self::normalizeSpeech($cleanCmd);
        $fullName = trim($profile->getPrenom() . ' ' . $profile->getNom());

        // 1. Check dynamic DB commands configured in Back Office
        $dbCommands = self::activeCommandsForRole($role);
        foreach ($dbCommands as $cmd) {
            $normPhrase = self::normalizeSpeech($cmd->getPhrase());
            if ($normPhrase !== '' && ($norm === $normPhrase || str_contains($norm, $normPhrase))) {
                $target = $cmd->getCible();
                if ($cmd->getActionType() === 'navigation') {
                    $resolved = self::resolveRoleNavigationTarget($target, $role);
                    if ($resolved === null) {
                        return [
                            'action_type' => 'reponse',
                            'target' => '',
                            'spoken_reply' => 'Désolé ' . $fullName . ', cet espace n’est pas disponible pour votre rôle.',
                            'statut' => 'refuse',
                        ];
                    }
                    $target = $resolved;
                }
                if ($cmd->getActionType() === 'lecture') {
                    if ($target === 'read_rdv') {
                        return [
                            'action_type' => 'reponse',
                            'target' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=patientList',
                            'spoken_reply' => VoiceActionController::summarizeRendezVous($profile->getUserId(), $role),
                            'statut' => 'succes',
                        ];
                    }
                    if ($target === 'read_ordonnances') {
                        return [
                            'action_type' => 'reponse',
                            'target' => 'index.php?page=mezen_rendez_vous&controller=ordonnance&action=patientList',
                            'spoken_reply' => VoiceActionController::summarizeOrdonnances($profile->getUserId(), $role),
                            'statut' => 'succes',
                        ];
                    }
                    if ($target === 'read_glycemie') {
                        return [
                            'action_type' => 'reponse',
                            'target' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=index&c=carnet',
                            'spoken_reply' => VoiceActionController::summarizeGlycemie($role),
                            'statut' => 'succes',
                        ];
                    }
                    if ($target === 'read_vaccination') {
                        return [
                            'action_type' => 'reponse',
                            'target' => 'index.php?page=thamer_vaccination&space=patient&tache_page=carnet',
                            'spoken_reply' => VoiceActionController::summarizeVaccination($role),
                            'statut' => 'succes',
                        ];
                    }
                }
                return [
                    'action_type' => $cmd->getActionType(),
                    'target' => $target,
                    'spoken_reply' => $cmd->getActionType() === 'reponse'
                        ? $target
                        : ($cmd->getDescription() !== '' ? $cmd->getDescription() . '.' : 'Commande exécutée.'),
                    'statut' => 'succes',
                ];
            }
        }

        // 1b. Direct chatbot intents (write, close, open)
        if (preg_match('/^(?:ecrire|écrire|ecris|écris|taper|tape|write|type)\s+(?:dans|in)\s+(?:the\s+|le\s+|la\s+|l[\'’]\s*)?(?:chat\s*bot)[\s,:]+([\s\S]+)$/iu', $cleanCmd, $matches)) {
            $toType = trim((string) preg_replace('/[\p{C}&&[^\n\t]]+/u', '', $matches[1]));
            if ($toType === '' || mb_strlen($toType, 'UTF-8') > 1000) {
                return [
                    'action_type' => 'reponse',
                    'target' => '',
                    'spoken_reply' => 'Le texte à écrire dans le chatbot est invalide (1 à 1000 caractères).',
                    'statut' => 'erreur',
                ];
            }
            return [
                'action_type' => 'interaction',
                'target' => 'type_chatbot:' . $toType,
                'spoken_reply' => 'J’écris dans le chatbot.',
                'statut' => 'succes',
            ];
        }
        if (preg_match('/\b(?:close|fermer|ferme|masquer|masque|quitter|quitte|hide)\s+(?:the\s+|le\s+|la\s+|l\s*)?(?:chat\s*bot)\b/u', $norm)) {
            return [
                'action_type' => 'interaction',
                'target' => 'close_chatbot',
                'spoken_reply' => 'Chatbot fermé.',
                'statut' => 'succes',
            ];
        }
        if (preg_match('/\b(?:open|ouvrir|ouvre|afficher|affiche|lancer|lance)\s+(?:the\s+|le\s+|la\s+|l\s*)?(?:chat\s*bot)\b/u', $norm)
            || $norm === 'chatbot'
            || $norm === 'chat bot') {
            return [
                'action_type' => 'interaction',
                'target' => 'open_chatbot',
                'spoken_reply' => 'Ouverture du chatbot MediX Health IA.',
                'statut' => 'succes',
            ];
        }

        // 2. Role-aware smart navigation aliases (for explicit "ouvrir / aller" navigation)
        $isReadingQuery = str_contains($norm, 'lire ')
            || str_contains($norm, 'mes rendez')
            || str_contains($norm, 'mes rdv')
            || str_contains($norm, 'mes ordonnance')
            || str_contains($norm, 'mes vaccin')
            || str_contains($norm, 'mon carnet')
            || str_contains($norm, 'mon dossier')
            || str_contains($norm, 'mes antecedent');

        $navIntents = [
            ['keys' => ['tableau de bord', 'accueil', 'dashboard', 'home', 'menu principal'], 'task' => 'dashboard', 'url' => 'index.php?page=dashboard', 'label' => 'le tableau de bord'],
            ['keys' => ['article', 'articles', 'prevention', 'actualite'], 'task' => 'abdo_article', 'label' => 'les articles de santé'],
            ['keys' => ['rendez vous', 'rendez-vous', 'rdv', 'ordonnance', 'ordonnances', 'consultation'], 'task' => 'mezen_rendez_vous', 'label' => 'les rendez-vous et ordonnances'],
            ['keys' => ['dossier medical', 'mon dossier', 'antecedent', 'antecedents', 'dossier'], 'task' => 'naim_doissier_medicale', 'label' => 'votre dossier médical'],
            ['keys' => ['glycemie', 'diabete', 'sucre', 'carnet glycemique', 'mesure'], 'task' => 'ramez_glycimie', 'label' => 'le suivi glycémique'],
            ['keys' => ['vaccin', 'vaccins', 'vaccination'], 'task' => 'thamer_vaccination', 'label' => 'le carnet de vaccination'],
            ['keys' => ['communaute', 'forum', 'groupe', 'groupes', 'discussion'], 'task' => 'gabsi_community_and_forum', 'label' => 'la communauté santé'],
            ['keys' => ['espace vocal', 'accessibilite', 'profil vocal', 'parametre vocal', 'parametres vocaux', 'mes preferences'], 'url' => 'index.php?page=voice&controller=front&action=index', 'label' => 'votre espace accessibilité vocale'],
            ['keys' => ['administration vocale', 'back office vocal', 'gerer commandes', 'admin vocal'], 'role' => 'admin', 'url' => 'index.php?page=voice&controller=back&action=index', 'label' => 'le back office vocal'],
            ['keys' => ['deconnexion', 'se deconnecter', 'quitter', 'fermer session'], 'url' => 'index.php?page=logout', 'label' => 'la déconnexion'],
        ];

        $availableTasks = [];
        foreach (MergedAuth::availableTasks() as $t) {
            $availableTasks[$t['task']] = $t['url'];
        }

        if (!$isReadingQuery) {
        foreach ($navIntents as $intent) {
            foreach ($intent['keys'] as $kw) {
                if (str_contains($norm, $kw)) {
                    if (isset($intent['role']) && $intent['role'] !== $role) {
                        return [
                            'action_type' => 'reponse',
                            'target' => '',
                            'spoken_reply' => 'Cette section est réservée aux administrateurs.',
                            'statut' => 'refuse',
                        ];
                    }
                    if (isset($intent['task'])) {
                        if ($intent['task'] === 'dashboard') {
                            return [
                                'action_type' => 'navigation',
                                'target' => $intent['url'],
                                'spoken_reply' => 'Ouverture de ' . $intent['label'] . '.',
                                'statut' => 'succes',
                            ];
                        }
                        if (!isset($availableTasks[$intent['task']])) {
                            return [
                                'action_type' => 'reponse',
                                'target' => '',
                                'spoken_reply' => 'Cet espace n’est pas activé pour votre compte.',
                                'statut' => 'refuse',
                            ];
                        }
                        return [
                            'action_type' => 'navigation',
                            'target' => $availableTasks[$intent['task']],
                            'spoken_reply' => 'Ouverture de ' . $intent['label'] . '.',
                            'statut' => 'succes',
                        ];
                    }
                    return [
                        'action_type' => 'navigation',
                        'target' => $intent['url'],
                        'spoken_reply' => 'Ouverture de ' . $intent['label'] . '.',
                        'statut' => 'succes',
                    ];
                }
            }
        }
        }

        // 3. Live medical/personal summaries ("voir / lire mes données")
        $userId = $profile->getUserId();
        if (str_contains($norm, 'mes rendez') || str_contains($norm, 'mes rdv') || str_contains($norm, 'tous les rendez')) {
            return [
                'action_type' => 'reponse',
                'target' => 'index.php?page=mezen_rendez_vous&controller=rendezvous&action=patientList',
                'spoken_reply' => VoiceActionController::summarizeRendezVous($userId, $role),
                'statut' => 'succes',
            ];
        }
        if (str_contains($norm, 'mes ordonnances') || str_contains($norm, 'mon ordonnance') || str_contains($norm, 'ordonnance')) {
            return [
                'action_type' => 'reponse',
                'target' => 'index.php?page=mezen_rendez_vous&controller=ordonnance&action=patientList',
                'spoken_reply' => VoiceActionController::summarizeOrdonnances($userId, $role),
                'statut' => 'succes',
            ];
        }
        if (str_contains($norm, 'carnet de vaccination') || str_contains($norm, 'carnet vaccin') || str_contains($norm, 'mes vaccins')) {
            return [
                'action_type' => 'reponse',
                'target' => 'index.php?page=thamer_vaccination&space=patient&tache_page=carnet',
                'spoken_reply' => VoiceActionController::summarizeVaccination($role),
                'statut' => 'succes',
            ];
        }
        if (str_contains($norm, 'carnet glycem') || str_contains($norm, 'mon carnet de glycem') || str_contains($norm, 'lire glycem') || str_contains($norm, 'voir glycem')) {
            return [
                'action_type' => 'reponse',
                'target' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=index&c=carnet',
                'spoken_reply' => VoiceActionController::summarizeGlycemie($role),
                'statut' => 'succes',
            ];
        }
        if (str_contains($norm, 'lire dossier') || str_contains($norm, 'mon dossier') || str_contains($norm, 'mes antecedents') || str_contains($norm, 'lire antecedents')) {
            return [
                'action_type' => 'reponse',
                'target' => 'index.php?page=naim_doissier_medicale&action=dossier',
                'spoken_reply' => VoiceActionController::summarizeDossier($userId),
                'statut' => 'succes',
            ];
        }

        // 4. Built-in conversational / orientation replies
        if (str_contains($norm, 'bonjour') || str_contains($norm, 'salut') || str_contains($norm, 'bonsoir')) {
            return [
                'action_type' => 'reponse',
                'target' => '',
                'spoken_reply' => 'Bonjour ' . $fullName . ' ! Je suis votre assistant vocal MediX. Dites « lire la page », « lire les liens », ou demandez-moi d’ouvrir vos rendez-vous, votre glycémie, vos vaccins ou de répondre à une question santé.',
                'statut' => 'succes',
            ];
        }

        if (str_contains($norm, 'ou suis je') || str_contains($norm, 'quelle page') || str_contains($norm, 'page actuelle')) {
            $titleInfo = $pageTitle !== '' ? $pageTitle : ($currentPage !== '' ? $currentPage : 'The MediX');
            return [
                'action_type' => 'reponse',
                'target' => '',
                'spoken_reply' => 'Vous êtes actuellement sur la page : ' . $titleInfo . '. Dites « lire la page » pour entendre tout son contenu.',
                'statut' => 'succes',
            ];
        }

        if (str_contains($norm, 'qui es tu') || str_contains($norm, 'que peux tu faire') || str_contains($norm, 'aide')) {
            return [
                'action_type' => 'lecture',
                'target' => 'help',
                'spoken_reply' => 'Je lis le site à haute voix et j’exécute vos commandes. Raccourcis : Alt R pour lire la page, Alt V pour parler, Alt S pour arrêter la lecture, Alt L pour écouter les liens, Alt A pour activer la lecture automatique.',
                'statut' => 'succes',
            ];
        }

        // 4. Conversational Health / Site Q&A ("talk with him")
        $conversational = self::askConversationalReply($cleanCmd, $role);
        return [
            'action_type' => 'reponse',
            'target' => '',
            'spoken_reply' => $conversational['text'],
            'statut' => $conversational['ok'] ? 'succes' : 'incompris',
        ];
    }

    private static function resolveRoleNavigationTarget(string $target, string $role): ?string
    {
        $available = [];
        foreach (MergedAuth::availableTasks() as $t) {
            $available[$t['task']] = $t['url'];
        }
        $taskMap = [
            'abdo_article' => 'abdo_article',
            'gabsi_community_and_forum' => 'gabsi_community_and_forum',
            'mezen_rendez_vous' => 'mezen_rendez_vous',
            'naim_doissier_medicale' => 'naim_doissier_medicale',
            'ramez_glycimie' => 'ramez_glycimie',
            'thamer_vaccination' => 'thamer_vaccination',
        ];
        foreach ($taskMap as $needle => $taskKey) {
            if (str_contains($target, 'page=' . $needle)) {
                return $available[$taskKey] ?? null;
            }
        }
        if (str_contains($target, 'controller=back') && $role !== 'admin') {
            return null;
        }
        return $target;
    }

    private static function askConversationalReply(string $prompt, string $role): array
    {
        $cfgFile = ROOT . '/app/config/HealthAi.php';
        $cfg = is_file($cfgFile) ? (require $cfgFile) : [];
        $url = trim((string) ($cfg['pollinations_url'] ?? 'https://text.pollinations.ai/'));
        $model = trim((string) ($cfg['pollinations_model'] ?? 'openai-fast'));

        if (function_exists('curl_init') && $url !== '') {
            try {
                $system = "Tu es l'assistant vocal accessible de la plateforme médicale The MediX pour les personnes aveugles ou malvoyantes. "
                    . "Réponds en français clair, naturel et bref (2 à 4 phrases maximum, sans formatage markdown ni astérisques) pour être lu facilement à haute voix. "
                    . "Rôle utilisateur : {$role}.";
                $body = json_encode([
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'private' => true,
                ], JSON_THROW_ON_ERROR);

                $ch = curl_init($url);
                if ($ch !== false) {
                    curl_setopt_array($ch, [
                        CURLOPT_POST => true,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_TIMEOUT => 8,
                        CURLOPT_CONNECTTIMEOUT => 4,
                        CURLOPT_HTTPHEADER => [
                            'Content-Type: application/json',
                            'Accept: application/json, text/plain;q=0.9',
                            'User-Agent: TheMediX-Voice/1.0',
                        ],
                        CURLOPT_POSTFIELDS => $body,
                    ]);
                    $raw = curl_exec($ch);
                    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if (is_string($raw) && $code >= 200 && $code < 300) {
                        $decoded = json_decode(trim($raw), true);
                        $text = is_array($decoded)
                            ? ($decoded['choices'][0]['message']['content'] ?? $decoded['content'] ?? $decoded['text'] ?? '')
                            : trim($raw);
                        $text = trim(strip_tags((string) $text));
                        $text = str_replace(['**', '__', '`', '#'], '', $text);
                        if ($text !== '') {
                            return ['ok' => true, 'text' => $text];
                        }
                    }
                }
            } catch (Throwable $e) {
                // Fallback below
            }
        }

        return [
            'ok' => false,
            'text' => 'Je n’ai pas reconnu de commande directe pour « ' . $prompt . ' ». '
                . 'Vous pouvez dire : « lire la page », « lire les liens », « ouvrir rendez-vous », « ouvrir glycémie », « ouvrir articles », « ouvrir vaccination », ou « aide ».',
        ];
    }

    private function requireApiAuth(): void
    {
        if (!MergedAuth::isAuthenticated()) {
            $this->json(['ok' => false, 'error' => 'Authentification requise.'], 401);
        }
    }

    private function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
