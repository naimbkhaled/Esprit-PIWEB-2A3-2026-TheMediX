<?php

class NaimController
{
    public function index(): void
    {

if (session_status() === PHP_SESSION_NONE) { if (session_status() === PHP_SESSION_NONE) { session_start(); } }
$sessionLifetime = 1800; // 30 minutes
if (isset($_SESSION['naim_last_activity']) && (time() - $_SESSION['naim_last_activity'] > $sessionLifetime)) {
    unset($_SESSION['naim_last_activity']);
}
$_SESSION['naim_last_activity'] = time();
// HTTP security headers
header('X-Frame-Options: DENY'); // anti clickjacking
header('X-Content-Type-Options: nosniff'); // prevents MIME-sniffing
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'"); // limits XSS

require_once ROOT . '/app/controllers/NaimAuthController.php';
$authController = new NaimAuthController();
require_once ROOT . '/app/controllers/NaimAdminController.php';
$adminCtl = new NaimAdminController($authController);
require_once ROOT . '/app/controllers/NaimMedicalController.php';
$medical = new NaimMedicalController($authController);
require_once ROOT . '/app/controllers/NaimDoctorController.php';
$doctorCtl = new NaimDoctorController($authController);
$action = $_GET['action'] ?? 'home';
switch ($action) {
    // ---------------- REGISTER ----------------
case 'register':
if (NaimAuthController::isAuthenticated()) {
header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
exit;
}
$errors = [];
$old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$errors = $authController->register($_POST);
$old = ['username' => $_POST['username'] ?? '', 'email' => $_POST['email'] ??
''];
if (empty($errors)) {
header('Location: index.php?page=naim_doissier_medicale&action=login&registered=1');
exit;
}
}
$csrfToken = $authController->getCsrfToken();
require ROOT . '/app/views/naim_doissier_medicale/register.php'; // case 'register' (same idea in case 'login')
break;
/*require ROOT . '/app/views/naim_doissier_medicale/register.php'; // case 'register' (same idea in case 'login')
break;*/

// ---------------- LOGIN ----------------
case 'login':
if (NaimAuthController::isAuthenticated()) {
header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
exit;
}
$errors = [];
$old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$errors = $authController->login($_POST);
$old = ['email' => $_POST['email'] ?? ''];
if (empty($errors)) {
    if (NaimAuthController::hasPendingTwoFactor()) {
        header('Location: index.php?page=naim_doissier_medicale&action=verify2fa');
        exit;
    }
    $redirect = NaimAuthController::homeAction();
    header('Location: index.php?page=naim_doissier_medicale&action=' . $redirect);
    exit;
}
}
$csrfToken = $authController->getCsrfToken();
/*require ROOT . '/app/views/naim_doissier_medicale/register.php'; // case 'register' (same idea in case 'login')
break;*/
require ROOT . '/app/views/naim_doissier_medicale/login.php';
break;
// ---------------- LOGOUT ----------------
case 'logout':
$authController->logout();
header('Location: index.php?page=naim_doissier_medicale&action=login');
exit;

// ---------------- USER SPACE (role: user - frontoffice) ----------------
case 'dashboard':
case 'profile':
NaimAuthController::requireAuth();
if (in_array($_SESSION['role'] ?? '', ['admin', 'doctor'], true)) {
    header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
    exit;
}
$user = $authController->findById((int) $_SESSION['user_id']);
if (!$user || !$user->isActive()) {
$authController->logout();
header('Location: index.php?page=naim_doissier_medicale&action=login');
exit;
}
require ROOT . '/app/views/naim_doissier_medicale/user_space.php';
break;

// ---------------- ADMIN SPACE (role: admin only - backoffice) ----------------
case 'admin':
NaimAuthController::requireRole('admin');
$user = $authController->findById((int) $_SESSION['user_id']);
$allUsers = $authController->getAllUsers();
$totalUsers = $authController->countAllUsers();
$totalAdmins = $authController->countByRole('admin');
$totalRegular = $authController->countByRole('user');
require ROOT . '/app/views/naim_doissier_medicale/admin_space.php';
break;

// ---------------- HOME ----------------
case 'home':
if (NaimAuthController::isAuthenticated()) {
/*header('Location: index.php?page=naim_doissier_medicale&action=' . (($_SESSION['role'] ?? '') ===
'admin' ? 'admin' : 'dashboard'));*/
header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
exit;
} else {
header('Location: index.php?page=naim_doissier_medicale&action=login');
}
exit;

// ---------------- DEACTIVATE ACCOUNT ----------------
case 'deactivate':
    NaimAuthController::requireAuth();
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors = $authController->deactivateAccount((int) $_SESSION['user_id'], $_POST);
        if (empty($errors)) {
            $authController->logout();
            header('Location: index.php?page=naim_doissier_medicale&action=login&deactivated=1');
            exit;
        }
    }
    $csrfToken = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/desactivate.php';
    break;

