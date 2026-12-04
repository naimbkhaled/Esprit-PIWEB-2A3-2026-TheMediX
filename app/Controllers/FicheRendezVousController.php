<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\FicheRendezVous;
use App\Models\RendezVous;

class FicheRendezVousController extends Controller
{
    private FicheRendezVous $ficheModel;
    private RendezVous $rdvModel;

    public function __construct()
    {
        $this->ficheModel = new FicheRendezVous();
        $this->rdvModel = new RendezVous();
    }

    public function patientList(): void
    {
        requireRole('patient');
        $this->page = 'patient_fiches';
        $this->title = 'Fiches de préparation - Medix';

        $items = $this->ficheModel->getForPatient((int) $_SESSION['user_id']);
        $this->render('patient/fiches_list', [
            'items' => $items,
        ]);
    }

    public function patientForm(): void
    {
        requireRole('patient');
        $this->page = 'patient_fiche_form';
        $this->title = 'Fiche de préparation - Medix';

        $rdvId = (int) ($_GET['rdv_id'] ?? 0);
        $rdv = $this->rdvModel->findById($rdvId);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if (in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)) {
            flash('error', 'Cette fiche ne peut plus être modifiée car le rendez-vous est clos.');
            redirect('patient_fiche_show', ['rdv_id' => $rdvId]);
        }

        $fiche = $this->ficheModel->findByRendezVous($rdvId);
        $old = $_SESSION['fiche_old'] ?? [
            'symptomes' => $fiche['symptomes'] ?? '',
            'antecedents' => $fiche['antecedents'] ?? '',
            'medicaments_en_cours' => $fiche['medicaments_en_cours'] ?? '',
            'allergies' => $fiche['allergies'] ?? ($rdv['patient_allergies'] ?? ''),
            'questions_au_medecin' => $fiche['questions_au_medecin'] ?? '',
            'remarques' => $fiche['remarques'] ?? '',
        ];
        $errors = $_SESSION['fiche_errors'] ?? [];
        unset($_SESSION['fiche_old'], $_SESSION['fiche_errors']);

        $this->render('patient/fiche_form', [
            'rdv' => $rdv,
            'fiche' => $fiche,
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function patientSave(): void
    {
        requireRole('patient');
        $rdvId = (int) ($_POST['rendez_vous_id'] ?? 0);
        requireValidCsrf('patient_fiches');

        $rdv = $this->rdvModel->findById($rdvId);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if (in_array($rdv['statut'], ['termine', 'annule', 'refuse'], true)) {
            flash('error', 'La fiche n\'est plus modifiable une fois le rendez-vous terminé ou annulé.');
            redirect('patient_fiche_show', ['rdv_id' => $rdvId]);
        }

        $symptomes = trim((string) ($_POST['symptomes'] ?? ''));
        $antecedents = trim((string) ($_POST['antecedents'] ?? ''));
        $medicaments = trim((string) ($_POST['medicaments_en_cours'] ?? ''));
        $allergies = trim((string) ($_POST['allergies'] ?? ''));
        $questions = trim((string) ($_POST['questions_au_medecin'] ?? ''));
        $remarques = trim((string) ($_POST['remarques'] ?? ''));

        if ($symptomes === '' || mb_strlen($symptomes) < 5) {
            $_SESSION['fiche_old'] = [
                'symptomes' => $symptomes,
                'antecedents' => $antecedents,
                'medicaments_en_cours' => $medicaments,
                'allergies' => $allergies,
                'questions_au_medecin' => $questions,
                'remarques' => $remarques,
            ];
            $_SESSION['fiche_errors'] = ['symptomes' => 'Veuillez décrire vos symptômes (5 caractères min.).'];
            redirect('patient_fiche_form', ['rdv_id' => $rdvId]);
        }

        $this->ficheModel->saveForRendezVous($rdvId, [
            'symptomes' => $symptomes,
            'antecedents' => $antecedents,
            'medicaments_en_cours' => $medicaments,
            'allergies' => $allergies,
            'questions_au_medecin' => $questions,
            'remarques' => $remarques,
        ]);

        flash('success', 'Votre fiche de préparation a été enregistrée.');
        redirect('patient_fiche_show', ['rdv_id' => $rdvId]);
    }

    public function patientShow(): void
    {
        requireRole('patient');
        $this->page = 'patient_fiche_show';
        $this->title = 'Fiche de préparation - Medix';

        $rdvId = (int) ($_GET['rdv_id'] ?? 0);
        $rdv = $this->rdvModel->findById($rdvId);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }

        $fiche = $this->ficheModel->findByRendezVous($rdvId);
        $this->render('patient/fiche_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }

    public function patientDelete(): void
    {
        requireRole('patient');
        requireValidCsrf('patient_fiches');

        $rdvId = (int) ($_POST['rendez_vous_id'] ?? 0);
        $rdv = $this->rdvModel->findById($rdvId);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['patient_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }
        if ($rdv['statut'] === 'termine') {
            flash('error', 'Impossible de supprimer la fiche d\'un rendez-vous terminé.');
            redirect('patient_fiche_show', ['rdv_id' => $rdvId]);
        }

        $fiche = $this->ficheModel->findByRendezVous($rdvId);
        if ($fiche) {
            $this->ficheModel->delete((int) $fiche['id']);
            flash('success', 'La fiche de préparation a été supprimée.');
        }
        redirect('patient_fiches');
    }

    public function doctorShow(): void
    {
        requireRole('medecin');
        $this->page = 'doctor_fiche_show';
        $this->title = 'Fiche de préparation du patient - Medix';

        $rdvId = (int) ($_GET['rdv_id'] ?? 0);
        $rdv = $this->rdvModel->findById($rdvId);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }
        if ((int) $rdv['medecin_id'] !== (int) $_SESSION['user_id']) {
            (new ErrorController())->forbidden();
            return;
        }

        $fiche = $this->ficheModel->findByRendezVous($rdvId);
        $this->render('doctor/fiche_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }

    public function adminShow(): void
    {
        requireRole('admin');
        $this->page = 'admin_fiche_show';
        $this->title = 'Fiche de préparation - Medix';

        $rdvId = (int) ($_GET['rdv_id'] ?? 0);
        $rdv = $this->rdvModel->findById($rdvId);
        if (!$rdv) {
            (new ErrorController())->notFound();
            return;
        }

        $fiche = $this->ficheModel->findByRendezVous($rdvId);
        $this->render('admin/fiche_show', [
            'rdv' => $rdv,
            'fiche' => $fiche,
        ]);
    }
}
