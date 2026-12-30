<?php





class MezenUserController extends MezenController
{
    private MezenUserRepository $userModel;

    public function __construct()
    {
        $this->userModel = new MezenUserRepository();
    }

    public function doctorPatients(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_patients';
        $this->title = 'Mes patients - Medix';

        $medecinId = (int) $_SESSION['user_id'];
        $search = trim((string) ($_GET['q'] ?? ''));

        $total = $this->userModel->countDoctorPatients($medecinId, $search);
        $pg = mezen_rendez_vous_paginate($total, 10, (int) ($_GET['p'] ?? 1));
        $patients = $this->userModel->getDoctorPatients($medecinId, $search, $pg['per_page'], $pg['offset']);

        $this->render('doctor/patients_list', [
            'patients' => $patients,
            'search' => $search,
            'pg' => $pg,
        ]);
    }

    public function doctorPatientShow(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_patient_show';
        $this->title = 'Dossier patient - Medix';

        $medecinId = (int) $_SESSION['user_id'];
        $patientId = (int) ($_GET['id'] ?? 0);

        $patient = $this->userModel->findById($patientId);
        if (!$patient || $patient['role'] !== 'patient') {
            (new MezenErrorController())->notFound();
            return;
        }
        if (!$this->userModel->isDoctorPatient($medecinId, $patientId)) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $rdvModel = new MezenRendezVousRepository();
        $ordModel = new MezenOrdonnanceRepository();

        $appointments = $rdvModel->getFiltered([
            'medecin_id' => $medecinId,
            'patient_id' => $patientId,
        ], 50, 0, 'DESC');

        $ordonnances = $ordModel->getFiltered([
            'medecin_id' => $medecinId,
            'patient_id' => $patientId,
        ], 50, 0);

        $this->render('doctor/patient_show', [
            'patient' => $patient,
            'appointments' => $appointments,
            'ordonnances' => $ordonnances,
        ]);
    }

    public function adminList(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_users';
        $this->title = 'Tous les utilisateurs - Medix';
        $this->renderAdminUsers('');
    }

    public function adminDoctors(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_doctors';
        $this->title = 'Médecins - Medix';
        $this->renderAdminUsers('medecin', true);
    }

    public function adminPatients(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_patients';
        $this->title = 'Patients - Medix';
        $this->renderAdminUsers('patient', true);
    }

