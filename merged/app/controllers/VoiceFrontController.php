<?php

require_once ROOT . '/app/controllers/VoiceController.php';
require_once ROOT . '/app/controllers/VoiceActionController.php';

class VoiceFrontController
{
    public function index(): void
    {
        MergedAuth::requireLogin();
        VoiceController::ensureTables();

        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $profile = VoiceController::loadOrInitProfile($userId);
        $commands = VoiceController::activeCommandsForRole($role);
        $logs = $this->userLogs($userId);
        $ctx = VoiceActionController::getAllContext($userId, $role);

        $flash = $_SESSION['voice_front_flash'] ?? '';
        $errors = $_SESSION['voice_front_errors'] ?? [];
        $old = $_SESSION['voice_front_old'] ?? [];
        $cmdResult = $_SESSION['voice_front_cmd_result'] ?? null;
        unset(
            $_SESSION['voice_front_flash'],
            $_SESSION['voice_front_errors'],
            $_SESSION['voice_front_old'],
            $_SESSION['voice_front_cmd_result']
        );

        $csrfToken = MergedAuth::csrfToken();
        require ROOT . '/app/views/voice/front/index.php';
    }

    public function saveProfile(): void
    {
        MergedAuth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $_SESSION['voice_front_errors'] = ['general' => 'Session expirée. Veuillez réessayer.'];
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }

        VoiceController::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $existing = VoiceController::loadOrInitProfile($userId);

        [$profile, $errors] = VoiceController::validateProfileInput($_POST, $userId, $existing->getId());
        if ($errors !== []) {
            $_SESSION['voice_front_errors'] = $errors;
            $_SESSION['voice_front_old'] = [
                'nom' => trim((string) ($_POST['nom'] ?? '')),
                'prenom' => trim((string) ($_POST['prenom'] ?? '')),
                'langue' => trim((string) ($_POST['langue'] ?? 'fr-FR')),
                'vitesse' => trim((string) ($_POST['vitesse'] ?? '1.0')),
                'tonalite' => trim((string) ($_POST['tonalite'] ?? '1.0')),
                'mode_contraste' => trim((string) ($_POST['mode_contraste'] ?? 'normal')),
                'lecture_auto' => !empty($_POST['lecture_auto']) ? '1' : '0',
                'confirmation_vocale' => !empty($_POST['confirmation_vocale']) ? '1' : '0',
            ];
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }

        VoiceController::saveProfileModel($profile);
        $_SESSION['voice_front_flash'] = 'Profil vocal enregistré avec succès pour '
            . $profile->getPrenom() . ' ' . $profile->getNom() . '.';
        $this->redirect('index.php?page=voice&controller=front&action=index');
    }

    public function testCommand(): void
    {
        MergedAuth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $_SESSION['voice_front_errors'] = ['commande' => 'Session expirée. Veuillez réessayer.'];
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }

        $raw = is_string($_POST['commande'] ?? null) ? $_POST['commande'] : '';
        [$cleanCmd, $cmdErr] = VoiceController::validateCommandText($raw);
        if ($cmdErr !== '') {
            $_SESSION['voice_front_errors'] = ['commande' => $cmdErr];
            $_SESSION['voice_front_old'] = ['commande' => trim($raw)];
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }

        VoiceController::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $profile = VoiceController::loadOrInitProfile($userId);

        $result = VoiceController::processCommandText(
            $cleanCmd,
            $role,
            $profile,
            'voice_front',
            'Espace Accessibilité Vocale'
        );

        VoiceController::addLog(new VoiceLogModel(
            null,
            $userId,
            $profile->getNom(),
            $profile->getPrenom(),
            $cleanCmd,
            $result['spoken_reply'],
            $result['action_type'],
            $result['statut'],
            date('Y-m-d H:i:s')
        ));

        $_SESSION['voice_front_cmd_result'] = [
            'commande' => $cleanCmd,
            'action_type' => $result['action_type'],
            'target' => $result['target'],
            'spoken_reply' => $result['spoken_reply'],
            'statut' => $result['statut'],
        ];
        $_SESSION['voice_front_flash'] = $result['spoken_reply'];
        $this->redirect('index.php?page=voice&controller=front&action=index');
    }

    public function clearHistory(): void
    {
        MergedAuth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && MergedAuth::validCsrf($_POST['csrf_token'] ?? null)) {
            VoiceController::ensureTables();
            $pdo = MergedAuthDatabase::get();
            $stmt = $pdo->prepare('DELETE FROM voice_logs WHERE user_id = :user_id');
            $stmt->execute(['user_id' => (int) ($_SESSION['merged_user_id'] ?? 0)]);
            $_SESSION['voice_front_flash'] = 'Historique vocal effacé.';
        }
        $this->redirect('index.php?page=voice&controller=front&action=index');
    }

    public function performAction(): void
    {
        MergedAuth::requireLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }
        $csrf = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
        if (!MergedAuth::validCsrf($csrf)) {
            $_SESSION['voice_front_errors'] = ['general' => 'Session expirée. Veuillez réessayer.'];
            $this->redirect('index.php?page=voice&controller=front&action=index');
        }

        VoiceController::ensureTables();
        $userId = (int) ($_SESSION['merged_user_id'] ?? 0);
        $role = MergedAuth::role() ?: 'patient';
        $profile = VoiceController::loadOrInitProfile($userId);
        $actionName = trim((string) ($_POST['voice_action'] ?? ''));

        $result = match ($actionName) {
            'create_group' => VoiceActionController::createGroup($userId, $_POST),
            'publish_post' => VoiceActionController::publishPost($userId, $_POST),
            'add_comment' => VoiceActionController::addComment($userId, $_POST),
            'save_dossier' => VoiceActionController::saveDossier($userId, $_POST),
            'add_antecedent' => VoiceActionController::addAntecedent($userId, $_POST),
            'create_glycemie_carnet' => VoiceActionController::createGlycemieCarnet($role, $_POST),
            'book_rdv' => VoiceActionController::bookRendezVous($userId, $role, $_POST),
            default => ['ok' => false, 'errors' => ['general' => 'Action demandée inconnue.']],
        };

        if (empty($result['ok'])) {
            $errs = [];
            foreach (($result['errors'] ?? []) as $k => $msg) {
                $errs[$actionName . '_' . $k] = $msg;
                $errs[$k] = $msg;
            }
            $_SESSION['voice_front_errors'] = $errs;
            $_SESSION['voice_front_old'] = [$actionName => $_POST];
            VoiceController::addLog(new VoiceLogModel(
                null,
                $userId,
                $profile->getNom(),
                $profile->getPrenom(),
                $actionName,
                (string) reset($result['errors']),
                'action',
                'erreur',
                date('Y-m-d H:i:s')
            ));
            $this->redirect('index.php?page=voice&controller=front&action=index#sec-' . $actionName);
        }

        VoiceController::addLog(new VoiceLogModel(
            null,
            $userId,
            $profile->getNom(),
            $profile->getPrenom(),
            $actionName,
            (string) $result['spoken_reply'],
            'action',
            'succes',
            date('Y-m-d H:i:s')
        ));
        $_SESSION['voice_front_flash'] = (string) $result['spoken_reply'];
        $this->redirect('index.php?page=voice&controller=front&action=index');
    }

    private function userLogs(int $userId): array
    {
        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'SELECT * FROM voice_logs WHERE user_id = :user_id ORDER BY id DESC LIMIT 12'
        );
        $stmt->execute(['user_id' => $userId]);
        $logs = [];
        foreach ($stmt->fetchAll() as $row) {
            $logs[] = new VoiceLogModel(
                (int) $row['id'],
                (int) $row['user_id'],
                (string) $row['nom'],
                (string) $row['prenom'],
                (string) $row['commande_texte'],
                (string) $row['reponse_texte'],
                (string) $row['type_action'],
                (string) $row['statut'],
                (string) $row['created_at']
            );
        }
        return $logs;
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
