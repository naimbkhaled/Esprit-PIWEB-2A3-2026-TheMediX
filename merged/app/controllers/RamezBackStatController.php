<?php
class RamezBackStatController extends RamezController {
    function index() {
        $stats = RamezCarnetGlycemiqueRepository::dashboardStats();
        $this->render('stat/index', [
            'title' => 'Statistiques',
            'stats' => $stats,
        ]);
    }
}
