<?php





class MezenOrdonnanceController extends MezenController
{
    private MezenOrdonnanceRepository $ordModel;
    private MezenLigneOrdonnanceRepository $ligneModel;
    private MezenUserRepository $userModel;
    private MezenRendezVousRepository $rdvModel;

    public function __construct()
    {
        $this->ordModel = new MezenOrdonnanceRepository();
        $this->ligneModel = new MezenLigneOrdonnanceRepository();
        $this->userModel = new MezenUserRepository();
        $this->rdvModel = new MezenRendezVousRepository();
    }

    private function extractLinesFromPost(): array
    {
        $medicaments = $_POST['medicament'] ?? [];
        $dosages = $_POST['dosage'] ?? [];
        $formes = $_POST['forme'] ?? [];
        $frequences = $_POST['frequence'] ?? [];
        $durees = $_POST['duree'] ?? [];
        $quantites = $_POST['quantite'] ?? [];
        $instructions = $_POST['instructions'] ?? [];

        if (!is_array($medicaments)) {
            return [];
        }

        $lines = [];
        $count = count($medicaments);
        for ($i = 0; $i < $count; $i++) {
            $med = trim((string) ($medicaments[$i] ?? ''));
            $dos = trim((string) ($dosages[$i] ?? ''));
            $frm = trim((string) ($formes[$i] ?? ''));
            $frq = trim((string) ($frequences[$i] ?? ''));
            $dur = trim((string) ($durees[$i] ?? ''));
            $qty = trim((string) ($quantites[$i] ?? ''));
            $ins = trim((string) ($instructions[$i] ?? ''));

            if ($med === '' && $dos === '' && $frm === '' && $frq === '' && $dur === '' && $qty === '') {
                continue;
            }

            $lines[] = [
                'medicament' => $med,
                'dosage' => $dos,
                'forme' => $frm,
                'frequence' => $frq,
                'duree' => $dur,
                'quantite' => $qty,
                'instructions' => $ins,
            ];
        }
        return $lines;
    }

    private function validatePrescriptionData(int $medecinId, int $patientId, int $rdvId, string $dateEmission, string $diagnostic, array $lines): array
    {
        $errors = [];
        $patient = $this->userModel->findById($patientId);
        if (!$patient || $patient['role'] !== 'patient') {
            $errors['patient_id'] = 'Veuillez sélectionner un patient valide.';
        }

        if ($rdvId > 0) {
            $rdv = $this->rdvModel->findById($rdvId);
            if (!$rdv || (int) $rdv['medecin_id'] !== $medecinId || (int) $rdv['patient_id'] !== $patientId) {
                $errors['rendez_vous_id'] = 'Le rendez-vous sélectionné ne correspond pas à ce patient.';
            }
        }

        $d = \DateTime::createFromFormat('Y-m-d', $dateEmission);
        if (!$d || $d->format('Y-m-d') !== $dateEmission) {
            $errors['date_emission'] = 'La date d\'émission est invalide.';
        }

        if ($diagnostic === '' || mb_strlen($diagnostic) < 3) {
            $errors['diagnostic'] = 'Le diagnostic est obligatoire (3 caractères min.).';
        }

        if ($lines === []) {
            $errors['lignes'] = 'Vous devez ajouter au moins une ligne de médicament.';
        } else {
            foreach ($lines as $idx => $line) {
                if (
                    $line['medicament'] === ''
                    || $line['dosage'] === ''
                    || $line['forme'] === ''
                    || $line['frequence'] === ''
                    || $line['duree'] === ''
                    || $line['quantite'] === ''
                ) {
                    $errors['lignes'] = 'Tous les champs obligatoires de la ligne #' . ($idx + 1) . ' doivent être renseignés.';
                    break;
                }
            }
        }

        return $errors;
    }

    public function patientList(): void
    {
        mezen_rendez_vous_requireRole('patient');
        $this->page = 'patient_ordonnances';
        $this->title = 'Mes ordonnances - Medix';

        $filters = [
            'patient_id' => (int) $_SESSION['user_id'],
            'search' => trim((string) ($_GET['q'] ?? '')),
        ];

        $total = $this->ordModel->countFiltered($filters);
        $pg = mezen_rendez_vous_paginate($total, 8, (int) ($_GET['p'] ?? 1));
        $ordonnances = $this->ordModel->getFiltered($filters, $pg['per_page'], $pg['offset']);

        $this->render('patient/ordonnances_list', [
            'ordonnances' => $ordonnances,
            'search' => $filters['search'],
            'pg' => $pg,
        ]);
    }

    public function patientShow(): void
    {
        mezen_rendez_vous_requireRole('patient');
        $this->page = 'patient_ordonnance_show';
        $this->title = 'Détail de l\'ordonnance - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $ord['patient_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $lignes = $this->ligneModel->getByOrdonnance($id);
        $this->render('patient/ordonnance_show', [
            'ord' => $ord,
            'lignes' => $lignes,
        ]);
    }

