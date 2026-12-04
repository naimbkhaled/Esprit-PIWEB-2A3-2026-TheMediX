<?php
class AdminDoctorController extends Controller {
  private DoctorPortal $portal;

  public function __construct() { $this->portal = new DoctorPortal; }

  public function index(string $doctorName = '', string $doctorEmail = '', string $patientName = '', string $birthDate = '', ?string $error = null): void {
    if (!$this->requireAdmin()) return;
    $this->render('admin/doctors/index', [
      'title' => 'Médecins et patients | MediX admin',
      'css' => ['admin.css'],
      'active' => 'doctors',
      'doctors' => $this->portal->doctors(),
      'patients' => $this->portal->patientsForAdmin(),
      'doctorName' => $doctorName,
      'doctorEmail' => $doctorEmail,
      'patientName' => $patientName,
      'birthDate' => $birthDate,
      'error' => $error,
    ], 'admin');
  }

  public function createDoctor(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/doctors');
    $name = clean($_POST['nom_complet'] ?? '');
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $error = null;
    if (str_len($name) < 3 || str_len($name) > 150) $error = 'Le nom doit contenir entre 3 et 150 caractères.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || str_len($email) > 190) $error = 'Adresse e-mail invalide.';
    elseif ($this->portal->doctorEmailExists($email)) $error = 'Cette adresse e-mail est déjà associée à un médecin.';
    if ($error) { $this->index($name, $email, '', '', $error); return; }
    $this->portal->createDoctor($name, $email);
    flash_set('Profil médecin créé. Le compte de connexion sera lié lors de l’intégration de l’authentification.');
    redirect(url('admin/doctors'));
  }

  public function createPatient(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/doctors');
    $doctorId = (int)($_POST['doctor_id'] ?? 0);
    $name = clean($_POST['nom_complet'] ?? '');
    $birthDate = trim((string)($_POST['date_naissance'] ?? ''));
    $error = null;
    if (str_len($name) < 2 || str_len($name) > 150) $error = 'Le nom du patient doit contenir entre 2 et 150 caractères.';
    elseif (!$this->portal->doctor($doctorId)) $error = 'Choisissez un médecin valide.';
    elseif ($birthDate !== '' && !$this->validDate($birthDate)) $error = 'Date de naissance invalide.';
    elseif ($birthDate !== '' && $birthDate > date('Y-m-d')) $error = 'La date de naissance ne peut pas être future.';
    if ($error) { $this->index('', '', $name, $birthDate, $error); return; }
    $this->portal->createPatient($doctorId, $name, $birthDate === '' ? null : $birthDate);
    flash_set('Patient créé et assigné au médecin.');
    redirect(url('admin/doctors'));
  }

  public function reassignPatient(): void {
    if (!$this->requireAdmin()) return;
    $this->checkPost('admin/doctors');
    $patientId = (int)($_POST['patient_id'] ?? 0);
    $doctorId = (int)($_POST['doctor_id'] ?? 0);
    if (!$this->portal->doctor($doctorId)) {
      flash_set('Choisissez un médecin valide.', 'bad');
    } elseif (!$this->portal->reassignPatient($patientId, $doctorId)) {
      flash_set('Aucun changement effectué : patient introuvable ou médecin déjà assigné.', 'bad');
    } else {
      flash_set('Patient réassigné au médecin.');
    }
    redirect(url('admin/doctors'));
  }

  private function validDate(string $value): bool {
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
  }
}
