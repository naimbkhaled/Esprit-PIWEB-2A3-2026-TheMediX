<?php





class MezenProfileController extends MezenController
{
    private MezenUserRepository $userModel;

    public function __construct()
    {
        $this->userModel = new MezenUserRepository();
    }

    public function index(): void
    {
        mezen_rendez_vous_requireAuth();
        $this->page = 'profile';
        $this->title = 'Mon profil - Medix';

        $userId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($userId);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $old = $_SESSION['prof_old'] ?? $user;
        $errors = $_SESSION['prof_errors'] ?? [];
        unset($_SESSION['prof_old'], $_SESSION['prof_errors']);

        $this->render('profile/index', [
            'user' => $user,
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function update(): void
    {
        mezen_rendez_vous_requireAuth();
        mezen_rendez_vous_requireValidCsrf('profile');

        $userId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($userId);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $nom = trim((string) ($_POST['nom'] ?? ''));
        $prenom = trim((string) ($_POST['prenom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $telephone = trim((string) ($_POST['telephone'] ?? ''));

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
        } elseif ($this->userModel->emailExists($email, $userId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if ($user['role'] === 'patient' && $dateNaissance !== '') {
            $d = \DateTime::createFromFormat('Y-m-d', $dateNaissance);
            if (!$d || $d->format('Y-m-d') !== $dateNaissance || $dateNaissance > date('Y-m-d')) {
                $errors['date_naissance'] = 'La date de naissance est invalide.';
            }
        }
        if ($user['role'] === 'medecin') {
            if ($specialite === '') {
                $errors['specialite'] = 'La spécialité est obligatoire.';
            }
            if ($numeroOrdre === '') {
                $errors['numero_ordre'] = 'Le numéro d\'ordre est obligatoire.';
            }
            if ($cabinet === '') {
                $errors['cabinet'] = 'L\'adresse du cabinet est obligatoire.';
            }
        }

        if ($errors !== []) {
            $_SESSION['prof_old'] = array_merge($user, [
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
            ]);
            $_SESSION['prof_errors'] = $errors;
            mezen_rendez_vous_redirect('profile');
        }

        $roleData = $user['role'] === 'patient'
            ? ['date_naissance' => $dateNaissance, 'groupe_sanguin' => $groupeSanguin, 'allergies' => $allergies]
            : ($user['role'] === 'medecin'
                ? ['specialite' => $specialite, 'numero_ordre' => $numeroOrdre, 'cabinet' => $cabinet]
                : []);

        $this->userModel->updateUser($userId, [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'telephone' => $telephone !== '' ? $telephone : null,
        ], $roleData);

        $_SESSION['user_nom'] = $nom;
        $_SESSION['user_prenom'] = $prenom;
        $_SESSION['user_email'] = $email;

        mezen_rendez_vous_flash('success', 'Votre profil a été mis à jour.');
        mezen_rendez_vous_redirect('profile');
    }

    public function passwordForm(): void
    {
        mezen_rendez_vous_requireAuth();
        $this->page = 'profile_password';
        $this->title = 'Changer le mot de passe - Medix';

        $errors = $_SESSION['pwd_errors'] ?? [];
        unset($_SESSION['pwd_errors']);

        $this->render('profile/password', [
            'errors' => $errors,
        ]);
    }

    public function updatePassword(): void
    {
        mezen_rendez_vous_requireAuth();
        mezen_rendez_vous_requireValidCsrf('profile_password');

        $userId = (int) $_SESSION['user_id'];
        $user = $this->userModel->findById($userId);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $current = (string) ($_POST['mot_de_passe_actuel'] ?? '');
        $new = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
        $conf = (string) ($_POST['confirmation'] ?? '');
        $errors = [];

        if (!password_verify($current, $user['mot_de_passe'])) {
            $errors['mot_de_passe_actuel'] = 'Le mot de passe actuel est incorrect.';
        }
        if (mb_strlen($new) < 8) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }
        if ($conf !== $new) {
            $errors['confirmation'] = 'La confirmation ne correspond pas.';
        }

        if ($errors !== []) {
            $_SESSION['pwd_errors'] = $errors;
            mezen_rendez_vous_redirect('profile_password');
        }

        $this->userModel->updatePassword($userId, password_hash($new, PASSWORD_DEFAULT));
        mezen_rendez_vous_flash('success', 'Votre mot de passe a été modifié avec succès.');
        mezen_rendez_vous_redirect('profile_password');
    }
}