// ---------------- 2FA: SECOND LOGIN STEP ----------------
case 'verify2fa':
    if (NaimAuthController::isAuthenticated()) {
        header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
        exit;
    }
    if (!NaimAuthController::hasPendingTwoFactor()) {
        header('Location: index.php?page=naim_doissier_medicale&action=login');
        exit;
    }
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors = $authController->verifyTwoFactorLogin($_POST);
        if (empty($errors)) {
            $redirect = NaimAuthController::homeAction();
            header('Location: index.php?page=naim_doissier_medicale&action=' . $redirect);
            exit;
        }
        if (!NaimAuthController::hasPendingTwoFactor()) { // expired or too many attempts
            header('Location: index.php?page=naim_doissier_medicale&action=login');
            exit;
        }
    }
    $csrfToken = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/verify2fa.php';
    break;

// ---------------- 2FA: MOVED TO POST-LOGIN ----------------
case '2fa':
    NaimAuthController::requireAuth();
    header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
    exit;


// ---------------- FORGOT PASSWORD ----------------
case 'forgot':
    if (NaimAuthController::isAuthenticated()) {
        header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
        exit;
    }
    $errors = [];
    $old = [];
    $sent = false;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors = $authController->requestPasswordReset($_POST);
        $old = ['email' => $_POST['email'] ?? ''];
        $sent = empty($errors);
    }
    $csrfToken = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/forgot.php';
    break;

// ---------------- RESET PASSWORD ----------------
case 'reset':
    if (NaimAuthController::isAuthenticated()) {
        header('Location: index.php?page=naim_doissier_medicale&action=' . NaimAuthController::homeAction());
        exit;
    }
    $errors = [];
    $token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors = $authController->resetPassword($token, $_POST);
        if (empty($errors)) {
            header('Location: index.php?page=naim_doissier_medicale&action=login&reset=1');
            exit;
        }
    }
    $validToken = $authController->validateResetToken($token) !== null;
    $csrfToken = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/reset.php';
    break;



    // ---------------- MEDICAL RECORD ----------------
case 'dossier':
    NaimAuthController::requireAuth();
    if (($_SESSION['role'] ?? '') === 'doctor') {
    header('Location: index.php?page=naim_doissier_medicale&action=doctor');
    exit;
}
    $user = $authController->findById((int) $_SESSION['user_id']);
    if (!$user || !$user->isActive()) {
        $authController->logout();
        header('Location: index.php?page=naim_doissier_medicale&action=login');
        exit;
    }
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $errors = $medical->saveDossier($user->getId(), $_POST);
        if (empty($errors)) {
            header('Location: index.php?page=naim_doissier_medicale&action=dossier&saved=dossier');
            exit;
        }
    }
    $dossier         = $medical->findDossierByUser($user->getId());
    $antecedentCount = $dossier ? count($medical->getAntecedents($dossier->getId())) : 0;
    $csrfToken       = $authController->getCsrfToken();
    $consultations = $dossier ? $medical->getConsultations($dossier->getId()) : [];
    require ROOT . '/app/views/naim_doissier_medicale/dossier.php';
    break;