    public function doctorList(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_ordonnances';
        $this->title = 'Toutes mes ordonnances - Medix';

        $filters = [
            'medecin_id' => (int) $_SESSION['user_id'],
            'search' => trim((string) ($_GET['q'] ?? '')),
            'date' => trim((string) ($_GET['date'] ?? '')),
        ];

        $total = $this->ordModel->countFiltered($filters);
        $pg = mezen_rendez_vous_paginate($total, 10, (int) ($_GET['p'] ?? 1));
        $ordonnances = $this->ordModel->getFiltered($filters, $pg['per_page'], $pg['offset']);

        $this->render('doctor/ordonnances_list', [
            'ordonnances' => $ordonnances,
            'filters' => $filters,
            'pg' => $pg,
        ]);
    }

    public function doctorCreateForm(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_ordonnance_create';
        $this->title = 'Nouvelle ordonnance - Medix';

        $medecinId = (int) $_SESSION['user_id'];
        $patients = $this->userModel->getActivePatients();
        $appointments = $this->rdvModel->getDoctorCompletedOrConfirmedForForm($medecinId);

        $defaultOld = [
            'patient_id' => (string) ((int) ($_GET['patient_id'] ?? 0)),
            'rendez_vous_id' => (string) ((int) ($_GET['rdv_id'] ?? 0)),
            'date_emission' => date('Y-m-d'),
            'diagnostic' => '',
            'remarques' => '',
            'lignes' => [
                ['medicament' => '', 'dosage' => '', 'forme' => '', 'frequence' => '', 'duree' => '', 'quantite' => '', 'instructions' => ''],
            ],
        ];

        $old = $_SESSION['ord_old'] ?? $defaultOld;
        $errors = $_SESSION['ord_errors'] ?? [];
        unset($_SESSION['ord_old'], $_SESSION['ord_errors']);

        $this->render('doctor/ordonnance_create', [
            'patients' => $patients,
            'appointments' => $appointments,
            'old' => $old,
            'errors' => $errors,
        ], 'doctor/ordonnance_create_scripts');
    }

    public function doctorStore(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        mezen_rendez_vous_requireValidCsrf('doctor_ordonnance_create');

        $medecinId = (int) $_SESSION['user_id'];
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $rdvId = (int) ($_POST['rendez_vous_id'] ?? 0);
        $dateEmission = trim((string) ($_POST['date_emission'] ?? date('Y-m-d')));
        $diagnostic = trim((string) ($_POST['diagnostic'] ?? ''));
        $remarques = trim((string) ($_POST['remarques'] ?? ''));
        $lines = $this->extractLinesFromPost();

        $errors = $this->validatePrescriptionData($medecinId, $patientId, $rdvId, $dateEmission, $diagnostic, $lines);
        if ($errors !== []) {
            $_SESSION['ord_old'] = [
                'patient_id' => (string) $patientId,
                'rendez_vous_id' => (string) $rdvId,
                'date_emission' => $dateEmission,
                'diagnostic' => $diagnostic,
                'remarques' => $remarques,
                'lignes' => $lines !== [] ? $lines : [
                    ['medicament' => '', 'dosage' => '', 'forme' => '', 'frequence' => '', 'duree' => '', 'quantite' => '', 'instructions' => ''],
                ],
            ];
            $_SESSION['ord_errors'] = $errors;
            mezen_rendez_vous_redirect('doctor_ordonnance_create');
        }

        $id = $this->ordModel->create([
            'medecin_id' => $medecinId,
            'patient_id' => $patientId,
            'rendez_vous_id' => $rdvId > 0 ? $rdvId : null,
            'date_emission' => $dateEmission,
            'diagnostic' => $diagnostic,
            'remarques' => $remarques,
        ], $lines);

        mezen_rendez_vous_flash('success', 'L\'ordonnance a été créée avec succès.');
        mezen_rendez_vous_redirect('doctor_ordonnance_show', ['id' => $id]);
    }

    public function doctorShow(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_ordonnance_show';
        $this->title = 'Détail de l\'ordonnance - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $ord['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $lignes = $this->ligneModel->getByOrdonnance($id);
        $this->render('doctor/ordonnance_show', [
            'ord' => $ord,
            'lignes' => $lignes,
        ]);
    }

