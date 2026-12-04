<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Ordonnance;
use App\Models\RendezVous;
use App\Models\User;

class DoctorDashboardController extends Controller
{
    public function index(): void
    {
        requireRole('medecin');
        $this->page = 'doctor_dashboard';
        $this->title = 'Tableau de bord - Médecin - Medix';

        $medecinId = (int) $_SESSION['user_id'];
        $userModel = new User();
        $rdvModel = new RendezVous();
        $ordModel = new Ordonnance();

        $doctor = $userModel->findById($medecinId);
        $todayCount = $rdvModel->countTodayForDoctor($medecinId);
        $statusCounts = $rdvModel->countByStatus($medecinId, null);
        $patientsCount = $userModel->countDoctorPatients($medecinId);
        $ordonnancesCount = $ordModel->countFiltered(['medecin_id' => $medecinId]);

        $todayAgenda = $rdvModel->getFiltered([
            'medecin_id' => $medecinId,
            'periode' => 'aujourdhui',
        ], 8, 0, 'ASC');

        $pendingRequests = $rdvModel->getFiltered([
            'medecin_id' => $medecinId,
            'statut' => 'en_attente',
        ], 6, 0, 'ASC');

        $recentOrdonnances = $ordModel->getFiltered([
            'medecin_id' => $medecinId,
        ], 5, 0);

        $this->render('doctor/dashboard', [
            'doctor' => $doctor,
            'todayCount' => $todayCount,
            'pendingCount' => $statusCounts['en_attente'],
            'patientsCount' => $patientsCount,
            'ordonnancesCount' => $ordonnancesCount,
            'todayAgenda' => $todayAgenda,
            'pendingRequests' => $pendingRequests,
            'recentOrdonnances' => $recentOrdonnances,
        ]);
    }
}