// ---------------- ANTECEDENT: SAVE (add or edit) ----------------
case 'antecedent_save':
    NaimAuthController::requireAuth();
    if (($_SESSION['role'] ?? '') === 'doctor') {
    header('Location: index.php?page=naim_doissier_medicale&action=doctor');
    exit;
}
    $dossier = $medical->findDossierByUser((int) $_SESSION['user_id']);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$dossier) {
    header('Location: index.php?page=naim_doissier_medicale&action=dossier');   // no record yet: stays on dossier
    exit;
}
    $wasEdit = (int) ($_POST['id'] ?? 0) > 0;
    $errors  = $medical->saveAntecedent($dossier->getId(), $_POST);
if (empty($errors)) {
    header('Location: index.php?page=naim_doissier_medicale&action=antecedents&saved=' . ($wasEdit ? 'updated' : 'added'));
} else {
    $_SESSION['flash_errors'] = $errors;
    header('Location: index.php?page=naim_doissier_medicale&action=' . ($wasEdit ? 'antecedent_edit&id=' . (int) $_POST['id'] : 'antecedents'));
}
exit;

// ---------------- ANTECEDENT: EDIT FORM ----------------
case 'antecedent_edit':
    NaimAuthController::requireAuth();
    if (($_SESSION['role'] ?? '') === 'doctor') {
    header('Location: index.php?page=naim_doissier_medicale&action=doctor');
    exit;
}
    $dossier = $medical->findDossierByUser((int) $_SESSION['user_id']);
    $antecedent = $dossier ? $medical->findAntecedent((int) ($_GET['id'] ?? 0), $dossier->getId()) : null;
    if (!$antecedent) {
        // antecedent_edit, when the antecedent isn't found
header('Location: index.php?page=naim_doissier_medicale&action=antecedents');
exit;
    }
    $errors = $_SESSION['flash_errors'] ?? [];
    unset($_SESSION['flash_errors']);
    $csrfToken = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/antecedent_edit.php';
    break;

// ---------------- ANTECEDENT: DELETE ----------------
case 'antecedent_delete':
    NaimAuthController::requireAuth();
    if (($_SESSION['role'] ?? '') === 'doctor') {
    header('Location: index.php?page=naim_doissier_medicale&action=doctor');
    exit;
}
    $dossier = $medical->findDossierByUser((int) $_SESSION['user_id']);
    $target = 'index.php?page=naim_doissier_medicale&action=antecedents';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dossier) {
        $errors = $medical->deleteAntecedent($dossier->getId(), $_POST);
        if (empty($errors)) {
            $target .= '&saved=deleted';
        } else {
            $_SESSION['flash_errors'] = $errors;
        }
    }
    header('Location: ' . $target);
    exit;


// ---------------- MEDICAL HISTORY (antecedents) ----------------
case 'antecedents':
    NaimAuthController::requireAuth();
    if (($_SESSION['role'] ?? '') === 'doctor') {
        header('Location: index.php?page=naim_doissier_medicale&action=doctor');
        exit;
    }
    $user = $authController->findById((int) $_SESSION['user_id']);
    if (!$user || !$user->isActive()) {
        $authController->logout();
        header('Location: index.php?page=naim_doissier_medicale&action=login');
        exit;
    }
    $dossier = $medical->findDossierByUser($user->getId());
    if (!$dossier) { // the record must exist first
        header('Location: index.php?page=naim_doissier_medicale&action=dossier');
        exit;
    }
    $errors = $_SESSION['flash_errors'] ?? [];
    unset($_SESSION['flash_errors']);
    $antecedents = $medical->getAntecedents($dossier->getId());
    $csrfToken   = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/antecedents.php';
    break;



    // ================= DOCTOR SPACE =================
