<?php





class MezenRendezVousController extends MezenController
{
    private MezenRendezVousRepository $rdvModel;
    private MezenUserRepository $userModel;

    public function __construct()
    {
        $this->rdvModel = new MezenRendezVousRepository();
        $this->userModel = new MezenUserRepository();
    }

    private function allowedConsultationModes(): array
    {
        return ['presentiel', 'teams_outlook', 'google_meet_gmail'];
    }

    private function validateMeetingInputs(string $mode, string $emailMeet): array
    {
        $errors = [];
        if (!in_array($mode, $this->allowedConsultationModes(), true)) {
            $errors['mode_consultation'] = 'Veuillez choisir un mode de consultation valide.';
        }
        if ($mode !== 'presentiel') {
            if ($emailMeet === '') {
                $errors['email_meet'] = $mode === 'teams_outlook'
                    ? 'Veuillez saisir votre adresse Outlook / Teams pour recevoir la réunion.'
                    : 'Veuillez saisir votre adresse Gmail / Google pour recevoir le lien Google Meet.';
            } elseif (!filter_var($emailMeet, FILTER_VALIDATE_EMAIL) || mb_strlen($emailMeet) > 190) {
                $errors['email_meet'] = 'Adresse e-mail de visioconférence invalide.';
            }
        }
        return $errors;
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
        mezen_rendez_vous_requireRole('patient');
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
        $pg = mezen_rendez_vous_paginate($total, 8, (int) ($_GET['p'] ?? 1));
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
        mezen_rendez_vous_requireRole('patient');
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
        mezen_rendez_vous_requireRole('patient');
        mezen_rendez_vous_requireValidCsrf('patient_rdv_create');

        $patientId = (int) $_SESSION['user_id'];
        $medecinId = (int) ($_POST['medecin_id'] ?? 0);
        $date = trim((string) ($_POST['date'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $modeConsultation = trim((string) ($_POST['mode_consultation'] ?? 'presentiel'));
        $emailMeet = trim((string) ($_POST['email_meet'] ?? ''));
        if ($modeConsultation === 'presentiel') {
            $emailMeet = '';
        }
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

        $errors += $this->validateMeetingInputs($modeConsultation, $emailMeet);

        if ($errors !== []) {
            $_SESSION['rdv_old'] = [
                'medecin_id' => (string) $medecinId,
                'date' => $date,
                'heure' => $heure,
                'motif' => $motif,
                'mode_consultation' => $modeConsultation,
                'email_meet' => $emailMeet,
            ];
            $_SESSION['rdv_errors'] = $errors;
            mezen_rendez_vous_redirect('patient_rdv_create');
        }

        require_once ROOT . '/app/models/MezenRendezVousModel.php';
        $rdvEntity = new MezenRendezVousModel(
            null,
            $patientId,
            $medecinId,
            $dateHeure,
            $motif,
            'en_attente',
            null,
            null,
            $modeConsultation,
            $emailMeet !== '' ? $emailMeet : null,
            null
        );

        try {
            $id = $this->rdvModel->create([
                'patient_id' => $rdvEntity->getPatientId(),
                'medecin_id' => $rdvEntity->getMedecinId(),
                'date_heure' => $rdvEntity->getDateHeure(),
                'motif' => $rdvEntity->getMotif(),
                'mode_consultation' => $rdvEntity->getModeConsultation(),
                'email_meet' => $rdvEntity->getEmailMeet(),
                'lien_meet' => $rdvEntity->getLienMeet(),
                'statut' => $rdvEntity->getStatut(),
            ]);
            mezen_rendez_vous_flash('success', 'Votre demande de rendez-vous a été enregistrée.');
            mezen_rendez_vous_redirect('patient_rdv_show', ['id' => $id]);
        } catch (\PDOException) {
            $_SESSION['rdv_old'] = [
                'medecin_id' => (string) $medecinId,
                'date' => $date,
                'heure' => $heure,
                'motif' => $motif,
                'mode_consultation' => $modeConsultation,
                'email_meet' => $emailMeet,
            ];
            $_SESSION['rdv_errors'] = ['heure' => 'Ce créneau vient d\'être réservé. Veuillez en choisir un autre.'];
            mezen_rendez_vous_redirect('patient_rdv_create');
        }
    }

    public function patientShow(): void
    {
        mezen_rendez_vous_requireRole('patient');
        $this->page = 'patient_rdv_show';
        $this->title = 'Détails du rendez-vous - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $fiche = (new MezenFicheRendezVousRepository())->findByRendezVous($id);
        $this->render('patient/rdv_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }

    public function patientEditForm(): void
    {
        mezen_rendez_vous_requireRole('patient');
        $this->page = 'patient_rdv_edit';
        $this->title = 'Modifier le rendez-vous - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
            mezen_rendez_vous_flash('error', 'Ce rendez-vous ne peut plus être modifié.');
            mezen_rendez_vous_redirect('patient_rdv_show', ['id' => $id]);
        }

        $old = $_SESSION['rdv_edit_old'] ?? [
            'medecin_id' => (string) $rdv['medecin_id'],
            'date' => date('Y-m-d', strtotime($rdv['date_heure'])),
            'heure' => date('H:i', strtotime($rdv['date_heure'])),
            'motif' => $rdv['motif'],
            'mode_consultation' => $rdv['mode_consultation'] ?? 'presentiel',
            'email_meet' => $rdv['email_meet'] ?? '',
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
        mezen_rendez_vous_requireRole('patient');
        $id = (int) ($_POST['id'] ?? 0);
        mezen_rendez_vous_requireValidCsrf('patient_rdv');

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
            mezen_rendez_vous_flash('error', 'Ce rendez-vous ne peut plus être modifié.');
            mezen_rendez_vous_redirect('patient_rdv_show', ['id' => $id]);
        }

        $medecinId = (int) ($_POST['medecin_id'] ?? 0);
        $date = trim((string) ($_POST['date'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $modeConsultation = trim((string) ($_POST['mode_consultation'] ?? 'presentiel'));
        $emailMeet = trim((string) ($_POST['email_meet'] ?? ''));
        if ($modeConsultation === 'presentiel') {
            $emailMeet = '';
        }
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

        $errors += $this->validateMeetingInputs($modeConsultation, $emailMeet);

        if ($errors !== []) {
            $_SESSION['rdv_edit_old'] = [
                'medecin_id' => (string) $medecinId,
                'date' => $date,
                'heure' => $heure,
                'motif' => $motif,
                'mode_consultation' => $modeConsultation,
                'email_meet' => $emailMeet,
            ];
            $_SESSION['rdv_edit_errors'] = $errors;
            mezen_rendez_vous_redirect('patient_rdv_edit', ['id' => $id]);
        }

        $this->rdvModel->update($id, [
            'medecin_id' => $medecinId,
            'date_heure' => $dateHeure,
            'motif' => $motif,
            'mode_consultation' => $modeConsultation,
            'email_meet' => $emailMeet !== '' ? $emailMeet : null,
        ]);
        if ($modeConsultation === 'presentiel') {
            $this->rdvModel->updateMeetingLink($id, null);
        }
        if ($rdv['statut'] === 'confirme' && ($dateHeure !== $rdv['date_heure'] || $medecinId !== (int) $rdv['medecin_id'])) {
            $this->rdvModel->updateStatus($id, 'en_attente');
        }

        mezen_rendez_vous_flash('success', 'Le rendez-vous a été mis à jour.');
        mezen_rendez_vous_redirect('patient_rdv_show', ['id' => $id]);
    }

    public function patientCancel(): void
    {
        mezen_rendez_vous_requireRole('patient');
        mezen_rendez_vous_requireValidCsrf('patient_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['en_attente', 'confirme'], true)) {
            mezen_rendez_vous_flash('error', 'Seul un rendez-vous en attente ou confirmé peut être annulé.');
            mezen_rendez_vous_redirect('patient_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateStatus($id, 'annule');
        mezen_rendez_vous_flash('success', 'Le rendez-vous a été annulé.');
        mezen_rendez_vous_redirect('patient_rdv');
    }

    public function patientDelete(): void
    {
        mezen_rendez_vous_requireRole('patient');
        mezen_rendez_vous_requireValidCsrf('patient_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }
        if (!in_array($rdv['statut'], ['annule', 'refuse'], true)) {
            mezen_rendez_vous_flash('error', 'Vous ne pouvez supprimer que les rendez-vous annulés ou refusés.');
            mezen_rendez_vous_redirect('patient_rdv');
        }

        $this->rdvModel->delete($id);
        mezen_rendez_vous_flash('success', 'Le rendez-vous a été supprimé.');
        mezen_rendez_vous_redirect('patient_rdv');
    }

    public function doctorToday(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_rdv_today';
        $this->title = 'Agenda du jour - Medix';
        $this->renderDoctorList('today', date('Y-m-d'));
    }

    public function doctorPending(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_rdv_pending';
        $this->title = 'Demandes en attente - Medix';
        $this->renderDoctorList('pending');
    }

    public function doctorHistory(): void
    {
        mezen_rendez_vous_requireRole('medecin');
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
        $pg = mezen_rendez_vous_paginate($total, 10, (int) ($_GET['p'] ?? 1));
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
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_rdv_show';
        $this->title = 'Détail de la consultation - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $fiche = (new MezenFicheRendezVousRepository())->findByRendezVous($id);
        $this->render('doctor/rdv_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
            'slots' => $this->timeSlots(),
        ]);
    }

    public function doctorUpdateStatus(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        mezen_rendez_vous_requireValidCsrf('doctor_dashboard');

        $id = (int) ($_POST['id'] ?? 0);
        $statut = trim((string) ($_POST['statut'] ?? ''));
        $motifRefus = trim((string) ($_POST['motif_refus'] ?? ''));
        $redirectTo = trim((string) ($_POST['redirect_to'] ?? 'doctor_rdv_show'));

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $allowed = ['confirme', 'refuse', 'termine', 'annule'];
        if (!in_array($statut, $allowed, true)) {
            mezen_rendez_vous_flash('error', 'Statut invalide.');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }

        if ($statut === 'refuse' && $motifRefus === '') {
            mezen_rendez_vous_flash('error', 'Veuillez indiquer un motif de refus.');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateStatus($id, $statut, $statut === 'refuse' ? $motifRefus : null);
        $extraMsg = '';
        if ($statut === 'confirme' && ($rdv['mode_consultation'] ?? 'presentiel') !== 'presentiel') {
            $rdv['statut'] = 'confirme';
            $sent = $this->sendRemoteMeetingEmail($rdv);
            $extraMsg = $sent
                ? ' Un e-mail avec le lien de visioconférence a été envoyé au patient.'
                : ' L’e-mail de visioconférence a été enregistré dans le journal (storage/logs/mail.log).';
        }
        mezen_rendez_vous_flash('success', 'Le statut du rendez-vous a été mis à jour (' . mezen_rendez_vous_statutLabel($statut) . ').' . $extraMsg);

        if (in_array($redirectTo, ['doctor_dashboard', 'doctor_rdv_today', 'doctor_rdv_pending', 'doctor_rdv_history'], true)) {
            mezen_rendez_vous_redirect($redirectTo);
        }
        mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
    }

    public function doctorReschedule(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        mezen_rendez_vous_requireValidCsrf('doctor_rdv_history');

        $id = (int) ($_POST['id'] ?? 0);
        $date = trim((string) ($_POST['date'] ?? ''));
        $heure = trim((string) ($_POST['heure'] ?? ''));
        $medecinId = (int) $_SESSION['user_id'];

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== $medecinId) {
            (new MezenErrorController())->forbidden();
            return;
        }
        if (in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)) {
            mezen_rendez_vous_flash('error', 'Ce rendez-vous ne peut pas être replanifié.');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }

        $dateHeure = $this->buildDateTime($date, $heure);
        if ($dateHeure === null || $dateHeure <= date('Y-m-d H:i:s')) {
            mezen_rendez_vous_flash('error', 'Veuillez choisir une date et une heure futures valides.');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }
        if ($this->rdvModel->isSlotTaken($medecinId, $dateHeure, $id)) {
            mezen_rendez_vous_flash('error', 'Ce créneau est déjà occupé dans votre agenda.');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->reschedule($id, $dateHeure);
        mezen_rendez_vous_flash('success', 'Le rendez-vous a été replanifié au ' . mezen_rendez_vous_formatDateFr($dateHeure, true) . '.');
        mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
    }

    public function doctorUpdateMeet(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        mezen_rendez_vous_requireValidCsrf('doctor_rdv_history');

        $id = (int) ($_POST['id'] ?? 0);
        $lienMeet = trim((string) ($_POST['lien_meet'] ?? ''));

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }
        if (($rdv['mode_consultation'] ?? 'presentiel') === 'presentiel') {
            mezen_rendez_vous_flash('error', 'Ce rendez-vous est en présentiel.');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }
        if ($lienMeet !== '' && (!filter_var($lienMeet, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $lienMeet) || mb_strlen($lienMeet) > 500)) {
            mezen_rendez_vous_flash('error', 'Le lien de visioconférence doit être une URL valide (https://...).');
            mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateMeetingLink($id, $lienMeet !== '' ? $lienMeet : null);
        $extraMsg = '';
        if ($lienMeet !== '' && ($rdv['statut'] ?? '') === 'confirme') {
            $rdv['lien_meet'] = $lienMeet;
            $sent = $this->sendRemoteMeetingEmail($rdv);
            $extraMsg = $sent
                ? ' Le lien a été envoyé par e-mail au patient.'
                : ' L’e-mail contenant le lien a été journalisé dans storage/logs/mail.log.';
        }
        mezen_rendez_vous_flash('success', 'Le lien de visioconférence a été enregistré.' . $extraMsg);
        mezen_rendez_vous_redirect('doctor_rdv_show', ['id' => $id]);
    }

    public function adminUpdateMeet(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $lienMeet = trim((string) ($_POST['lien_meet'] ?? ''));

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        if (($rdv['mode_consultation'] ?? 'presentiel') === 'presentiel') {
            mezen_rendez_vous_flash('error', 'Ce rendez-vous est en présentiel.');
            mezen_rendez_vous_redirect('admin_rdv_show', ['id' => $id]);
        }
        if ($lienMeet !== '' && (!filter_var($lienMeet, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $lienMeet) || mb_strlen($lienMeet) > 500)) {
            mezen_rendez_vous_flash('error', 'Le lien de visioconférence doit être une URL valide (https://...).');
            mezen_rendez_vous_redirect('admin_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateMeetingLink($id, $lienMeet !== '' ? $lienMeet : null);
        $extraMsg = '';
        if ($lienMeet !== '' && ($rdv['statut'] ?? '') === 'confirme') {
            $rdv['lien_meet'] = $lienMeet;
            $sent = $this->sendRemoteMeetingEmail($rdv);
            $extraMsg = $sent
                ? ' Le lien a été envoyé par e-mail au patient.'
                : ' L’e-mail contenant le lien a été journalisé dans storage/logs/mail.log.';
        }
        mezen_rendez_vous_flash('success', 'Le lien de visioconférence a été mis à jour.' . $extraMsg);
        mezen_rendez_vous_redirect('admin_rdv_show', ['id' => $id]);
    }

    public function adminList(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_rdv';
        $this->title = 'Tous les rendez-vous - Medix';

        $filters = [
            'statut' => trim((string) ($_GET['statut'] ?? '')),
            'medecin_id' => (int) ($_GET['medecin_id'] ?? 0),
            'date' => trim((string) ($_GET['date'] ?? '')),
            'search' => trim((string) ($_GET['q'] ?? '')),
        ];

        $total = $this->rdvModel->countFiltered($filters);
        $pg = mezen_rendez_vous_paginate($total, 12, (int) ($_GET['p'] ?? 1));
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
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_rdv_by_status';
        $this->title = 'Rendez-vous par statut - Medix';

        $activeStatut = trim((string) ($_GET['statut'] ?? 'en_attente'));
        $validStatuses = ['en_attente', 'confirme', 'termine', 'annule', 'refuse'];
        if (!in_array($activeStatut, $validStatuses, true)) {
            $activeStatut = 'en_attente';
        }

        $statusCounts = $this->rdvModel->countByStatus();
        $total = $this->rdvModel->countFiltered(['statut' => $activeStatut]);
        $pg = mezen_rendez_vous_paginate($total, 12, (int) ($_GET['p'] ?? 1));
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
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_rdv_show';
        $this->title = 'Détail du rendez-vous - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }
        $fiche = (new MezenFicheRendezVousRepository())->findByRendezVous($id);

        $this->render('admin/rdv_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }

    public function adminUpdateStatus(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $statut = trim((string) ($_POST['statut'] ?? ''));
        $motifRefus = trim((string) ($_POST['motif_refus'] ?? ''));

        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }

        $valid = ['en_attente', 'confirme', 'termine', 'annule', 'refuse'];
        if (!in_array($statut, $valid, true)) {
            mezen_rendez_vous_flash('error', 'Statut invalide.');
            mezen_rendez_vous_redirect('admin_rdv_show', ['id' => $id]);
        }

        $this->rdvModel->updateStatus($id, $statut, $statut === 'refuse' && $motifRefus !== '' ? $motifRefus : null);
        $extraMsg = '';
        if ($statut === 'confirme' && ($rdv['mode_consultation'] ?? 'presentiel') !== 'presentiel') {
            $rdv['statut'] = 'confirme';
            $sent = $this->sendRemoteMeetingEmail($rdv);
            $extraMsg = $sent
                ? ' E-mail de visioconférence envoyé au patient.'
                : ' E-mail enregistré dans storage/logs/mail.log.';
        }
        mezen_rendez_vous_flash('success', 'Statut mis à jour avec succès.' . $extraMsg);
        mezen_rendez_vous_redirect('admin_rdv_show', ['id' => $id]);
    }

    public function adminDelete(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_rdv');

        $id = (int) ($_POST['id'] ?? 0);
        $rdv = $this->rdvModel->findById($id);
        if (!$rdv) {
            (new MezenErrorController())->notFound();
            return;
        }

        $this->rdvModel->delete($id);
        mezen_rendez_vous_flash('success', 'Le rendez-vous a été supprimé.');
        mezen_rendez_vous_redirect('admin_rdv');
    }

    public static function buildRemoteMeetingEmailPayload(array $rdv): array
    {
        $mode = (string) ($rdv['mode_consultation'] ?? 'presentiel');
        $isTeams = $mode === 'teams_outlook';
        $platformLabel = $isTeams ? 'Microsoft Teams (Outlook)' : 'Google Meet (Gmail)';
        $directLink = trim((string) ($rdv['lien_meet'] ?? ''));
        $calendarLink = mezen_rendez_vous_calendarInviteUrl($rdv);
        $primaryLink = $directLink !== '' ? $directLink : $calendarLink;

        $patientName = trim(($rdv['patient_prenom'] ?? '') . ' ' . ($rdv['patient_nom'] ?? '')) ?: 'Patient';
        $doctorName = trim('Dr ' . ($rdv['medecin_prenom'] ?? '') . ' ' . ($rdv['medecin_nom'] ?? ''));
        $dateLabel = mezen_rendez_vous_formatDateFr((string) ($rdv['date_heure'] ?? ''), true);
        $motif = (string) ($rdv['motif'] ?? '');

        $subject = "Confirmation de votre rendez-vous à distance ({$platformLabel}) – The MediX";
        $safePatient = mezen_rendez_vous_e($patientName);
        $safeDoctor = mezen_rendez_vous_e($doctorName);
        $safeDate = mezen_rendez_vous_e($dateLabel);
        $safePlatform = mezen_rendez_vous_e($platformLabel);
        $safeMotif = mezen_rendez_vous_e($motif);
        $safePrimary = mezen_rendez_vous_e($primaryLink);
        $safeCalendar = mezen_rendez_vous_e($calendarLink);

        $html = '<div style="font-family:Segoe UI,Arial,sans-serif;line-height:1.55;color:#0f172a;">'
            . '<p>Bonjour <strong>' . $safePatient . '</strong>,</p>'
            . '<p>Votre rendez-vous médical à distance a été <strong>accepté et confirmé</strong> par <strong>' . $safeDoctor . '</strong>.</p>'
            . '<ul>'
            . '<li><strong>Date et heure :</strong> ' . $safeDate . '</li>'
            . '<li><strong>Plateforme :</strong> ' . $safePlatform . '</li>'
            . '<li><strong>Motif :</strong> ' . $safeMotif . '</li>'
            . '</ul>';

        if ($primaryLink !== '') {
            $btnLabel = $directLink !== ''
                ? 'Rejoindre la consultation (' . $safePlatform . ')'
                : 'Ouvrir l’invitation ' . $safePlatform;
            $html .= '<p style="margin:18px 0;">'
                . '<a href="' . $safePrimary . '" style="display:inline-block;padding:12px 20px;background:#0e9fb1;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;">'
                . $btnLabel
                . '</a></p>'
                . '<p>Lien direct : <a href="' . $safePrimary . '">' . $safePrimary . '</a></p>';
        }

        if ($directLink !== '' && $calendarLink !== '' && $directLink !== $calendarLink) {
            $html .= '<p>Ajouter à votre calendrier : <a href="' . $safeCalendar . '">Planifier dans ' . $safePlatform . '</a></p>';
        }

        $html .= '<p>Cordialement,<br><strong>L’équipe The MediX</strong></p></div>';

        $text = "Bonjour {$patientName},\n"
            . "Votre rendez-vous à distance avec {$doctorName} ({$dateLabel}) via {$platformLabel} a été confirmé.\n"
            . "Motif : {$motif}\n"
            . ($primaryLink !== '' ? "Lien {$platformLabel} : {$primaryLink}\n" : '');

        $recipients = [];
        foreach ([(string) ($rdv['email_meet'] ?? ''), (string) ($rdv['patient_email'] ?? '')] as $addr) {
            $addr = trim($addr);
            if ($addr !== '' && filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                $recipients[strtolower($addr)] = $addr;
            }
        }

        return [
            'recipients' => array_values($recipients),
            'recipient_name' => $patientName,
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
        ];
    }

    private function sendRemoteMeetingEmail(array $rdv): bool
    {
        $payload = self::buildRemoteMeetingEmailPayload($rdv);
        if ($payload['recipients'] === []) {
            return false;
        }

        $mailFile = ROOT . '/app/config/MergedMail.php';
        $cfg = is_file($mailFile) ? (require $mailFile) : [];
        $fromEmail = trim((string) ($cfg['from_email'] ?? ''));
        $fromName = trim((string) ($cfg['from_name'] ?? '')) ?: 'The MediX';
        if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
            $this->logMailFallback(implode(', ', $payload['recipients']), $payload['subject'], $payload['text']);
            return false;
        }

        $allDelivered = true;
        foreach ($payload['recipients'] as $toEmail) {
            $delivered = false;

            $brevoKey = trim((string) ($cfg['brevo_api_key'] ?? ''));
            if ($brevoKey !== '' && function_exists('curl_init')) {
                try {
                    $curl = curl_init('https://api.brevo.com/v3/smtp/email');
                    if ($curl !== false) {
                        $body = json_encode([
                            'sender' => ['name' => $fromName, 'email' => $fromEmail],
                            'to' => [['email' => $toEmail, 'name' => $payload['recipient_name']]],
                            'subject' => $payload['subject'],
                            'htmlContent' => $payload['html'],
                        ], JSON_THROW_ON_ERROR);
                        curl_setopt_array($curl, [
                            CURLOPT_POST => true,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_TIMEOUT => 12,
                            CURLOPT_HTTPHEADER => [
                                'api-key: ' . $brevoKey,
                                'Content-Type: application/json',
                                'Accept: application/json',
                            ],
                            CURLOPT_POSTFIELDS => $body,
                        ]);
                        $caBundle = 'C:/xampp/apache/bin/curl-ca-bundle.crt';
                        if ((string) ini_get('curl.cainfo') === '' && is_file($caBundle)) {
                            curl_setopt($curl, CURLOPT_CAINFO, $caBundle);
                        }
                        $resp = curl_exec($curl);
                        $code = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                        $err = curl_error($curl);
                        curl_close($curl);

                        if (is_string($resp) && $code >= 200 && $code < 300) {
                            $delivered = true;
                        } else {
                            $this->logMailFallback($toEmail, 'BREVO_ERR: ' . $payload['subject'], $err ?: (string) $resp);
                        }
                    }
                } catch (Throwable $e) {
                    $this->logMailFallback($toEmail, 'BREVO_ERR: ' . $payload['subject'], $e->getMessage());
                }
            }

            $smtpHost = trim((string) ($cfg['smtp_host'] ?? ''));
            $smtpUser = trim((string) ($cfg['smtp_username'] ?? ''));
            $smtpPass = (string) ($cfg['smtp_password'] ?? '');
            if (!$delivered && $smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '') {
                try {
                    require_once ROOT . '/app/libs/naim_doissier_medicale/PHPMailer/src/Exception.php';
                    require_once ROOT . '/app/libs/naim_doissier_medicale/PHPMailer/src/PHPMailer.php';
                    require_once ROOT . '/app/libs/naim_doissier_medicale/PHPMailer/src/SMTP.php';

                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    $mail->isSMTP();
                    $mail->Host = $smtpHost;
                    $mail->SMTPAuth = true;
                    $mail->Username = $smtpUser;
                    $mail->Password = $smtpPass;
                    $mail->Port = (int) ($cfg['smtp_port'] ?? 587) ?: 587;
                    $mail->SMTPSecure = ($cfg['smtp_secure'] ?? 'tls') === 'ssl'
                        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->CharSet = 'UTF-8';
                    $mail->Timeout = 12;
                    $mail->setFrom($fromEmail, $fromName);
                    $mail->addAddress($toEmail, $payload['recipient_name']);
                    $mail->isHTML(true);
                    $mail->Subject = $payload['subject'];
                    $mail->Body = $payload['html'];
                    $mail->AltBody = $payload['text'];
                    if ($mail->send()) {
                        $delivered = true;
                    }
                } catch (Throwable $e) {
                    $this->logMailFallback($toEmail, 'SMTP_ERR: ' . $payload['subject'], $e->getMessage());
                }
            }

            if (!$delivered) {
                $this->logMailFallback($toEmail, $payload['subject'], $payload['text']);
                $allDelivered = false;
            }
        }

        return $allDelivered;
    }

    private function logMailFallback(string $toEmail, string $subject, string $body): void
    {
        $dir = ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $line = sprintf(
            "[%s] TO=%s | SUBJECT=%s | BODY=%s%s",
            date('Y-m-d H:i:s'),
            $toEmail,
            $subject,
            preg_replace('/\s+/', ' ', trim($body)),
            PHP_EOL
        );
        @file_put_contents($dir . '/mail.log', $line, FILE_APPEND | LOCK_EX);
    }
}
