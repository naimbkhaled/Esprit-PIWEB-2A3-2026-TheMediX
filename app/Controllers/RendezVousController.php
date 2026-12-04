<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\FicheRendezVous;
use App\Models\RendezVous;
use App\Models\User;

class RendezVousController extends Controller
{
    private RendezVous $rdvModel;
    private User $userModel;

    public function __construct()
    {
        $this->rdvModel = new RendezVous();
        $this->userModel = new User();
    }

    private function buildDateTime(string $date, string $heure): ?string
    {
        $dt = \DateTime::createFromFormat('Y-m-d H:i', $date . ' ' . $heure);
        if (!$dt || $dt->format('Y-m-d H:i') !== ($date . ' ' . $heure)) {
            return null;
        }
        return $dt->format('Y-m-d H:i:s');
    }

    private function timeSlots(): array
    {
        return [
            '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
            '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
        ];
    }

    public function patientList(): void
    {
        requireRole('patient');
        $this->page = 'patient_rdv';
        $this->title = 'Mes rendez-vous - Medix';

        $patientId = (int) $_SESSION['user_id'];
        $filters = [
            'patient_id' => $patientId,
            'statut' => trim((string) ($_GET['statut'] ?? '')),
            'periode' => trim((string) ($_GET['periode'] ?? '')),
            'medecin_id' => (int) ($_GET['medecin_id'] ?? 0),
            'search' => trim((string) ($_GET['q'] ?? '')),
        ];

        $total = $this->rdvModel->countFiltered($filters);
        $pg = paginate($total, 8, (int) ($_GET['p'] ?? 1));
        $appointments = $this->rdvModel->getFiltered($filters, $pg['per_page'], $pg['offset'], 'DESC');
        $doctors = $this->userModel->getAllDoctors();

        $this->render('patient/rdv_list', [
            'appointments' => $appointments,
            'doctors' => $doctors,
            'filters' => $filters,
            'pg' => $pg,
        ]);
    }

    public function patientCreateForm(): void
    {
        requireRole('patient');
        $this->page = 'patient_rdv_create';
        $this->title = 'Prendre un rendez-vous - Medix';

        $specialite = trim((string) ($_GET['specialite'] ?? ''));
        $doctors = $this->userModel->getAllDoctors($specialite);
        $specialties = $this->userModel->getSpecialties();

        $old = $_SESSION['rdv_old'] ?? [];
        $errors = $_SESSION['rdv_errors'] ?? [];
        unset($_SESSION['rdv_old'], $_SESSION['rdv_errors']);

        $this->render('patient/rdv_create', [
            'doctors' => $doctors,
            'specialties' => $specialties,
            'selectedSpecialite' => $specialite,
            'slots' => $this->timeSlots(),
            'old' => $old,
            'errors' => $errors,
        ], 'patient/rdv_create_scripts');
    }