case 'doctor':
    NaimAuthController::requireRole('doctor');
    $user = $authController->findById((int) $_SESSION['user_id']);
    if (!$user || !$user->isActive()) {
        $authController->logout();
        header('Location: index.php?page=naim_doissier_medicale&action=login');
        exit;
    }
    $search        = trim((string) ($_GET['q'] ?? ''));
    $patients      = $doctorCtl->listPatients($search);
    $totalPatients = $doctorCtl->countPatients();
    $myNotes       = $doctorCtl->countMyNotes($user->getId());
    require ROOT . '/app/views/naim_doissier_medicale/doctor_space.php';
    break;

case 'doctor_patient':
    NaimAuthController::requireRole('doctor');
    $user    = $authController->findById((int) $_SESSION['user_id']);
    $patient = $doctorCtl->findPatient((int) ($_GET['id'] ?? 0));
    if (!$user || !$patient) {
        header('Location: index.php?page=naim_doissier_medicale&action=doctor');
        exit;
    }
    $errors = $_SESSION['flash_errors'] ?? [];
    unset($_SESSION['flash_errors']);
    $dossierId   = $patient['dossier']->getId();
    $antecedents = $medical->getAntecedents($dossierId);
    $notes       = $medical->getConsultations($dossierId);
    $csrfToken   = $authController->getCsrfToken();
    require ROOT . '/app/views/naim_doissier_medicale/doctor_patient.php';
    break;

case 'doctor_antecedent_save':
case 'doctor_antecedent_delete':
case 'doctor_note_save':
case 'doctor_note_delete':
    NaimAuthController::requireRole('doctor');
    $dossierId = (int) ($_POST['dossier_id'] ?? 0);
    $back = 'index.php?page=naim_doissier_medicale&action=doctor_patient&id=' . $dossierId;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$doctorCtl->findPatient($dossierId)) {
        header('Location: index.php?page=naim_doissier_medicale&action=doctor');
        exit;
    }
    $doctorId = (int) $_SESSION['user_id'];

    switch ($action) {
        case 'doctor_antecedent_save':
            $errors = $medical->saveAntecedent($dossierId, $_POST);
            $ok = 'added';
            break;
        case 'doctor_antecedent_delete':
            $errors = $medical->deleteAntecedent($dossierId, $_POST);
            $ok = 'deleted';
            break;
        case 'doctor_note_save':
            $errors = $doctorCtl->addNote($doctorId, $dossierId, $_POST);
            $ok = 'note_added';
            break;
        default: // doctor_note_delete
            $errors = $doctorCtl->deleteNote($doctorId, $_POST);
            $ok = 'note_deleted';
    }

    if (empty($errors)) {
        header('Location: ' . $back . '&saved=' . $ok);
    } else {
        $_SESSION['flash_errors'] = $errors;
        header('Location: ' . $back);
    }
    exit;