    private function renderAdminUsers(string $forcedRole, bool $lockRole = false): void
    {
        $role = $lockRole ? $forcedRole : trim((string) ($_GET['role'] ?? ''));
        $statut = trim((string) ($_GET['statut'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));

        $total = $this->userModel->countUsers($role, $search, $statut);
        $pg = mezen_rendez_vous_paginate($total, 12, (int) ($_GET['p'] ?? 1));
        $users = $this->userModel->paginateUsers($role, $search, $statut, $pg['per_page'], $pg['offset']);

        $this->render('admin/users_list', [
            'users' => $users,
            'roleFilter' => $role,
            'statutFilter' => $statut,
            'search' => $search,
            'lockRole' => $lockRole,
            'currentAction' => $this->page,
            'pg' => $pg,
        ]);
    }

    public function adminCreateForm(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_user_create';
        $this->title = 'Ajouter un utilisateur - Medix';

        $old = $_SESSION['adm_u_old'] ?? ['role' => 'patient'];
        $errors = $_SESSION['adm_u_errors'] ?? [];
        unset($_SESSION['adm_u_old'], $_SESSION['adm_u_errors']);

        $this->render('admin/user_create', [
            'old' => $old,
            'errors' => $errors,
        ], 'admin/user_create_scripts');
    }

    public function adminStore(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_user_create');

        $role = trim((string) ($_POST['role'] ?? 'patient'));
        if (!in_array($role, ['patient', 'medecin', 'admin'], true)) {
            $role = 'patient';
        }

        $nom = trim((string) ($_POST['nom'] ?? ''));
        $prenom = trim((string) ($_POST['prenom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $password = (string) ($_POST['mot_de_passe'] ?? '');
        $statut = trim((string) ($_POST['statut'] ?? 'actif'));
        if (!in_array($statut, ['actif', 'suspendu'], true)) {
            $statut = 'actif';
        }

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
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->userModel->emailExists($email)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (mb_strlen($password) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($role === 'medecin') {
            if ($specialite === '') {
                $errors['specialite'] = 'La spécialité est obligatoire.';
            }
            if ($numeroOrdre === '') {
                $errors['numero_ordre'] = 'Le numéro d\'ordre est obligatoire.';
            }
            if ($cabinet === '') {
                $errors['cabinet'] = 'Le cabinet est obligatoire.';
            }
        }

        if ($errors !== []) {
            $_SESSION['adm_u_old'] = [
                'role' => $role,
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'telephone' => $telephone,
                'statut' => $statut,
                'date_naissance' => $dateNaissance,
                'groupe_sanguin' => $groupeSanguin,
                'allergies' => $allergies,
                'specialite' => $specialite,
                'numero_ordre' => $numeroOrdre,
                'cabinet' => $cabinet,
            ];
            $_SESSION['adm_u_errors'] = $errors;
            mezen_rendez_vous_redirect('admin_user_create');
        }

        $roleData = $role === 'patient'
            ? ['date_naissance' => $dateNaissance, 'groupe_sanguin' => $groupeSanguin, 'allergies' => $allergies]
            : ($role === 'medecin'
                ? ['specialite' => $specialite, 'numero_ordre' => $numeroOrdre, 'cabinet' => $cabinet]
                : []);

        $this->userModel->createUser([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'telephone' => $telephone !== '' ? $telephone : null,
            'statut' => $statut,
        ], $roleData);

        mezen_rendez_vous_flash('success', 'L\'utilisateur a été créé avec succès.');
        mezen_rendez_vous_redirect('admin_users');
    }

    public function adminEditForm(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_user_edit';
        $this->title = 'Modifier un utilisateur - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $user = $this->userModel->findById($id);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $old = $_SESSION['adm_ue_old'] ?? $user;
        $errors = $_SESSION['adm_ue_errors'] ?? [];
        unset($_SESSION['adm_ue_old'], $_SESSION['adm_ue_errors']);

        $this->render('admin/user_edit', [
            'user' => $user,
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function adminUpdate(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $id = (int) ($_POST['id'] ?? 0);
        mezen_rendez_vous_requireValidCsrf('admin_users');

        $user = $this->userModel->findById($id);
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
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->userModel->emailExists($email, $id)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if ($user['role'] === 'medecin') {
            if ($specialite === '') {
                $errors['specialite'] = 'La spécialité est obligatoire.';
            }
            if ($numeroOrdre === '') {
                $errors['numero_ordre'] = 'Le numéro d\'ordre est obligatoire.';
            }
            if ($cabinet === '') {
                $errors['cabinet'] = 'Le cabinet est obligatoire.';
            }
        }

        if ($errors !== []) {
            $_SESSION['adm_ue_old'] = array_merge($user, [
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
            $_SESSION['adm_ue_errors'] = $errors;
            mezen_rendez_vous_redirect('admin_user_edit', ['id' => $id]);
        }

        $roleData = $user['role'] === 'patient'
            ? ['date_naissance' => $dateNaissance, 'groupe_sanguin' => $groupeSanguin, 'allergies' => $allergies]
            : ($user['role'] === 'medecin'
                ? ['specialite' => $specialite, 'numero_ordre' => $numeroOrdre, 'cabinet' => $cabinet]
                : []);

        $this->userModel->updateUser($id, [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'telephone' => $telephone !== '' ? $telephone : null,
        ], $roleData);

        mezen_rendez_vous_flash('success', 'Les informations de l\'utilisateur ont été mises à jour.');
        mezen_rendez_vous_redirect('admin_user_edit', ['id' => $id]);
    }

    public function adminToggleStatus(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_users');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $_SESSION['user_id']) {
            mezen_rendez_vous_flash('error', 'Vous ne pouvez pas suspendre votre propre compte.');
            mezen_rendez_vous_redirect('admin_users');
        }

        $user = $this->userModel->findById($id);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $this->userModel->toggleStatus($id);
        mezen_rendez_vous_flash('success', 'Le statut du compte a été modifié.');
        mezen_rendez_vous_redirect('admin_users');
    }

    public function adminResetPassword(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $id = (int) ($_POST['id'] ?? 0);
        mezen_rendez_vous_requireValidCsrf('admin_users');

        $user = $this->userModel->findById($id);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $newPassword = (string) ($_POST['nouveau_mot_de_passe'] ?? '');
        if (mb_strlen($newPassword) < 8) {
            mezen_rendez_vous_flash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            mezen_rendez_vous_redirect('admin_user_edit', ['id' => $id]);
        }

        $this->userModel->updatePassword($id, password_hash($newPassword, PASSWORD_DEFAULT));
        mezen_rendez_vous_flash('success', 'Le mot de passe a été réinitialisé.');
        mezen_rendez_vous_redirect('admin_user_edit', ['id' => $id]);
    }

    public function adminDelete(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_users');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $_SESSION['user_id']) {
            mezen_rendez_vous_flash('error', 'Vous ne pouvez pas supprimer votre propre compte administrateur.');
            mezen_rendez_vous_redirect('admin_users');
        }

        $user = $this->userModel->findById($id);
        if (!$user) {
            (new MezenErrorController())->notFound();
            return;
        }

        $this->userModel->deleteUser($id);
        mezen_rendez_vous_flash('success', 'L\'utilisateur a été supprimé.');
        mezen_rendez_vous_redirect('admin_users');
    }
}
