<?php

require_once ROOT . '/app/controllers/MergedAuth.php';
require_once ROOT . '/app/controllers/MergedAuthOAuth.php';
require_once ROOT . '/app/controllers/MergedAuthMailer.php';

class MergedAuthController
{
    public function loginForm(): void
    {
        if (MergedAuth::isAuthenticated()) {
            header('Location: index.php?page=dashboard');
            exit;
        }
        if (MergedAuth::hasPendingTwoFactor()) {
            header('Location: index.php?page=verify2fa');
            exit;
        }

        $errors = $_SESSION['merged_auth_errors'] ?? [];
        $old = $_SESSION['merged_auth_old'] ?? [];
        unset($_SESSION['merged_auth_errors'], $_SESSION['merged_auth_old']);
        $csrfToken = MergedAuth::csrfToken();
        $providers = MergedAuthOAuth::providers();
        require ROOT . '/app/views/auth/login.php';
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode POST requise');
        }

        if (!MergedAuth::validCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            $_SESSION['merged_auth_errors'] = ['La session a expiré. Rechargez la page et réessayez.'];
            header('Location: index.php?page=login');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $_SESSION['merged_auth_old'] = ['email' => $email];
            $_SESSION['merged_auth_errors'] = ['Saisissez une adresse e-mail valide et votre mot de passe.'];
            header('Location: index.php?page=login');
            exit;
        }
        $user = MergedAuth::authenticate($email, $password);

        if (!$user) {
            $_SESSION['merged_auth_old'] = ['email' => $email];
            $_SESSION['merged_auth_errors'] = ['Adresse e-mail ou mot de passe incorrect.'];
            header('Location: index.php?page=login');
            exit;
        }

        if (MergedAuth::requiresTwoFactor($user)) {
            $sent = MergedAuth::beginTwoFactor($user);
            if (!$sent) {
                $_SESSION['merged_2fa_errors'] = [MergedAuthMailer::lastUserFacingError()];
            }
            header('Location: index.php?page=verify2fa');
            exit;
        }