    public function doctorEditForm(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $this->page = 'doctor_ordonnance_edit';
        $this->title = 'Modifier l\'ordonnance - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }
        $medecinId = (int) $_SESSION['user_id'];
        if ((int) $ord['medecin_id'] !== $medecinId) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $lignes = $this->ligneModel->getByOrdonnance($id);
        $old = $_SESSION['ord_edit_old'] ?? [
            'patient_id' => (string) $ord['patient_id'],
            'rendez_vous_id' => (string) ($ord['rendez_vous_id'] ?? 0),
            'date_emission' => $ord['date_emission'],
            'diagnostic' => $ord['diagnostic'],
            'remarques' => $ord['remarques'] ?? '',
            'lignes' => $lignes !== [] ? $lignes : [
                ['medicament' => '', 'dosage' => '', 'forme' => '', 'frequence' => '', 'duree' => '', 'quantite' => '', 'instructions' => ''],
            ],
        ];
        $errors = $_SESSION['ord_edit_errors'] ?? [];
        unset($_SESSION['ord_edit_old'], $_SESSION['ord_edit_errors']);

        $this->render('doctor/ordonnance_edit', [
            'ord' => $ord,
            'patients' => $this->userModel->getActivePatients(),
            'appointments' => $this->rdvModel->getDoctorCompletedOrConfirmedForForm($medecinId),
            'old' => $old,
            'errors' => $errors,
        ], 'doctor/ordonnance_edit_scripts');
    }

    public function doctorUpdate(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        $id = (int) ($_POST['id'] ?? 0);
        mezen_rendez_vous_requireValidCsrf('doctor_ordonnances');

        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }
        $medecinId = (int) $_SESSION['user_id'];
        if ((int) $ord['medecin_id'] !== $medecinId) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $rdvId = (int) ($_POST['rendez_vous_id'] ?? 0);
        $dateEmission = trim((string) ($_POST['date_emission'] ?? ''));
        $diagnostic = trim((string) ($_POST['diagnostic'] ?? ''));
        $remarques = trim((string) ($_POST['remarques'] ?? ''));
        $lines = $this->extractLinesFromPost();

        $errors = $this->validatePrescriptionData($medecinId, $patientId, $rdvId, $dateEmission, $diagnostic, $lines);
        if ($errors !== []) {
            $_SESSION['ord_edit_old'] = [
                'patient_id' => (string) $patientId,
                'rendez_vous_id' => (string) $rdvId,
                'date_emission' => $dateEmission,
                'diagnostic' => $diagnostic,
                'remarques' => $remarques,
                'lignes' => $lines !== [] ? $lines : [
                    ['medicament' => '', 'dosage' => '', 'forme' => '', 'frequence' => '', 'duree' => '', 'quantite' => '', 'instructions' => ''],
                ],
            ];
            $_SESSION['ord_edit_errors'] = $errors;
            mezen_rendez_vous_redirect('doctor_ordonnance_edit', ['id' => $id]);
        }

        $this->ordModel->update($id, [
            'patient_id' => $patientId,
            'rendez_vous_id' => $rdvId > 0 ? $rdvId : null,
            'date_emission' => $dateEmission,
            'diagnostic' => $diagnostic,
            'remarques' => $remarques,
        ], $lines);

        mezen_rendez_vous_flash('success', 'L\'ordonnance a été mise à jour.');
        mezen_rendez_vous_redirect('doctor_ordonnance_show', ['id' => $id]);
    }

    public function doctorDelete(): void
    {
        mezen_rendez_vous_requireRole('medecin');
        mezen_rendez_vous_requireValidCsrf('doctor_ordonnances');

        $id = (int) ($_POST['id'] ?? 0);
        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }
        if ((int) $ord['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new MezenErrorController())->forbidden();
            return;
        }

        $this->ordModel->delete($id);
        mezen_rendez_vous_flash('success', 'L\'ordonnance a été supprimée.');
        mezen_rendez_vous_redirect('doctor_ordonnances');
    }

    public function adminList(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_ordonnances';
        $this->title = 'Toutes les ordonnances - Medix';

        $filters = [
            'search' => trim((string) ($_GET['q'] ?? '')),
            'date' => trim((string) ($_GET['date'] ?? '')),
        ];

        $total = $this->ordModel->countFiltered($filters);
        $pg = mezen_rendez_vous_paginate($total, 12, (int) ($_GET['p'] ?? 1));
        $ordonnances = $this->ordModel->getFiltered($filters, $pg['per_page'], $pg['offset']);

        $this->render('admin/ordonnances_list', [
            'ordonnances' => $ordonnances,
            'filters' => $filters,
            'pg' => $pg,
        ]);
    }

    public function adminShow(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_ordonnance_show';
        $this->title = 'Détail de l\'ordonnance - Medix';

        $id = (int) ($_GET['id'] ?? 0);
        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }

        $lignes = $this->ligneModel->getByOrdonnance($id);
        $this->render('admin/ordonnance_show', [
            'ord' => $ord,
            'lignes' => $lignes,
        ]);
    }

    public function adminDelete(): void
    {
        mezen_rendez_vous_requireRole('admin');
        mezen_rendez_vous_requireValidCsrf('admin_ordonnances');

        $id = (int) ($_POST['id'] ?? 0);
        $ord = $this->ordModel->findById($id);
        if (!$ord) {
            (new MezenErrorController())->notFound();
            return;
        }

        $this->ordModel->delete($id);
        mezen_rendez_vous_flash('success', 'L\'ordonnance a été supprimée.');
        mezen_rendez_vous_redirect('admin_ordonnances');
    }
}
