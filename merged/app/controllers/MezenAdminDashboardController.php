<?php





class MezenAdminDashboardController extends MezenController
{
    public function index(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_dashboard';
        $this->title = 'Tableau de bord - Administration - Medix';

        $userModel = new MezenUserRepository();
        $rdvModel = new MezenRendezVousRepository();
        $ordModel = new MezenOrdonnanceRepository();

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
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_stats_rdv';
        $this->title = 'Statistiques des rendez-vous - Medix';

        $rdvModel = new MezenRendezVousRepository();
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
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_stats_doctors';
        $this->title = 'Statistiques par médecin - Medix';

        $rdvModel = new MezenRendezVousRepository();
        $doctorsStats = $rdvModel->statsByDoctor();

        $this->render('admin/stats_doctors', [
            'doctorsStats' => $doctorsStats,
        ]);
    }

    public function statsMeds(): void
    {
        mezen_rendez_vous_requireRole('admin');
        $this->page = 'admin_stats_meds';
        $this->title = 'Médicaments les plus prescrits - Medix';

        $ligneModel = new MezenLigneOrdonnanceRepository();
        $topMeds = $ligneModel->topPrescribedMedications(15);

        $this->render('admin/stats_meds', [
            'topMeds' => $topMeds,
        ]);
    }
}