        MergedAuth::startSession($user);
        header('Location: index.php?page=dashboard');
        exit;
    }

    public function registerForm(): void
    {
        if (MergedAuth::isAuthenticated()) {
            header('Location: index.php?page=dashboard');
            exit;
        }

        $errors = $_SESSION['merged_reg_errors'] ?? [];
        $old = $_SESSION['merged_reg_old'] ?? [];
        unset($_SESSION['merged_reg_errors'], $_SESSION['merged_reg_old']);
        $csrfToken = MergedAuth::csrfToken();
        require ROOT . '/app/views/auth/register.php';
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode POST requise');
        }

        if (!MergedAuth::validCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            $_SESSION['merged_reg_errors'] = ['general' => 'La session a expiré. Rechargez la page et réessayez.'];
            header('Location: index.php?page=register');
            exit;
        }

        $errors = MergedAuth::registerAccount($_POST, $_FILES['preuve_identite'] ?? null);
        if ($errors !== []) {
            $old = [];
            foreach (['role', 'nom', 'prenom', 'date_naissance', 'genre', 'email', 'telephone', 'hebergement', 'specialite'] as $field) {
                $old[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
            $_SESSION['merged_reg_old'] = $old;
            $_SESSION['merged_reg_errors'] = $errors;
            header('Location: index.php?page=register');
            exit;
        }

        header('Location: index.php?page=login&registered=1');
        exit;
    }

    public function oauthProfileForm(): void
    {
        if (!MergedAuth::isAuthenticated()) {
            header('Location: index.php?page=login');
            exit;
        }
        if (!MergedAuth::needsOAuthProfileCompletion()) {
            header('Location: index.php?page=dashboard');
            exit;
        }

        $errors = $_SESSION['oauth_profile_errors'] ?? [];
        $old = $_SESSION['oauth_profile_old'] ?? [];
        unset($_SESSION['oauth_profile_errors'], $_SESSION['oauth_profile_old']);
        $nameParts = preg_split('/\\s+/u', trim((string) ($_SESSION['merged_name'] ?? '')), 2) ?: [];
        $old = array_merge([
            'prenom' => $nameParts[0] ?? '',
            'nom' => $nameParts[1] ?? '',
        ], $old);
        $csrfToken = MergedAuth::csrfToken();
        require ROOT . '/app/views/auth/oauth-profile.php';
    }

    public function completeOAuthProfile(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode POST requise');
        }
        if (!MergedAuth::isAuthenticated()) {
            header('Location: index.php?page=login');
            exit;
        }
        if (!MergedAuth::validCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            $_SESSION['oauth_profile_errors'] = ['general' => 'La session a expiré. Rechargez la page et réessayez.'];
            header('Location: index.php?page=oauthprofile');
            exit;
        }

        $errors = MergedAuth::completeOAuthPatientProfile($_POST);
        if ($errors !== []) {
            $old = [];
            foreach (['nom', 'prenom', 'date_naissance', 'genre', 'telephone', 'hebergement'] as $field) {
                $old[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
            }
            $_SESSION['oauth_profile_old'] = $old;
            $_SESSION['oauth_profile_errors'] = $errors;
            header('Location: index.php?page=oauthprofile');
            exit;
        }

        header('Location: index.php?page=dashboard');
        exit;
    }

    public function verifyTwoFactorForm(): void
    {
        if (MergedAuth::isAuthenticated()) {
            header('Location: index.php?page=dashboard');
            exit;
        }
        if (!MergedAuth::hasPendingTwoFactor()) {
            header('Location: index.php?page=login');
            exit;
        }

        $info = MergedAuth::pendingTwoFactorInfo();
        if ($info === []) {
            MergedAuth::clearPendingTwoFactor();
            header('Location: index.php?page=login');
            exit;
        }

        $errors = $_SESSION['merged_2fa_errors'] ?? [];
        $infoMessage = $_SESSION['merged_2fa_info'] ?? '';
        unset($_SESSION['merged_2fa_errors'], $_SESSION['merged_2fa_info']);
        $csrfToken = MergedAuth::csrfToken();
        require ROOT . '/app/views/auth/verify2fa.php';
    }

    public function verifyTwoFactor(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode POST requise');
        }
        if (!MergedAuth::validCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            $_SESSION['merged_2fa_errors'] = ['La session a expiré. Rechargez la page et réessayez.'];
            header('Location: index.php?page=verify2fa');
            exit;
        }

        $do = (string) ($_POST['do'] ?? 'verify');
        if ($do === 'resend') {
            $errors = MergedAuth::resendTwoFactorCode();
            if ($errors === []) {
                $_SESSION['merged_2fa_info'] = 'Un nouveau code vient d’être envoyé par e-mail.';
            } else {
                $_SESSION['merged_2fa_errors'] = $errors;
            }
            header('Location: index.php?page=verify2fa');
            exit;
        }

        $errors = MergedAuth::verifyTwoFactorCode((string) ($_POST['code'] ?? ''));
        if ($errors !== []) {
            if (!MergedAuth::hasPendingTwoFactor()) {
                $_SESSION['merged_auth_errors'] = $errors;
                header('Location: index.php?page=login');
                exit;
            }
            $_SESSION['merged_2fa_errors'] = $errors;
            header('Location: index.php?page=verify2fa');
            exit;
        }

        header('Location: index.php?page=dashboard');
        exit;
    }

    public function forgotForm(): void
    {
        if (MergedAuth::isAuthenticated()) {
            header('Location: index.php?page=dashboard');
            exit;
        }
        $errors = $_SESSION['merged_auth_errors'] ?? [];
        unset($_SESSION['merged_auth_errors']);
        $csrfToken = MergedAuth::csrfToken();
        $sent = !empty($_GET['sent']);
        require ROOT . '/app/views/auth/forgot.php';
    }

    public function forgot(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode POST requise');
        }
        if (!MergedAuth::validCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            $_SESSION['merged_auth_errors'] = ['La session a expiré. Rechargez la page et réessayez.'];
            header('Location: index.php?page=forgot');
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['merged_auth_errors'] = ['Adresse e-mail invalide.'];
            header('Location: index.php?page=forgot');
            exit;
        }
        if (!MergedAuthMailer::isConfigured()) {
            $_SESSION['merged_auth_errors'] = [
                'La réinitialisation par e-mail n’est pas configurée sur ce serveur.',
            ];
            header('Location: index.php?page=forgot');
            exit;
        }

        $reset = MergedAuth::createPasswordReset($email);
        if ($reset) {
            try {
                MergedAuthMailer::sendPasswordReset($reset, (string) $reset['token']);
            } catch (RuntimeException $exception) {
                MergedAuth::revokePasswordReset((string) $reset['token']);
                error_log('Merged password reset email failed: ' . $exception->getMessage());
                $_SESSION['merged_auth_errors'] = [
                    MergedAuthMailer::formatUserFacingError($exception->getMessage()),
                ];
                header('Location: index.php?page=forgot');
                exit;
            }
        }

        header('Location: index.php?page=forgot&sent=1');
        exit;
    }

    public function resetForm(): void
    {
        $token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
        $csrfToken = MergedAuth::csrfToken();
        $errors = [];
        $valid = MergedAuth::isPasswordResetValid($token);
        require ROOT . '/app/views/auth/reset.php';
    }

    public function reset(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Méthode POST requise');
        }
        if (!MergedAuth::validCsrf(isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null)) {
            http_response_code(403);
            exit('Jeton de sécurité invalide.');
        }

        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password_confirm'] ?? null)
            ? $_POST['password_confirm']
            : '';
        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }
        if (!$errors && !MergedAuth::resetPassword($token, $password)) {
            $errors[] = 'Lien invalide ou expiré. Faites une nouvelle demande.';
        }
        if (!$errors) {
            header('Location: index.php?page=login&reset=1');
            exit;
        }

        $valid = MergedAuth::isPasswordResetValid($token);
        $csrfToken = MergedAuth::csrfToken();
        require ROOT . '/app/views/auth/reset.php';
    }

    public function oauthStart(): void
    {
        $provider = is_string($_GET['provider'] ?? null) ? $_GET['provider'] : '';
        $error = MergedAuthOAuth::start($provider);
        if ($error !== null) {
            $_SESSION['merged_auth_errors'] = [$error];
            header('Location: index.php?page=login');
            exit;
        }
    }

    public function oauthCallback(): void
    {
        try {
            $identity = MergedAuthOAuth::callback($_GET);
            $user = MergedAuth::resolveOAuthUser(
                $identity['provider'],
                $identity['provider_user_id'],
                $identity['email'],
                $identity['verified'],
                $identity['display_name']
            );
            if (!$user) {
                $_SESSION['merged_auth_errors'] = [
                    'Aucun compte MediX actif ne correspond à cette adresse e-mail vérifiée.',
                ];
                header('Location: index.php?page=login');
                exit;
            }
            if (MergedAuth::requiresTwoFactor($user)) {
                $sent = MergedAuth::beginTwoFactor($user);
                if (!$sent) {
                    $_SESSION['merged_2fa_errors'] = [MergedAuthMailer::lastUserFacingError()];
                }
                header('Location: index.php?page=verify2fa');
                exit;
            }
            MergedAuth::startSession($user);
            header('Location: index.php?page=dashboard');
            exit;
        } catch (RuntimeException $exception) {
            $_SESSION['merged_auth_errors'] = [$exception->getMessage()];
            header('Location: index.php?page=login');
            exit;
        }
    }

    public function logout(): void
    {
        MergedAuth::logout();
    }
}