    public function patientStore(): void
    {
        requireRole('patient');
        requireValidCsrf('patient_rdv_create');

        $patientId = (int) $_SESSION['user_id'];
        $medecinId = (int) ($_POST['medecin_id'] ?? 0);
        $date = trim((string) ($_POST['date'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $errors = [];

        $doctor = $this->userModel->findById($medecinId);
        if (!$doctor || $doctor['role'] !== 'medecin' || $doctor['statut'] !== 'actif') {
            $errors['medecin_id'] = 'Veuillez sélectionner un médecin valide.';
        }

        $dateHeure = $this->buildDateTime($date, $heure);
        if ($dateHeure === null) {
            $errors['date'] = 'Veuillez choisir une date et un créneau horaire valides.';
        } elseif ($dateHeure <= date('Y-m-d H:i:s')) {
            $errors['date'] = 'La date et l\'heure du rendez-vous doivent être dans le futur.';
        } elseif ($medecinId > 0 && $this->rdvModel->isSlotTaken($medecinId, $dateHeure)) {
            $errors['heure'] = 'Ce créneau est déjà réservé pour ce médecin. Veuillez en choisir un autre.';
        }

        if ($motif === '' || mb_strlen($motif) < 5) {
            $errors['motif'] = 'Veuillez préciser le motif de la consultation (5 caractères min.).';
        }

        if ($errors !== []) {
            $_SESSION['rdv_old'] = [
                'medecin_id' => (string) $medecinId,
                'date' => $date,
                'heure' => $heure,
                'motif' => $motif,
            ];
            $_SESSION['rdv_errors'] = $errors;
            redirect('patient_rdv_create');
        }

        try {
            $id = $this->rdvModel->create([
                'patient_id' => $patientId,
                'medecin_id' => $medecinId,
                'date_heure' => $dateHeure,
                'motif' => $motif,
                'statut' => 'en_attente',
            ]);
            flash('success', 'Votre demande de rendez-vous a été enregistrée.');
            redirect('patient_rdv_show', ['id' => $id]);
        } catch (\PDOException) {
            $_SESSION['rdv_old'] = [
                'medecin_id' => (string) $medecinId,
                'date' => $date,
                'heure' => $heure,
                'motif' => $motif,
            ];
            $_SESSION['rdv_errors'] = ['heure' => 'Ce créneau vient d\'être réservé. Veuillez en choisir un autre.'];
            redirect('patient_rdv_create');
        }
    }

    public function patientShow(): void
    {
        requireRole('patient');
        $this->page = 'patient_rdv_show';
        $this->title = 'Détails du rendez-vous - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }

        $fiche = (new FicheRendezVous())->findByRendezVous($id);
        $this->render('patient/rdv_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }

    public function patientEditForm(): void
    {
        requireRole('patient');
        $this->page = 'patient_rdv_edit';
        $this->title = 'Modifier le rendez-vous - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
            flash('error', 'Ce rendez-vous ne peut plus être modifié.');
            redirect('patient_rdv_show', ['id' => $id]);
        }

        $old = $_SESSION['rdv_edit_old'] ?? [
            'medecin_id' => (string) $rdv['medecin_id'],
            'date' => date('Y-m-d', strtotime($rdv['date_heure'])),
            'heure' => date('H:i', strtotime($rdv['date_heure'])),
            'motif' => $rdv['motif'],
        ];
        $errors = $_SESSION['rdv_edit_errors'] ?? [];
        unset($_SESSION['rdv_edit_old'], $_SESSION['rdv_edit_errors']);

        $this->render('patient/rdv_edit', [
            'rdv' => $rdv,
            'doctors' => $this->userModel->getAllDoctors(),
            'slots' => $this->timeSlots(),
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function patientUpdate(): void
    {
        requireRole('patient');
        $id = (int) ($_POST['id'] ?? 0);
        requireValidCsrf('patient_rdv');

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
            flash('error', 'Ce rendez-vous ne peut plus être modifié.');
            redirect('patient_rdv_show', ['id' => $id]);
        }

        $medecinId = (int) ($_POST['medecin_id'] ?? 0);
        $date = trim((string) ($_POST['date'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $errors = [];

        $doctor = $this->userModel->findById($medecinId);
        if (!$doctor || $doctor['role'] !== 'medecin' || $doctor['statut'] !== 'actif') {
            $errors['medecin_id'] = 'Veuillez sélectionner un médecin valide.';
        }

        $dateHeure = $this->buildDateTime($date, $heure);
        if ($dateHeure === null) {
            $errors['date'] = 'Veuillez choisir une date et un créneau valides.';
        } elseif ($dateHeure <= date('Y-m-d H:i:s')) {
            $errors['date'] = 'La nouvelle date doit être dans le futur.';
        } elseif ($medecinId > 0 && $this->rdvModel->isSlotTaken($medecinId, $dateHeure, $id)) {
            $errors['heure'] = 'Ce créneau est déjà réservé pour ce médecin.';
        }

        if ($motif === '' || mb_strlen($motif) < 5) {
            $errors['motif'] = 'Le motif doit contenir au moins 5 caractères.';
        }

        if ($errors !== []) {
            $_SESSION['rdv_edit_old'] = [
                'medecin_id' => (string) $medecinId,
                'date' => $date,
                'heure' => $heure,
                'motif' => $motif,
            ];
            $_SESSION['rdv_edit_errors'] = $errors;
            redirect('patient_rdv_edit', ['id' => $id]);
        }

        $this->rdvModel->update($id, [
            'medecin_id' => $medecinId,
            'date_heure' => $dateHeure,
            'motif' => $motif,
        ]);
        if ($rdv['statut'] === 'confirme' && ($dateHeure !== $rdv['date_heure'] || $medecinId !== (int) $rdv['medecin_id'])) {
            $this->rdvModel->updateStatus($id, 'en_attente');
        }

        flash('success', 'Le rendez-vous a été mis à jour.');
        redirect('patient_rdv_show', ['id' => $id]);
    }

    public function patientCancel(): void
    {
        requireRole('patient');
        requireValidCsrf('patient_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
            flash('error', 'Seul un rendez-vous en attente ou confirmé peut être annulé.');
            redirect('patient_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateStatus($id, 'annule');
        flash('success', 'Le rendez-vous a été annulé.');
        redirect('patient_rdv');
    }

    public function patientDelete(): void
    {
        requireRole('patient');
        requireValidCsrf('patient_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['annule', 'refuse'], true)) {
            flash('error', 'Vous ne pouvez supprimer que les rendez-vous annulés ou refusés.');
            redirect('patient_rdv');
        }

        $this->rdvModel->delete($id);
        flash('success', 'Le rendez-vous a été supprimé.');
        redirect('patient_rdv');
    }

    public function doctorToday(): void
    {
        requireRole('medecin');
        $this->page = 'doctor_rdv_today';
        $this->title = 'Agenda du jour - Medix';
        $this->renderDoctorList('today', date('Y-m-d'));
    }

    public function doctorPending(): void
    {
        requireRole('medecin');
        $this->page = 'doctor_rdv_pending';
        $this->title = 'Demandes en attente - Medix';
        $this->renderDoctorList('pending');
    }

    public function doctorHistory(): void
    {
        requireRole('medecin');
        $this->page = 'doctor_rdv_history';
        $this->title = 'Historique des rendez-vous - Medix';
        $this->renderDoctorList('history');
    }

    private function renderDoctorList(string $mode, string $forcedDate = ''): void
    {
        $medecinId = (int) $_SESSION['user_id'];
        $filters = [
            'medecin_id' => $medecinId,
            'statut' => $mode === 'pending' ? 'en_attente' : trim((string) ($_GET['statut'] ?? '')),
            'date' => $forcedDate !== '' ? $forcedDate : trim((string) ($_GET['date'] ?? '')),
            'patient_id' => (int) ($_GET['patient_id'] ?? 0),
            'search' => trim((string) ($_GET['q'] ?? '')),
        ];

        $total = $this->rdvModel->countFiltered($filters);
        $pg = paginate($total, 10, (int) ($_GET['p'] ?? 1));
        $order = $mode === 'history' ? 'DESC' : 'ASC';
        $appointments = $this->rdvModel->getFiltered($filters, $pg['per_page'], $pg['offset'], $order);
        $patients = $this->userModel->getDoctorPatients($medecinId, '', 100, 0);

        $this->render('doctor/rdv_list', [
            'mode' => $mode,
            'appointments' => $appointments,
            'patients' => $patients,
            'filters' => $filters,
            'pg' => $pg,
        ]);
    }

    public function doctorShow(): void
    {
        requireRole('medecin');
        $this->page = 'doctor_rdv_show';
        $this->title = 'Détail de la consultation - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }

        $fiche = (new FicheRendezVous())->findByRendezVous($id);
        $this->render('doctor/rdv_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
            'slots' => $this->timeSlots(),
        ]);
    }

    public function doctorUpdateStatus(): void
    {
        requireRole('medecin');
        requireValidCsrf('doctor_dashboard');

        $id = (int) ($_POST['id'] ?? 0);
        $statut = trim((string) ($_POST['statut'] ?? ''));
        $motifRefus = trim((string) ($_POST['motif_refus'] ?? ''));
        $redirectTo = trim((string) ($_POST['redirect_to'] ?? 'doctor_rdv_show'));

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }

        $allowed = ['confirme', 'refuse', 'termine', 'annule'];
        if (!in_array($statut, $allowed, true)) {
            flash('error', 'Statut invalide.');
            redirect('doctor_rdv_show', ['id' => $id]);
        }

        if ($statut === 'refuse' && $motifRefus === '') {
            flash('error', 'Veuillez indiquer un motif de refus.');
            redirect('doctor_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateStatus($id, $statut, $statut === 'refuse' ? $motifRefus : null);
        flash('success', 'Le statut du rendez-vous a été mis à jour (' . statutLabel($statut) . ').');

        if (in_array($redirectTo, ['doctor_dashboard', 'doctor_rdv_today', 'doctor_rdv_pending', 'doctor_rdv_history'], true)) {
            redirect($redirectTo);
        }
        redirect('doctor_rdv_show', ['id' => $id]);
    }

    public function doctorReschedule(): void
    {
        requireRole('medecin');
        requireValidCsrf('doctor_rdv_history');

        $id = (int) ($_POST['id'] ?? 0);
        $date = trim((string) ($_POST['date'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $medecinId = (int) $_SESSION['user_id'];

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== $medecinId) {
            (new ErrorController())->forbidden();
            return;
        }
        if (in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)) {
            flash('error', 'Ce rendez-vous ne peut pas être replanifié.');
            redirect('doctor_rdv_show', ['id' => $id]);
        }

        $dateHeure = $this->buildDateTime($date, $heure);
        if ($dateHeure === null || $dateHeure <= date('Y-m-d H:i:s')) {
            flash('error', 'Veuillez choisir une date et une heure futures valides.');
            redirect('doctor_rdv_show', ['id' => $id]);
        }
        if ($this->rdvModel->isSlotTaken($medecinId, $dateHeure, $id)) {
            flash('error', 'Ce créneau est déjà occupé dans votre agenda.');
            redirect('doctor_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->reschedule($id, $dateHeure);
        flash('success', 'Le rendez-vous a été replanifié au ' . formatDateFr($dateHeure, true) . '.');
        redirect('doctor_rdv_show', ['id' => $id]);
    }

    public function adminList(): void
    {
        requireRole('admin');
        $this->page = 'admin_rdv';
        $this->title = 'Tous les rendez-vous - Medix';

        $filters = [
            'statut' => trim((string) ($_GET['statut'] ?? '')),
            'medecin_id' => (int) ($_GET['medecin_id'] ?? 0),
            'date' => trim((string) ($_GET['date'] ?? '')),
            'search' => trim((string) ($_GET['q'] ?? '')),
        ];

        $total = $this->rdvModel->countFiltered($filters);
        $pg = paginate($total, 12, (int) ($_GET['p'] ?? 1));
        $appointments = $this->rdvModel->getFiltered($filters, $pg['per_page'], $pg['offset'], 'DESC');
        $doctors = $this->userModel->getAllDoctors();

        $this->render('admin/rdv_list', [
            'appointments' => $appointments,
            'doctors' => $doctors,
            'filters' => $filters,
            'pg' => $pg,
        ]);
    }

    public function adminByStatus(): void
    {
        requireRole('admin');
        $this->page = 'admin_rdv_by_status';
        $this->title = 'Rendez-vous par statut - Medix';

        $activeStatut = trim((string) ($_GET['statut'] ?? 'en_attente'));
        $validStatuses = ['en_attente', 'confirme', 'termine', 'annule', 'refuse'];
        if (!in_array($activeStatut, $validStatuses, true)) {
            $activeStatut = 'en_attente';
        }

        $statusCounts = $this->rdvModel->countByStatus();
        $total = $this->rdvModel->countFiltered(['statut' => $activeStatut]);
        $pg = paginate($total, 12, (int) ($_GET['p'] ?? 1));
        $appointments = $this->rdvModel->getFiltered(['statut' => $activeStatut], $pg['per_page'], $pg['offset'], 'DESC');

        $this->render('admin/rdv_by_status', [
            'activeStatut' => $activeStatut,
            'statusCounts' => $statusCounts,
            'appointments' => $appointments,
            'pg' => $pg,
        ]);
    }

    public function adminShow(): void
    {
        requireRole('admin');
        $this->page = 'admin_rdv_show';
        $this->title = 'Détail du rendez-vous - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        $fiche = (new FicheRendezVous())->findByRendezVous($id);

        $this->render('admin/rdv_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }

    public function adminUpdateStatus(): void
    {
        requireRole('admin');
        requireValidCsrf('admin_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $statut = trim((string) ($_POST['statut'] ?? ''));
        $motifRefus = trim((string) ($_POST['motif_refus'] ?? ''));

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }

        $valid = ['en_attente', 'confirme', 'termine', 'annule', 'refuse'];
        if (!in_array($statut, $valid, true)) {
            flash('error', 'Statut invalide.');
            redirect('admin_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateStatus($id, $statut, $statut === 'refuse' && $motifRefus !== '' ? $motifRefus : null);
        flash('success', 'Statut mis à jour avec succès.');
        redirect('admin_rdv_show', ['id' => $id]);
    }

    public function adminDelete(): void
    {
        requireRole('admin');
        requireValidCsrf('admin_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }

        $this->rdvModel->delete($id);
        flash('success', 'Le rendez-vous a été supprimé.');
        redirect('admin_rdv');
    }
}