// ================= ADMIN: PAGES =================
case 'admin_overview':
case 'admin_users':
case 'admin_dossiers':
case 'admin_dossier':
case 'admin_antecedents':
case 'admin_notes':
    NaimAuthController::requireRole('admin');
    $errors = $_SESSION['flash_errors'] ?? [];
    unset($_SESSION['flash_errors']);
    $csrfToken = $authController->getCsrfToken();
    $search    = trim((string) ($_GET['q'] ?? ''));
    $page      = max(1, (int) ($_GET['p'] ?? 1));

    switch ($action) {
        case 'admin_overview':
            $stats    = $adminCtl->getStats();
            $byType   = $adminCtl->antecedentsByType();
            $byBlood  = $adminCtl->bloodGroupStats();
            $activity = $adminCtl->recentActivity(10);
            $byMonth = $adminCtl->recordsPerMonth(6);
            require ROOT . '/app/views/naim_doissier_medicale/admin_overview.php';
            break;

        case 'admin_users':
            $roleFilter = (string) ($_GET['role'] ?? '');
            $users      = $adminCtl->listUsers($search, $roleFilter);
            require ROOT . '/app/views/naim_doissier_medicale/admin_users.php';
            break;

        case 'admin_dossiers':
            $groupe = (string) ($_GET['g'] ?? '');
            $pg     = $adminCtl->listDossiers($search, $groupe, $page);
            require ROOT . '/app/views/naim_doissier_medicale/admin_dossiers.php';
            break;

        case 'admin_dossier':
            $patient = $doctorCtl->findPatient((int) ($_GET['id'] ?? 0));
            if (!$patient) {
                header('Location: index.php?page=naim_doissier_medicale&action=admin_dossiers');
                exit;
            }
            $dossierId   = $patient['dossier']->getId();
            $antecedents = $medical->getAntecedents($dossierId);
            $notes       = $medical->getConsultations($dossierId);
            $adminCtl->log((int) $_SESSION['user_id'], 'view_dossier', 'Record #' . $dossierId . ' (' . $patient['username'] . ')');
            require ROOT . '/app/views/naim_doissier_medicale/admin_dossier.php';
            break;

        case 'admin_antecedents':
            $type = (string) ($_GET['t'] ?? '');
            $pg   = $adminCtl->listAntecedents($search, $type, $page);
            require ROOT . '/app/views/naim_doissier_medicale/admin_antecedents.php';
            break;

        case 'admin_notes':
            $pg = $adminCtl->listNotes($search, $page);
            require ROOT . '/app/views/naim_doissier_medicale/admin_notes.php';
            break;
    }
    break;

// ================= ADMIN: ACTIONS (POST) =================
case 'admin_user_role':
case 'admin_user_active':
case 'admin_dossier_delete':
case 'admin_antecedent_delete':
case 'admin_note_delete':
    NaimAuthController::requireRole('admin');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php?page=naim_doissier_medicale&action=admin_overview');
        exit;
    }
    $adminId = (int) $_SESSION['user_id'];
    $did     = (int) ($_POST['dossier_id'] ?? 0);

    switch ($action) {
        case 'admin_user_role':
            $errors = $adminCtl->setRole($adminId, $_POST);
            $ok = 'role'; $back = 'admin_users';
            break;
        case 'admin_user_active':
            $errors = $adminCtl->setActive($adminId, $_POST);
            $ok = 'active'; $back = 'admin_users';
            break;
        case 'admin_dossier_delete':
            $errors = $adminCtl->deleteDossier($adminId, $_POST);
            $ok = 'dossier_deleted'; $back = 'admin_dossiers';
            break;
        case 'admin_antecedent_delete':
            $errors = $adminCtl->deleteAntecedent($adminId, $_POST);
            $ok = 'antecedent_deleted';
            $back = $did > 0 ? 'admin_dossier&id=' . $did : 'admin_antecedents';
            break;
        default: // admin_note_delete
            $errors = $adminCtl->deleteNote($adminId, $_POST);
            $ok = 'note_deleted';
            $back = $did > 0 ? 'admin_dossier&id=' . $did : 'admin_notes';
    }

    if (empty($errors)) {
        header('Location: index.php?page=naim_doissier_medicale&action=' . $back . '&saved=' . $ok);
    } else {
        $_SESSION['flash_errors'] = $errors;
        header('Location: index.php?page=naim_doissier_medicale&action=' . $back);
    }
    exit;

// ================= ADMIN: CSV EXPORT =================
case 'admin_export':
    NaimAuthController::requireRole('admin');
    $adminCtl->exportCsv((int) $_SESSION['user_id'], (string) ($_GET['type'] ?? ''));
    exit;

default:
http_response_code(404);
echo '404 - Page introuvable';
break;
}
    }
}
