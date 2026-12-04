<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Ordonnance;
use App\Models\RendezVous;
use App\Models\User;

class PatientDashboardController extends Controller
{
    public function index(): void
    {
        requireRole('patient');
        $this->page = 'patient_dashboard';
        $this->title = 'Tableau de bord - Patient - Medix';

        $patientId = (int) $_SESSION['user_id'];
        $userModel = new User();
        $rdvModel = new RendezVous();
        $ordModel = new Ordonnance();

        $patient = $userModel->findById($patientId);
        $nextRdv = $rdvModel->getNextForPatient($patientId);
        $statusCounts = $rdvModel->countByStatus(null, $patientId);
        $upcomingCount = $rdvModel->countUpcomingForPatient($patientId);
        $timeline = $rdvModel->getFiltered(['patient_id' => $patientId], 6, 0, 'DESC');
        $latestOrdonnances = $ordModel->getFiltered(['patient_id' => $patientId], 4, 0);
        $totalOrdonnances = $ordModel->countFiltered(['patient_id' => $patientId]);

        $this->render('patient/dashboard', [
            'patient' => $patient,
            'nextRdv' => $nextRdv,
            'statusCounts' => $statusCounts,
            'upcomingCount' => $upcomingCount,
            'timeline' => $timeline,
            'latestOrdonnances' => $latestOrdonnances,
            'totalOrdonnances' => $totalOrdonnances,
        ]);
    }
}
