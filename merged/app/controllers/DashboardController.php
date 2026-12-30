<?php

class DashboardController
{
    public function index(): void
    {
        require_once ROOT . '/app/controllers/MergedAuth.php';
        MergedAuth::requireLogin();
        if (MergedAuth::needsOAuthProfileCompletion()) {
            header('Location: index.php?page=oauthprofile');
            exit;
        }
        $userName = (string) $_SESSION['merged_name'];
        $userRole = (string) $_SESSION['merged_role'];
        $tasks = MergedAuth::availableTasks();
        require __DIR__ . '/../views/dashboard/index.php';
    }
}
