<?php





class MezenAuthController extends MezenController
{
    private MezenUserRepository $userModel;

    public function __construct()
    {
        $this->userModel = new MezenUserRepository();
    }

    public function loginForm(): void
    {
        if (mezen_rendez_vous_isLoggedIn()) {
            mezen_rendez_vous_redirect(mezen_rendez_vous_roleDashboardPage((string) $_SESSION['role']));
        }
        $this->page = 'login';
        $this->title = 'Connexion - Medix';
        $old = $_SESSION['auth_old'] ?? [];
        $errors = $_SESSION['auth_errors'] ?? [];
        unset($_SESSION['auth_old'], $_SESSION['auth_errors']);

        $this->renderAuth('auth/login', [
            'old' => $old,
            'errors' => $errors,
        ], 'auth/login_scripts');
    }

    public function login(): void
    {
        if (mezen_rendez_vous_isLoggedIn()) {
            mezen_rendez_vous_redirect(mezen_rendez_vous_roleDashboardPage((string) $_SESSION['role']));
        }
        mezen_rendez_vous_requireValidCsrf('login');

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $errors = [];

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if ($password === '') {
            $errors['mot_de_passe'] = 'Veuillez saisir votre mot de passe.';
        }

        if ($errors !== []) {
            $_SESSION['auth_old'] = ['email' => $email];
            $_SESSION['auth_errors'] = $errors;
            mezen_rendez_vous_redirect('login');
        }

        $user = $this->userModel->findByEmail($email);
        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['auth_old'] = ['email' => $email];
            $_SESSION['auth_errors'] = ['general' => 'Identifiants incorrects. Vérifiez votre e-mail et votre mot de passe.'];
            mezen_rendez_vous_redirect('login');
        }

        if ($user['statut'] === 'suspendu') {
            $_SESSION['auth_old'] = ['email' => $email];
            $_SESSION['auth_errors'] = ['general' => 'Votre compte est suspendu. Veuillez contacter l\'administrateur.'];
            mezen_rendez_vous_redirect('login');
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_nom'] = $user['nom'];
        $_SESSION['user_prenom'] = $user['prenom'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['last_activity'] = time();

        mezen_rendez_vous_flash('success', 'Bienvenue, ' . trim($user['prenom'] . ' ' . $user['nom']) . ' !');
        mezen_rendez_vous_redirect(mezen_rendez_vous_roleDashboardPage($user['role']));
    }

    public function registerForm(): void
    {
        if (mezen_rendez_vous_isLoggedIn()) {
            mezen_rendez_vous_redirect(mezen_rendez_vous_roleDashboardPage((string) $_SESSION['role']));
        }
        $this->page = 'register';
        $this->title = 'Inscription - Medix';
        $old = $_SESSION['reg_old'] ?? ['role' => 'patient'];
        $errors = $_SESSION['reg_errors'] ?? [];
        unset($_SESSION['reg_old'], $_SESSION['reg_errors']);

        $this->renderAuth('auth/register', [
            'old' => $old,
            'errors' => $errors,
        ], 'auth/register_scripts');
    }

    public function register(): void
    {
        if (mezen_rendez_vous_isLoggedIn()) {
            mezen_rendez_vous_redirect(mezen_rendez_vous_roleDashboardPage((string) $_SESSION['role']));
        }
        mezen_rendez_vous_requireValidCsrf('register');

        $role = trim((string) ($_POST['role'] ?? 'patient'));
        if (!in_array($role, ['patient', 'medecin'], true)) {
            $role = 'patient';
        }

        $nom = trim((string) ($_POST['nom'] ?? ''));
        $prenom = trim((string) ($_POST['prenom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['confirmation'] ?? '');

        $dateNaissance = trim((string) ($_POST['date_naissance'] ?? ''));
        $groupeSanguin = trim((string) ($_POST['groupe_sanguin'] ?? ''));
        $allergies = trim((string) ($_POST['allergies'] ?? ''));

        $specialite = trim((string) ($_POST['specialite'] ?? ''));
        $numeroOrdre = trim((string) ($_POST['numero_ordre'] ?? ''));
        $cabinet = trim((string) ($_POST['cabinet'] ?? ''));

        $errors = [];

        if ($nom === '' || mb_strlen($nom) < 2) {
            $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
        }
        if ($prenom === '' || mb_strlen($prenom) < 2) {
            $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        } elseif ($this->userModel->emailExists($email)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (mb_strlen($password) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($confirmation !== $password) {
            $errors['confirmation'] = 'La confirmation ne correspond pas au mot de passe.';
        }

        if ($role === 'patient') {
            if ($dateNaissance !== '') {
                $d = \DateTime::createFromFormat('Y-m-d', $dateNaissance);
                if (!$d || $d->format('Y-m-d') !== $dateNaissance || $dateNaissance > date('Y-m-d')) {
                    $errors['date_naissance'] = 'La date de naissance est invalide.';
                }
            }
            $validGroups = ['', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
            if (!in_array($groupeSanguin, $validGroups, true)) {
                $errors['groupe_sanguin'] = 'Groupe sanguin invalide.';
            }
        } else {
            if ($specialite === '') {
                $errors['specialite'] = 'La spécialité est obligatoire pour un médecin.';
            }
            if ($numeroOrdre === '') {
                $errors['numero_ordre'] = 'Le numéro d\'ordre est obligatoire.';
            }
            if ($cabinet === '') {
                $errors['cabinet'] = 'L\'adresse du cabinet est obligatoire.';
            }
        }

        if ($errors !== []) {
            $_SESSION['reg_old'] = [
                'role' => $role,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'date_naissance' => $dateNaissance,
                'groupe_sanguin' => $groupeSanguin,
                'allergies' => $allergies,
                'specialite' => $specialite,
                'numero_ordre' => $numeroOrdre,
                'cabinet' => $cabinet,
            ];
            $_SESSION['reg_errors'] = $errors;
            mezen_rendez_vous_redirect('register');
        }

        $userData = [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'telephone' => $telephone !== '' ? $telephone : null,
            'statut' => 'actif',
        ];

        $roleData = $role === 'patient'
            ? [
                'date_naissance' => $dateNaissance,
                'groupe_sanguin' => $groupeSanguin,
                'allergies' => $allergies,
            ]
            : [
                'specialite' => $specialite,
                'numero_ordre' => $numeroOrdre,
                'cabinet' => $cabinet,
            ];

        $this->userModel->createUser($userData, $roleData);
        mezen_rendez_vous_flash('success', 'Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.');
        mezen_rendez_vous_redirect('login');
    }

    public function logout(): void
    {
        mezen_rendez_vous_requireValidCsrf('login');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        if (session_status() === PHP_SESSION_NONE) {
            if (session_status() === PHP_SESSION_NONE) { if (session_status() === PHP_SESSION_NONE) { session_start(); } }
        }
        mezen_rendez_vous_flash('success', 'Vous avez été déconnecté avec succès.');
        mezen_rendez_vous_redirect('login');
    }
}
