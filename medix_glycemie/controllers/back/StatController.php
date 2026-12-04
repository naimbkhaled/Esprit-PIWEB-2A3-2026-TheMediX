<?php
class StatController extends Controller {
    function index() {
        $stats = CarnetGlycemique::dashboardStats();
        $this->render('stat/index', [
            'title' => 'Statistiques',
            'stats' => $stats,
        ]);
    }
}
