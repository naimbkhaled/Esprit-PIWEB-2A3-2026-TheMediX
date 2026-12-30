<?php

require_once ROOT . '/app/config/MergedAuthDatabase.php';

class MergedAuth
{
    private const DEMO_BYPASS_2FA_EMAILS = [
        'admin@bibli.test',
        'doctor@bibli.test',
        'patient@bibli.test',
    ];

    private const TASK_ROLES = [
        'Abdo' => ['admin', 'doctor', 'patient'],
        'Gabsi' => ['admin', 'patient'],
        'Mezen' => ['admin', 'doctor', 'patient'],
        'Naim' => ['admin', 'doctor', 'patient'],
        'Ramez' => ['admin', 'patient'],
        'Thamer' => ['admin', 'doctor', 'patient'],
    ];
    private const TASK_KEYS = [
        'Abdo' => 'abdo_article',
        'Gabsi' => 'gabsi_community_and_forum',
        'Mezen' => 'mezen_rendez_vous',
        'Naim' => 'naim_doissier_medicale',
        'Ramez' => 'ramez_glycimie',
        'Thamer' => 'thamer_vaccination',
    ];

    public static function authenticate(string $email, string $password): ?array
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT id, display_name, email, password_hash, role
             FROM users
             WHERE email = :email AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $user;
    }

    public static function resolveOAuthUser(
        string $provider,
        string $providerUserId,
        string $email,
        bool $verified,
        string $displayName = ''
    ): ?array {
        if (!in_array($provider, ['google', 'discord', 'github'], true)
            || $providerUserId === ''
            || strlen($providerUserId) > 255
            || !$verified
            || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        self::ensureAuthExtensionTables();
        $pdo = MergedAuthDatabase::get();
        $identity = $pdo->prepare(
            'SELECT u.id, u.display_name, u.email, u.password_hash, u.role
             FROM oauth_identities oi
             JOIN users u ON u.id = oi.user_id
             WHERE oi.provider = :provider AND oi.provider_user_id = :provider_user_id
             AND u.is_active = 1
             LIMIT 1'
        );
        $account = $pdo->prepare(
            'SELECT id, display_name, email, password_hash, role, is_active
             FROM users
             WHERE LOWER(email) = LOWER(:email) AND is_active = 1
             LIMIT 1'
        );

        for ($attempt = 0; $attempt < 2; $attempt++) {
            $identity->execute([
                'provider' => $provider,
                'provider_user_id' => $providerUserId,
            ]);
            $user = $identity->fetch();
            if ($user) {
                return $user;
            }

            try {
                $pdo->beginTransaction();

                $identity->execute([
                    'provider' => $provider,
                    'provider_user_id' => $providerUserId,
                ]);
                $user = $identity->fetch();
                if ($user) {
                    $pdo->commit();
                    return $user;
                }

                $account->execute(['email' => $email]);
                $user = $account->fetch();
                if (!$user) {
                    $name = trim(preg_replace('/[\p{C}]+/u', '', $displayName) ?? '');
                    if ($name === '') {
                        $name = (string) strstr($email, '@', true);
                    }
                    $name = mb_substr($name, 0, 100);
                    $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
                    $createAccount = $pdo->prepare(
                        'INSERT INTO users (display_name, email, password_hash, role, is_active)
                         VALUES (:display_name, :email, :password_hash, \'patient\', 1)'
                    );
                    $createAccount->execute([
                        'display_name' => $name,
                        'email' => $email,
                        'password_hash' => $passwordHash,
                    ]);
                    $user = [
                        'id' => (int) $pdo->lastInsertId(),
                        'display_name' => $name,
                        'email' => $email,
                        'password_hash' => $passwordHash,
                        'role' => 'patient',
                    ];
                }

                $link = $pdo->prepare(
                    'INSERT INTO oauth_identities (provider, provider_user_id, user_id)
                     VALUES (:provider, :provider_user_id, :user_id)'
                );
                $link->execute([
                    'provider' => $provider,
                    'provider_user_id' => $providerUserId,
                    'user_id' => (int) $user['id'],
                ]);
                $pdo->commit();
                return $user;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }
            }
        }

        return null;
    }

    public static function createPasswordReset(string $email): ?array
    {
        self::ensureAuthExtensionTables();
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'SELECT id, display_name, email
             FROM users
             WHERE LOWER(email) = LOWER(:email) AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id')
            ->execute(['user_id' => (int) $user['id']]);
        $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 60 MINUTE))'
        )->execute([
            'user_id' => (int) $user['id'],
            'token_hash' => hash('sha256', $token),
        ]);

        $user['token'] = $token;
        return $user;
    }

    public static function revokePasswordReset(string $token): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token)) {
            MergedAuthDatabase::get()->prepare('DELETE FROM password_resets WHERE token_hash = :token_hash')
                ->execute(['token_hash' => hash('sha256', $token)]);
        }
    }

    public static function isPasswordResetValid(string $token): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        self::ensureAuthExtensionTables();
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT 1
             FROM password_resets pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = :token_hash
             AND pr.expires_at > CURRENT_TIMESTAMP
             AND u.is_active = 1
             LIMIT 1'
        );
        $stmt->execute(['token_hash' => hash('sha256', $token)]);
        return (bool) $stmt->fetchColumn();
    }

    public static function resetPassword(string $token, string $password): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }

        self::ensureAuthExtensionTables();
        $pdo = MergedAuthDatabase::get();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT pr.user_id
                 FROM password_resets pr
                 JOIN users u ON u.id = pr.user_id
                 WHERE pr.token_hash = :token_hash
                 AND pr.expires_at > CURRENT_TIMESTAMP
                 AND u.is_active = 1
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute(['token_hash' => hash('sha256', $token)]);
            $userId = $stmt->fetchColumn();
            if ($userId === false) {
                $pdo->rollBack();
                return false;
            }

            $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :user_id')
                ->execute([
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'user_id' => (int) $userId,
                ]);
            $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id')
                ->execute(['user_id' => (int) $userId]);
            $pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function requiresTwoFactor(array $user): bool
    {
        $email = strtolower(trim((string) ($user['email'] ?? '')));
        return !in_array($email, self::DEMO_BYPASS_2FA_EMAILS, true);
    }

    public static function hasPendingTwoFactor(): bool
    {
        return isset($_SESSION['merged_pending_2fa_user_id'])
            && (int) $_SESSION['merged_pending_2fa_user_id'] > 0;
    }

    public static function clearPendingTwoFactor(): void
    {
        unset(
            $_SESSION['merged_pending_2fa_user_id'],
            $_SESSION['merged_pending_2fa_time'],
            $_SESSION['merged_pending_2fa_attempts'],
            $_SESSION['merged_pending_2fa_sent_at']
        );
    }

    public static function beginTwoFactor(array $user): bool
    {
        self::ensureAuthExtensionTables();
        session_regenerate_id(true);
        $_SESSION['merged_pending_2fa_user_id'] = (int) $user['id'];
        $_SESSION['merged_pending_2fa_time'] = time();
        $_SESSION['merged_pending_2fa_attempts'] = 0;

        return self::issueAndSendTwoFactorCode($user);
    }

    public static function pendingTwoFactorInfo(): array
    {
        if (!self::hasPendingTwoFactor()) {
            return [];
        }
        $user = self::findUserById((int) $_SESSION['merged_pending_2fa_user_id']);
        if (!$user) {
            return [];
        }
        $email = (string) $user['email'];
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $prefix = substr($local, 0, min(2, strlen($local)));
        $masked = $prefix . str_repeat('*', max(2, strlen($local) - strlen($prefix))) . ($domain !== '' ? '@' . $domain : '');
        $remaining = max(0, 300 - (time() - (int) ($_SESSION['merged_pending_2fa_time'] ?? time())));
        $cooldown = max(0, 60 - (time() - (int) ($_SESSION['merged_pending_2fa_sent_at'] ?? 0)));

        return [
            'masked_email' => $masked,
            'remaining_sec' => $remaining,
            'cooldown_sec' => $cooldown,
        ];
    }

    public static function resendTwoFactorCode(): array
    {
        if (!self::hasPendingTwoFactor() || time() - (int) ($_SESSION['merged_pending_2fa_time'] ?? 0) > 300) {
            self::clearPendingTwoFactor();
            return ['Session expirée. Veuillez vous reconnecter.'];
        }
        $user = self::findUserById((int) $_SESSION['merged_pending_2fa_user_id']);
        if (!$user || (int) $user['is_active'] !== 1) {
            self::clearPendingTwoFactor();
            return ['Compte introuvable ou désactivé.'];
        }
        $elapsed = time() - (int) ($_SESSION['merged_pending_2fa_sent_at'] ?? 0);
        if ($elapsed < 60) {
            $wait = 60 - $elapsed;
            return ["Veuillez patienter {$wait} s avant de renvoyer un code."];
        }
        if (!self::issueAndSendTwoFactorCode($user)) {
            require_once ROOT . '/app/controllers/MergedAuthMailer.php';
            return [MergedAuthMailer::lastUserFacingError()];
        }
        return [];
    }

    public static function verifyTwoFactorCode(string $code): array
    {
        if (!self::hasPendingTwoFactor() || time() - (int) ($_SESSION['merged_pending_2fa_time'] ?? 0) > 300) {
            self::clearPendingTwoFactor();
            return ['Session expirée. Veuillez vous reconnecter.'];
        }

        $_SESSION['merged_pending_2fa_attempts'] = (int) ($_SESSION['merged_pending_2fa_attempts'] ?? 0) + 1;
        if ($_SESSION['merged_pending_2fa_attempts'] > 5) {
            self::clearPendingTwoFactor();
            return ['Trop de tentatives. Veuillez vous reconnecter.'];
        }

        $clean = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($clean) !== 6) {
            return ['Le code doit contenir exactement 6 chiffres.'];
        }

        $userId = (int) $_SESSION['merged_pending_2fa_user_id'];
        $user = self::findUserById($userId);
        if (!$user || (int) $user['is_active'] !== 1) {
            self::clearPendingTwoFactor();
            return ['Compte introuvable ou désactivé.'];
        }

        self::ensureAuthExtensionTables();
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'SELECT id, code_hash, expires_at, attempts
             FROM login_codes
             WHERE user_id = :user_id
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch();
        if (!$row || (int) $row['expires_at'] <= time() || (int) $row['attempts'] >= 5) {
            return ['Code incorrect ou expiré.'];
        }

        $pdo->prepare('UPDATE login_codes SET attempts = attempts + 1 WHERE id = :id')
            ->execute(['id' => (int) $row['id']]);

        if (!password_verify($clean, (string) $row['code_hash'])) {
            return ['Code incorrect ou expiré.'];
        }

        $pdo->prepare('DELETE FROM login_codes WHERE user_id = :user_id')
            ->execute(['user_id' => $userId]);

        self::clearPendingTwoFactor();
        self::startSession($user);
        return [];
    }

    public static function registerAccount(array $post, ?array $proof = null): array
    {
        self::ensureAuthExtensionTables();
        $errors = [];

        $value = static fn(string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';
        $nom = $value('nom');
        $prenom = $value('prenom');
        $dateNaissance = $value('date_naissance');
        $genre = $value('genre');
        $email = strtolower($value('email'));
        $telephone = $value('telephone');
        $hebergement = $value('hebergement');
        $accountType = $value('role');
        $specialite = $value('specialite');
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $passwordConfirm = is_string($post['password_confirm'] ?? null) ? $post['password_confirm'] : '';
        $namePattern = "/^[\\p{L}][\\p{L} '\\-]{1,49}$/u";

        if (!preg_match($namePattern, $nom)) {
            $errors['nom'] = 'Nom invalide (2 à 50 caractères).';
        }
        if (!preg_match($namePattern, $prenom)) {
            $errors['prenom'] = 'Prénom invalide (2 à 50 caractères).';
        }

        $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateNaissance);
        $today = new DateTimeImmutable('today');
        if (
            !$birthDate
            || $birthDate->format('Y-m-d') !== $dateNaissance
            || $birthDate > $today
            || $birthDate->diff($today)->y > 120
        ) {
            $errors['date_naissance'] = 'Date de naissance invalide.';
        }

        if (!in_array($genre, ['homme', 'femme'], true)) {
            $errors['genre'] = 'Choisissez un genre.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if (!preg_match('/^(\+216)?[0-9]{8}$/', $telephone)) {
            $errors['telephone'] = 'Numéro invalide (8 chiffres, +216 accepté).';
        }
        if (mb_strlen($hebergement) > 150) {
            $errors['hebergement'] = 'Lieu d’hébergement trop long (150 caractères maximum).';
        }
        if (!in_array($accountType, ['client', 'medecin'], true)) {
            $errors['role'] = 'Type de compte invalide.';
        }
        if ($accountType === 'medecin' && !preg_match($namePattern, $specialite)) {
            $errors['specialite'] = 'Spécialité invalide.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        $proofMime = null;
        if ($accountType === 'medecin') {
            $uploadError = $proof['error'] ?? UPLOAD_ERR_NO_FILE;
            $tmpPath = is_array($proof) && is_string($proof['tmp_name'] ?? null) ? $proof['tmp_name'] : '';
            if ($uploadError === UPLOAD_ERR_NO_FILE) {
                $errors['preuve_identite'] = 'Ajoutez votre justificatif de médecin certifié.';
            } elseif (
                $uploadError !== UPLOAD_ERR_OK
                || $tmpPath === ''
                || !is_uploaded_file($tmpPath)
                || ($proof['size'] ?? 0) > 5 * 1024 * 1024
            ) {
                $errors['preuve_identite'] = 'Fichier invalide ou supérieur à 5 Mo.';
            } else {
                $proofMime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
                if (!in_array($proofMime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                    $errors['preuve_identite'] = 'Formats acceptés : PDF, JPG, PNG.';
                }
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        $pdo = MergedAuthDatabase::get();
        $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $dup->execute(['email' => $email]);
        if ($dup->fetch()) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            return $errors;
        }

        $proofName = null;
        $uploadPath = null;
        if ($accountType === 'medecin') {
            $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$proofMime] ?? 'bin';
            $proofName = bin2hex(random_bytes(12)) . '.' . $ext;
            $uploadDir = ROOT . '/storage/uploads';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
                return ['preuve_identite' => 'Le justificatif n’a pas pu être enregistré.'];
            }
            $uploadPath = $uploadDir . DIRECTORY_SEPARATOR . $proofName;
            if (!move_uploaded_file((string) $proof['tmp_name'], $uploadPath)) {
                return ['preuve_identite' => 'Le justificatif n’a pas pu être enregistré.'];
            }
        }

        $displayName = trim($prenom . ' ' . $nom);
        $mergedRole = $accountType === 'medecin' ? 'doctor' : 'patient';
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        require_once ROOT . '/app/models/MergedUserModel.php';
        $userModel = new MergedUserModel(
            null,
            $nom,
            $prenom,
            $displayName,
            $dateNaissance,
            $genre,
            $email,
            $telephone,
            $hebergement,
            $mergedRole,
            $accountType === 'medecin' ? $specialite : '',
            $passwordHash,
            true
        );

        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO users (display_name, email, password_hash, role, is_active)
                 VALUES (:display_name, :email, :password_hash, :role, 1)'
            )->execute([
                'display_name' => $userModel->getDisplayName(),
                'email' => $userModel->getEmail(),
                'password_hash' => $userModel->getPasswordHash(),
                'role' => $userModel->getRole(),
            ]);
            $userId = (int) $pdo->lastInsertId();
            $userModel->setId($userId);

            $pdo->prepare(
                'INSERT INTO user_profiles
                 (user_id, nom, prenom, date_naissance, genre, telephone, hebergement, account_type, specialite, preuve_identite, doctor_status)
                 VALUES (:user_id, :nom, :prenom, :date_naissance, :genre, :telephone, :hebergement, :account_type, :specialite, :preuve_identite, :doctor_status)'
            )->execute([
                'user_id' => $userId,
                'nom' => $nom,
                'prenom' => $prenom,
                'date_naissance' => $dateNaissance,
                'genre' => $genre,
                'telephone' => $telephone,
                'hebergement' => $hebergement !== '' ? $hebergement : null,
                'account_type' => $accountType,
                'specialite' => $accountType === 'medecin' ? $specialite : null,
                'preuve_identite' => $proofName,
                'doctor_status' => $accountType === 'medecin' ? 'valide' : null,
            ]);

            self::provisionTaskLinksForUser(
                $pdo,
                $userId,
                $mergedRole,
                $nom,
                $prenom,
                $email,
                $passwordHash,
                $dateNaissance,
                $telephone,
                $hebergement,
                $specialite
            );

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($uploadPath !== null && is_file($uploadPath)) {
                @unlink($uploadPath);
            }
            error_log('Merged registration failed: ' . $exception->getMessage());
            return ['general' => 'Une erreur est survenue lors de la création du compte.'];
        }

        return [];
    }

    public static function needsOAuthProfileCompletion(): bool
    {
        if (!self::isAuthenticated() || self::role() !== 'patient') {
            return false;
        }

        $pdo = MergedAuthDatabase::get();
        $userId = (int) $_SESSION['merged_user_id'];
        $oauth = $pdo->prepare('SELECT 1 FROM oauth_identities WHERE user_id = :user_id LIMIT 1');
        $oauth->execute(['user_id' => $userId]);
        if (!$oauth->fetchColumn()) {
            return false;
        }

        $task = $pdo->prepare(
            'SELECT 1 FROM task_links WHERE user_id = :user_id AND task = \'mezen_rendez_vous\' LIMIT 1'
        );
        $task->execute(['user_id' => $userId]);
        return !$task->fetchColumn();
    }

    public static function completeOAuthPatientProfile(array $post): array
    {
        if (!self::needsOAuthProfileCompletion()) {
            return ['general' => 'Aucune inscription MediX OAuth à compléter.'];
        }

        $value = static fn(string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';
        $nom = $value('nom');
        $prenom = $value('prenom');
        $dateNaissance = $value('date_naissance');
        $genre = $value('genre');
        $telephone = $value('telephone');
        $hebergement = $value('hebergement');
        $namePattern = "/^[\\p{L}][\\p{L} '\\-]{1,49}$/u";
        $errors = [];

        if (!preg_match($namePattern, $nom)) {
            $errors['nom'] = 'Nom invalide (2 à 50 caractères).';
        }
        if (!preg_match($namePattern, $prenom)) {
            $errors['prenom'] = 'Prénom invalide (2 à 50 caractères).';
        }

        $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateNaissance);
        $today = new DateTimeImmutable('today');
        if (
            !$birthDate
            || $birthDate->format('Y-m-d') !== $dateNaissance
            || $birthDate > $today
            || $birthDate->diff($today)->y > 120
        ) {
            $errors['date_naissance'] = 'Date de naissance invalide.';
        }
        if (!in_array($genre, ['homme', 'femme'], true)) {
            $errors['genre'] = 'Choisissez un genre.';
        }
        if (!preg_match('/^(\\+216)?[0-9]{8}$/', $telephone)) {
            $errors['telephone'] = 'Numéro invalide (8 chiffres, +216 accepté).';
        }
        if (mb_strlen($hebergement) > 150) {
            $errors['hebergement'] = 'Lieu d’hébergement trop long (150 caractères maximum).';
        }
        if ($errors !== []) {
            return $errors;
        }

        self::ensureAuthExtensionTables();
        $pdo = MergedAuthDatabase::get();
        $userId = (int) $_SESSION['merged_user_id'];
        $userQuery = $pdo->prepare(
            'SELECT id, email, password_hash, role
             FROM users
             WHERE id = :id AND is_active = 1
             LIMIT 1'
        );
        $userQuery->execute(['id' => $userId]);
        $user = $userQuery->fetch();
        if (!$user || $user['role'] !== 'patient') {
            return ['general' => 'Le compte MediX est introuvable ou ne peut pas être inscrit comme patient.'];
        }

        $displayName = trim($prenom . ' ' . $nom);
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'INSERT INTO user_profiles
                 (user_id, nom, prenom, date_naissance, genre, telephone, hebergement, account_type, specialite, preuve_identite, doctor_status)
                 VALUES (:user_id, :nom, :prenom, :date_naissance, :genre, :telephone, :hebergement, \'client\', NULL, NULL, NULL)'
            )->execute([
                'user_id' => $userId,
                'nom' => $nom,
                'prenom' => $prenom,
                'date_naissance' => $dateNaissance,
                'genre' => $genre,
                'telephone' => $telephone,
                'hebergement' => $hebergement !== '' ? $hebergement : null,
            ]);
            $pdo->prepare('UPDATE users SET display_name = :display_name WHERE id = :id')
                ->execute(['display_name' => $displayName, 'id' => $userId]);

            self::provisionTaskLinksForUser(
                $pdo,
                $userId,
                'patient',
                $nom,
                $prenom,
                (string) $user['email'],
                (string) $user['password_hash'],
                $dateNaissance,
                $telephone,
                $hebergement,
                '',
                false
            );
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('OAuth patient provisioning failed: ' . $exception->getMessage());
            return ['general' => 'Une erreur est survenue lors de la préparation des applications MediX. Réessayez.'];
        }

        $_SESSION['merged_name'] = $displayName;
        return [];
    }

    public static function startSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['merged_user_id'] = (int) $user['id'];
        $_SESSION['merged_name'] = (string) $user['display_name'];
        $_SESSION['merged_email'] = (string) $user['email'];
        $_SESSION['merged_role'] = (string) $user['role'];
        $_SESSION['merged_last_activity'] = time();
        unset($_SESSION['merged_csrf']);
    }

    public static function isAuthenticated(): bool
    {
        return isset($_SESSION['merged_user_id'], $_SESSION['merged_role'])
            && (int) $_SESSION['merged_user_id'] > 0;
    }

    public static function requireLogin(): void
    {
        if (!self::isAuthenticated()) {
            self::redirect('index.php?page=login');
        }

        if (time() - (int) ($_SESSION['merged_last_activity'] ?? 0) > 3600) {
            self::clearSession();
            self::redirect('index.php?page=login&expired=1');
        }

        $_SESSION['merged_last_activity'] = time();
    }

    public static function role(): string
    {
        return (string) ($_SESSION['merged_role'] ?? '');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['merged_csrf'])) {
            $_SESSION['merged_csrf'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['merged_csrf'];
    }

    public static function validCsrf(?string $token): bool
    {
        return $token !== null
            && isset($_SESSION['merged_csrf'])
            && hash_equals((string) $_SESSION['merged_csrf'], $token);
    }

    public static function logout(): void
    {
        self::clearSession();
        self::redirect('index.php?page=login');
    }

    public static function authorizeTask(string $page, string $controllerClass, string $requestedAction): void
    {
        self::requireLogin();

        if (self::redirectLegacyAuth($page, $controllerClass, $requestedAction)) {
            return;
        }

        $role = self::role();
        if (!isset(self::TASK_ROLES[$page]) || !in_array($role, self::TASK_ROLES[$page], true)) {
            self::forbidden();
        }

        $task = self::TASK_KEYS[$page] ?? strtolower($page);
        $link = self::taskLink((int) $_SESSION['merged_user_id'], $task);
        if (!$link) {
            self::forbidden();
        }

        if ($page === 'Abdo') {
            if ($role === 'patient') {
                if ($controllerClass !== 'AbdoArticleController'
                    || !in_array($requestedAction, ['index', 'show'], true)) {
                    self::forbidden();
                }
                unset($_SESSION['admin_id'], $_SESSION['doctor_id']);
            } else {
                if (($role === 'admin' && str_starts_with($controllerClass, 'AbdoDoctor'))
                    || ($role === 'doctor' && str_starts_with($controllerClass, 'AbdoAdmin'))) {
                    self::forbidden();
                }
                if (empty($link['task_user_id'])) {
                    self::forbidden();
                }
                unset($_SESSION['admin_id'], $_SESSION['doctor_id']);
                if ($role === 'admin') {
                    $_SESSION['admin_id'] = (int) $link['task_user_id'];
                } else {
                    $_SESSION['doctor_id'] = (int) $link['task_user_id'];
                }
            }
        } elseif ($page === 'Gabsi') {
            $isAdminController = $controllerClass === 'GabsiAdminController';
            if (($role === 'admin') !== $isAdminController || empty($link['task_user_id'])) {
                self::forbidden();
            }
            unset($_SESSION['admin_id'], $_SESSION['patient_id']);
            $_SESSION[$role === 'admin' ? 'admin_id' : 'patient_id'] = (int) $link['task_user_id'];
            $_SESSION['role'] = $role;
        } elseif ($page === 'Mezen') {
            if (empty($link['task_user_id'])) {
                self::forbidden();
            }
            $localRole = $role === 'doctor' ? 'medecin' : $role;
            $_SESSION['user_id'] = (int) $link['task_user_id'];
            $_SESSION['role'] = $localRole;
            $_SESSION['user_nom'] = self::familyName();
            $_SESSION['user_prenom'] = self::givenName();
            $_SESSION['user_email'] = (string) $_SESSION['merged_email'];
        } elseif ($page === 'Naim') {
            if (empty($link['task_user_id'])) {
                self::forbidden();
            }
            $_SESSION['user_id'] = (int) $link['task_user_id'];
            $_SESSION['role'] = $role === 'patient' ? 'user' : $role;
        } elseif ($page === 'Ramez') {
            $isBackController = str_starts_with($controllerClass, 'RamezBack');
            if (($role === 'admin') !== $isBackController) {
                self::forbidden();
            }
            if ($role === 'patient' && !self::linkedResources(5)) {
                self::forbidden();
            }
        } elseif ($page === 'Thamer') {
            $space = $role === 'doctor' ? 'doctor' : $role;
            $_GET['space'] = $space;
            if ($role === 'patient') {
                $resources = self::linkedResources(6);
                if (!$resources) {
                    self::forbidden();
                }
                $_SESSION['pid'] = $resources[0];
                unset($_GET['pid']);
            } else {
                unset($_SESSION['pid']);
            }
        }
    }

    public static function linkedResources(int $taskNumber): array
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT resource_id
             FROM task_resources
             WHERE user_id = :user_id AND task = :task
             ORDER BY resource_id'
        );
        $stmt->execute([
            'user_id' => (int) ($_SESSION['merged_user_id'] ?? 0),
            'task' => 'tache' . $taskNumber,
        ]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public static function ownsResource(int $taskNumber, int $resourceId): bool
    {
        return in_array($resourceId, self::linkedResources($taskNumber), true);
    }

    public static function linkResource(int $taskNumber, int $resourceId): void
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'INSERT INTO task_resources (user_id, task, resource_id)
             VALUES (:user_id, :task, :resource_id)'
        );
        $stmt->execute([
            'user_id' => (int) $_SESSION['merged_user_id'],
            'task' => 'tache' . $taskNumber,
            'resource_id' => $resourceId,
        ]);
    }

    public static function unlinkResource(int $taskNumber, int $resourceId): void
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'DELETE FROM task_resources
             WHERE user_id = :user_id AND task = :task AND resource_id = :resource_id'
        );
        $stmt->execute([
            'user_id' => (int) $_SESSION['merged_user_id'],
            'task' => 'tache' . $taskNumber,
            'resource_id' => $resourceId,
        ]);
    }

    public static function availableTasks(): array
    {
        $taskLinks = self::taskLinksForUser((int) $_SESSION['merged_user_id']);
        $role = self::role();
        $definitions = [
            'abdo_article' => [
                'label' => 'Articles de santé',
                'icon' => 'activity',
                'admin' => 'index.php?page=abdo_article&controller=adminarticle&action=index',
                'doctor' => 'index.php?page=abdo_article&controller=doctor&action=articles',
                'patient' => 'index.php?page=abdo_article&controller=article&action=index',
            ],
            'gabsi_community_and_forum' => [
                'label' => 'Communauté santé',
                'icon' => 'chat',
                'admin' => 'index.php?page=gabsi_community_and_forum&controller=admin&action=dashboard',
                'patient' => 'index.php?page=gabsi_community_and_forum&controller=groupe&action=index',
            ],
            'mezen_rendez_vous' => [
                'label' => 'Rendez-vous & Ordonnances',
                'icon' => 'stethoscope',
                'admin' => 'index.php?page=mezen_rendez_vous&controller=admindashboard&action=index',
                'doctor' => 'index.php?page=mezen_rendez_vous&controller=doctordashboard&action=index',
                'patient' => 'index.php?page=mezen_rendez_vous&controller=patientdashboard&action=index',
            ],
            'naim_doissier_medicale' => [
                'label' => 'Dossiers & Portail santé',
                'icon' => 'heart',
                'admin' => 'index.php?page=naim_doissier_medicale&action=home',
                'doctor' => 'index.php?page=naim_doissier_medicale&action=home',
                'patient' => 'index.php?page=naim_doissier_medicale&action=home',
            ],
            'ramez_glycimie' => [
                'label' => 'Suivi glycémique',
                'icon' => 'activity',
                'admin' => 'index.php?page=ramez_glycimie&controller=backstat&action=index',
                'patient' => 'index.php?page=ramez_glycimie&controller=frontcarnet&action=index',
            ],
            'thamer_vaccination' => [
                'label' => 'Vaccinations',
                'icon' => 'shield',
                'admin' => 'index.php?page=thamer_vaccination&space=admin&tache_page=overview',
                'doctor' => 'index.php?page=thamer_vaccination&space=doctor&tache_page=overview',
                'patient' => 'index.php?page=thamer_vaccination&space=patient&tache_page=carnet',
            ],
        ];

        $available = [];
        foreach ($definitions as $task => $definition) {
            if (isset($taskLinks[$task]) && isset($definition[$role])) {
                $available[] = [
                    'task' => $task,
                    'label' => $definition['label'],
                    'icon' => $definition['icon'],
                    'url' => $definition[$role],
                ];
            }
        }
        return $available;
    }

    private static function taskLink(int $userId, string $task): ?array
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT task_user_id
             FROM task_links
             WHERE user_id = :user_id AND task = :task
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'task' => $task]);
        $link = $stmt->fetch();
        return $link ?: null;
    }

    private static function taskLinksForUser(int $userId): array
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT task FROM task_links WHERE user_id = :user_id'
        );
        $stmt->execute(['user_id' => $userId]);
        return array_fill_keys($stmt->fetchAll(PDO::FETCH_COLUMN), true);
    }

    private static function redirectLegacyAuth(string $page, string $controllerClass, string $action): bool
    {
        $isLegacyLogin = ($page === 'Gabsi' && $controllerClass === 'GabsiAdminController'
                && in_array($action, ['login', 'logout'], true))
            || ($page === 'Mezen' && $controllerClass === 'MezenAuthController'
                && in_array($action, ['loginForm', 'login', 'registerForm', 'register', 'logout'], true))
            || ($page === 'Naim' && in_array($action, [
                'login', 'register', 'logout', 'forgot', 'reset', 'verify2fa',
            ], true));

        if (!$isLegacyLogin) {
            return false;
        }

        self::redirect($action === 'logout'
            ? 'index.php?page=logout'
            : 'index.php?page=login');
    }

    private static function givenName(): string
    {
        $parts = preg_split('/\s+/', trim((string) ($_SESSION['merged_name'] ?? '')), 2);
        return $parts[0] ?? '';
    }

    private static function familyName(): string
    {
        $parts = preg_split('/\s+/', trim((string) ($_SESSION['merged_name'] ?? '')), 2);
        return $parts[1] ?? '';
    }

    private static function forbidden(): void
    {
        http_response_code(403);
        echo '403 - Accès refusé pour ce rôle.';
        exit;
    }

    private static function findUserById(int $userId): ?array
    {
        $stmt = MergedAuthDatabase::get()->prepare(
            'SELECT id, display_name, email, password_hash, role, is_active
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function issueAndSendTwoFactorCode(array $user): bool
    {
        require_once ROOT . '/app/controllers/MergedAuthMailer.php';
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $pdo = MergedAuthDatabase::get();
        $userId = (int) $user['id'];

        $pdo->prepare('DELETE FROM login_codes WHERE user_id = :user_id')
            ->execute(['user_id' => $userId]);
        $pdo->prepare(
            'INSERT INTO login_codes (user_id, code_hash, expires_at, attempts)
             VALUES (:user_id, :code_hash, :expires_at, 0)'
        )->execute([
            'user_id' => $userId,
            'code_hash' => password_hash($code, PASSWORD_DEFAULT),
            'expires_at' => time() + 300,
        ]);

        $_SESSION['merged_pending_2fa_sent_at'] = time();
        return MergedAuthMailer::sendTwoFactorCode($user, $code);
    }

    private static function ensureAuthExtensionTables(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $pdo = MergedAuthDatabase::get();
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS password_resets (
               id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
               user_id INT UNSIGNED NOT NULL,
               token_hash CHAR(64) NOT NULL UNIQUE,
               expires_at DATETIME NOT NULL,
               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
               KEY idx_merged_password_resets_user (user_id),
               CONSTRAINT fk_merged_password_resets_user
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS oauth_identities (
               provider VARCHAR(16) NOT NULL,
               provider_user_id VARCHAR(255) NOT NULL,
               user_id INT UNSIGNED NOT NULL,
               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
               PRIMARY KEY (provider, provider_user_id),
               UNIQUE KEY uq_merged_oauth_user_provider (user_id, provider),
               CONSTRAINT fk_merged_oauth_identity_user
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS user_profiles (
               user_id INT UNSIGNED PRIMARY KEY,
               nom VARCHAR(50) NOT NULL,
               prenom VARCHAR(50) NOT NULL,
               date_naissance DATE NOT NULL,
               genre ENUM(\'homme\', \'femme\') NOT NULL,
               telephone VARCHAR(15) NOT NULL,
               hebergement VARCHAR(150) NULL,
               account_type ENUM(\'client\', \'medecin\') NOT NULL DEFAULT \'client\',
               specialite VARCHAR(80) NULL,
               preuve_identite VARCHAR(255) NULL,
               doctor_status ENUM(\'en_attente\', \'valide\', \'refuse\') NULL DEFAULT NULL,
               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
               CONSTRAINT fk_merged_user_profiles_user
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS login_codes (
               id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
               user_id INT UNSIGNED NOT NULL,
               code_hash VARCHAR(255) NOT NULL,
               expires_at INT UNSIGNED NOT NULL,
               attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
               created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
               KEY idx_merged_login_codes_user (user_id),
               CONSTRAINT fk_merged_login_codes_user
                 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
             ) ENGINE=InnoDB'
        );
        $done = true;
    }

    private static function subDb(string $dbName): PDO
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

    private static function makeUniqueValue(PDO $db, string $table, string $column, string $seed, int $maxLen): string
    {
        $base = strtolower((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', $seed));
        $base = trim(substr($base, 0, max(4, $maxLen - 6)), '_');
        if ($base === '') {
            $base = 'user';
        }
        $candidate = substr($base, 0, $maxLen);
        $stmt = $db->prepare("SELECT 1 FROM {$table} WHERE {$column} = :val LIMIT 1");
        for ($i = 0; $i < 15; $i++) {
            $stmt->execute(['val' => $candidate]);
            if (!$stmt->fetchColumn()) {
                return $candidate;
            }
            $candidate = substr($base, 0, max(1, $maxLen - 5)) . random_int(100, 9999);
        }
        return substr($base, 0, max(1, $maxLen - 6)) . substr((string) time(), -6);
    }

    private static function provisionTaskLinksForUser(
        PDO $authPdo,
        int $userId,
        string $mergedRole,
        string $nom,
        string $prenom,
        string $email,
        string $passwordHash,
        string $dateNaissance,
        string $telephone,
        string $hebergement,
        string $specialite,
        bool $createPatientHealthResources = true
    ): void {
        $displayName = trim($prenom . ' ' . $nom);
        $insertLink = $authPdo->prepare(
            'INSERT INTO task_links (user_id, task, task_user_id)
             VALUES (:user_id, :task, :task_user_id)
             ON DUPLICATE KEY UPDATE task_user_id = VALUES(task_user_id)'
        );
        $insertRes = $authPdo->prepare(
            'INSERT IGNORE INTO task_resources (user_id, task, resource_id)
             VALUES (:user_id, :task, :resource_id)'
        );

        // Tache 3 (medix): doctor & patient
        $medixDb = self::subDb('medix');
        $medixRole = $mergedRole === 'doctor' ? 'medecin' : 'patient';
        $mFind = $medixDb->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $mFind->execute(['email' => $email]);
        $medixUserId = (int) $mFind->fetchColumn();
        if ($medixUserId <= 0) {
            $medixDb->prepare(
                'INSERT INTO users (nom, prenom, email, mot_de_passe, role, telephone, statut)
                 VALUES (:nom, :prenom, :email, :mot_de_passe, :role, :telephone, \'actif\')'
            )->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'mot_de_passe' => $passwordHash,
                'role' => $medixRole,
                'telephone' => $telephone,
            ]);
            $medixUserId = (int) $medixDb->lastInsertId();
        }
        if ($mergedRole === 'doctor') {
            $mMed = $medixDb->prepare('SELECT 1 FROM medecins WHERE user_id = :id');
            $mMed->execute(['id' => $medixUserId]);
            if (!$mMed->fetchColumn()) {
                $medixDb->prepare(
                    'INSERT INTO medecins (user_id, specialite, numero_ordre, cabinet)
                     VALUES (:user_id, :specialite, :numero_ordre, :cabinet)'
                )->execute([
                    'user_id' => $medixUserId,
                    'specialite' => $specialite !== '' ? $specialite : 'Médecine générale',
                    'numero_ordre' => 'MED-' . $medixUserId,
                    'cabinet' => $hebergement !== '' ? $hebergement : 'Cabinet MediX',
                ]);
            }
        } else {
            $mPat = $medixDb->prepare('SELECT 1 FROM patients WHERE user_id = :id');
            $mPat->execute(['id' => $medixUserId]);
            if (!$mPat->fetchColumn()) {
                $medixDb->prepare(
                    'INSERT INTO patients (user_id, date_naissance, groupe_sanguin, allergies)
                     VALUES (:user_id, :date_naissance, NULL, NULL)'
                )->execute([
                    'user_id' => $medixUserId,
                    'date_naissance' => $dateNaissance,
                ]);
            }
        }
        $insertLink->execute(['user_id' => $userId, 'task' => 'mezen_rendez_vous', 'task_user_id' => $medixUserId]);

        // Tache 1 (medix.doctors) for doctor
        if ($mergedRole === 'doctor') {
            $dFind = $medixDb->prepare('SELECT id FROM doctors WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $dFind->execute(['email' => $email]);
            $doctorPortalId = (int) $dFind->fetchColumn();
            if ($doctorPortalId <= 0) {
                $medixDb->prepare('INSERT INTO doctors (nom_complet, email) VALUES (:nom_complet, :email)')
                    ->execute(['nom_complet' => $displayName, 'email' => $email]);
                $doctorPortalId = (int) $medixDb->lastInsertId();
            }
            $insertLink->execute(['user_id' => $userId, 'task' => 'abdo_article', 'task_user_id' => $doctorPortalId]);
        }

        // Tache 4 (bibli.users): doctor & user
        $bibliDb = self::subDb('bibli');
        $bFind = $bibliDb->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $bFind->execute(['email' => $email]);
        $bibliUserId = (int) $bFind->fetchColumn();
        if ($bibliUserId <= 0) {
            $bibliUsername = self::makeUniqueValue($bibliDb, 'users', 'username', $prenom . '_' . $nom, 50);
            $bibliDb->prepare(
                'INSERT INTO users (username, email, password, role, is_active)
                 VALUES (:username, :email, :password, :role, 1)'
            )->execute([
                'username' => $bibliUsername,
                'email' => $email,
                'password' => $passwordHash,
                'role' => $mergedRole === 'doctor' ? 'doctor' : 'user',
            ]);
            $bibliUserId = (int) $bibliDb->lastInsertId();
        }
        $insertLink->execute(['user_id' => $userId, 'task' => 'naim_doissier_medicale', 'task_user_id' => $bibliUserId]);

        // Tache 2, 5 for patient; Tache 6 for both
        if ($mergedRole === 'patient') {
            $insertLink->execute(['user_id' => $userId, 'task' => 'abdo_article', 'task_user_id' => null]);

            $hcDb = self::subDb('healthconnect');
            $hFind = $hcDb->prepare('SELECT id FROM user WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $hFind->execute(['email' => $email]);
            $hcUserId = (int) $hFind->fetchColumn();
            if ($hcUserId <= 0) {
                $identifiant = self::makeUniqueValue($hcDb, 'user', 'identifiant', $prenom . '_' . $nom, 30);
                $hcDb->prepare(
                    'INSERT INTO user (nom, prenom, email, identifiant, mot_de_passe, role)
                     VALUES (:nom, :prenom, :email, :identifiant, :mot_de_passe, \'patient\')'
                )->execute([
                    'nom' => mb_substr($nom, 0, 50),
                    'prenom' => mb_substr($prenom, 0, 50),
                    'email' => mb_substr($email, 0, 100),
                    'identifiant' => $identifiant,
                    'mot_de_passe' => $passwordHash,
                ]);
                $hcUserId = (int) $hcDb->lastInsertId();
            }
            $insertLink->execute(['user_id' => $userId, 'task' => 'gabsi_community_and_forum', 'task_user_id' => $hcUserId]);

            if ($createPatientHealthResources) {
                $glyDb = self::subDb('medix_glycemie');
                $glyDb->prepare(
                    'INSERT INTO carnet_glycemique (patient_nom, type_diabete, objectif_min, objectif_max, remarques)
                     VALUES (:patient_nom, \'Type 2\', 0.70, 1.20, :remarques)'
                )->execute([
                    'patient_nom' => mb_substr($displayName, 0, 100),
                    'remarques' => 'Carnet initial créé lors de l’inscription : ' . $email,
                ]);
                $carnetId = (int) $glyDb->lastInsertId();
                $insertLink->execute(['user_id' => $userId, 'task' => 'ramez_glycimie', 'task_user_id' => null]);
                $insertRes->execute(['user_id' => $userId, 'task' => 'tache5', 'resource_id' => $carnetId]);

                $vacDb = self::subDb('vaccin');
                $vacDb->prepare(
                    'INSERT INTO patient (nom, prenom, naissance, telephone)
                     VALUES (:nom, :prenom, :naissance, :telephone)'
                )->execute([
                    'nom' => mb_substr($nom, 0, 50),
                    'prenom' => mb_substr($prenom, 0, 50),
                    'naissance' => $dateNaissance,
                    'telephone' => mb_substr($telephone, 0, 15),
                ]);
                $vacPatientId = (int) $vacDb->lastInsertId();
                $vacDb->prepare(
                    'INSERT INTO carnet (patient_id, groupe, allergies)
                     VALUES (:patient_id, \'O+\', NULL)'
                )->execute(['patient_id' => $vacPatientId]);
                $insertLink->execute(['user_id' => $userId, 'task' => 'thamer_vaccination', 'task_user_id' => null]);
                $insertRes->execute(['user_id' => $userId, 'task' => 'tache6', 'resource_id' => $vacPatientId]);
            }
        } else {
            $insertLink->execute(['user_id' => $userId, 'task' => 'thamer_vaccination', 'task_user_id' => null]);
        }
    }

    private static function clearSession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    private static function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
