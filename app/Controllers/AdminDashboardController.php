<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\LigneOrdonnance;
use App\Models\Ordonnance;
use App\Models\RendezVous;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index(): void
    {
        requireRole('admin');
        $this->page = 'admin_dashboard';
        $this->title = 'Tableau de bord - Administration - Medix';

        $userModel = new User();
        $rdvModel = new RendezVous();
        $ordModel = new Ordonnance();

        $roleCounts = $userModel->countByRole();
        $totalUsers = array_sum($roleCounts);
        $statusCounts = $rdvModel->countByStatus();
        $totalRdv = array_sum($statusCounts);
        $totalOrdonnances = $ordModel->countFiltered();

        $latestUsers = $userModel->latestUsers(5);
        $latestRdv = $rdvModel->getFiltered([], 6, 0, 'DESC');

        $this->render('admin/dashboard', [
            'roleCounts' => $roleCounts,
            'totalUsers' => $totalUsers,
            'statusCounts' => $statusCounts,
            'totalRdv' => $totalRdv,
            'totalOrdonnances' => $totalOrdonnances,
            'latestUsers' => $latestUsers,
            'latestRdv' => $latestRdv,
        ]);
    }

    public function statsRdv(): void
    {
        requireRole('admin');
        $this->page = 'admin_stats_rdv';
        $this->title = 'Statistiques des rendez-vous - Medix';

        $rdvModel = new RendezVous();
        $statusCounts = $rdvModel->countByStatus();
        $totalRdv = array_sum($statusCounts);
        $byMonth = $rdvModel->statsByMonth();

        $this->render('admin/stats_rdv', [
            'statusCounts' => $statusCounts,
            'totalRdv' => $totalRdv,
            'byMonth' => $byMonth,
        ]);
    }

    public function statsDoctors(): void
    {
        requireRole('admin');
        $this->page = 'admin_stats_doctors';
        $this->title = 'Statistiques par médecin - Medix';

        $rdvModel = new RendezVous();
        $doctorsStats = $rdvModel->statsByDoctor();

        $this->render('admin/stats_doctors', [
            'doctorsStats' => $doctorsStats,
        ]);
    }

    public function statsMeds(): void
    {
        requireRole('admin');
        $this->page = 'admin_stats_meds';
        $this->title = 'Médicaments les plus prescrits - Medix';

        $ligneModel = new LigneOrdonnance();
        $topMeds = $ligneModel->topPrescribedMedications(15);

        $this->render('admin/stats_meds', [
            'topMeds' => $topMeds,
        ]);
    }
}
