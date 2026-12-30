<?php

require_once ROOT . '/app/controllers/VoiceController.php';

class VoiceBackController
{
    public function index(): void
    {
        $this->requireAdmin();
        VoiceController::ensureTables();

        $search = trim((string) ($_GET['q'] ?? ''));
        $filterRole = trim((string) ($_GET['role_cible'] ?? ''));
        $filterType = trim((string) ($_GET['action_type'] ?? ''));
        $editId = (int) ($_GET['edit'] ?? 0);

        $commands = $this->listCommands($search, $filterRole, $filterType);
        $profiles = $this->listProfiles();
        $logs = $this->listRecentLogs();
        $stats = $this->computeStats();

        $editing = null;
        if ($editId > 0) {
            $editing = $this->findCommand($editId);
        }

        $flash = $_SESSION['voice_back_flash'] ?? '';
        $errors = $_SESSION['voice_back_errors'] ?? [];
        $old = $_SESSION['voice_back_old'] ?? [];
        unset(
            $_SESSION['voice_back_flash'],
            $_SESSION['voice_back_errors'],
            $_SESSION['voice_back_old']
        );

        $csrfToken = MergedAuth::csrfToken();
        require ROOT . '/app/views/voice/back/index.php';
    }

    public function store(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?page=voice&controller=back&action=index');
        }
        if (!MergedAuth::validCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['voice_back_errors'] = ['general' => 'Session expirée. Veuillez réessayer.'];
            $this->redirect('index.php?page=voice&controller=back&action=index');
        }

        VoiceController::ensureTables();
        [$model, $errors] = $this->validateCommandForm($_POST, null);
        if ($errors === [] && $this->phraseExists($model->getPhrase(), $model->getRoleCible(), null)) {
            $errors['phrase'] = 'Cette phrase déclencheur existe déjà pour ce rôle.';
        }

        if ($errors !== []) {
            $_SESSION['voice_back_errors'] = $errors;
            $_SESSION['voice_back_old'] = $this->extractOld($_POST);
            $this->redirect('index.php?page=voice&controller=back&action=index');
        }

        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'INSERT INTO voice_commands (phrase, action_type, cible, role_cible, description, actif)
             VALUES (:phrase, :action_type, :cible, :role_cible, :description, :actif)'
        );
        $stmt->execute([
            'phrase' => $model->getPhrase(),
            'action_type' => $model->getActionType(),
            'cible' => $model->getCible(),
            'role_cible' => $model->getRoleCible(),
            'description' => $model->getDescription(),
            'actif' => $model->isActif() ? 1 : 0,
        ]);

        $_SESSION['voice_back_flash'] = 'Commande vocale « ' . $model->getPhrase() . ' » ajoutée.';
        $this->redirect('index.php?page=voice&controller=back&action=index');
    }

    public function update(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('index.php?page=voice&controller=back&action=index');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if (!MergedAuth::validCsrf($_POST['csrf_token'] ?? null)) {
            $_SESSION['voice_back_errors'] = ['general' => 'Session expirée. Veuillez réessayer.'];
            $this->redirect('index.php?page=voice&controller=back&action=index');
        }

        VoiceController::ensureTables();
        $existing = $this->findCommand($id);
        if (!$existing) {
            $_SESSION['voice_back_errors'] = ['general' => 'Commande vocale introuvable.'];
            $this->redirect('index.php?page=voice&controller=back&action=index');
        }

        [$model, $errors] = $this->validateCommandForm($_POST, $id);
        if ($errors === [] && $this->phraseExists($model->getPhrase(), $model->getRoleCible(), $id)) {
            $errors['phrase'] = 'Cette phrase déclencheur existe déjà pour ce rôle.';
        }

        if ($errors !== []) {
            $_SESSION['voice_back_errors'] = $errors;
            $_SESSION['voice_back_old'] = $this->extractOld($_POST);
            $this->redirect('index.php?page=voice&controller=back&action=index&edit=' . $id);
        }

        $pdo = MergedAuthDatabase::get();
        $stmt = $pdo->prepare(
            'UPDATE voice_commands
             SET phrase = :phrase,
                 action_type = :action_type,
                 cible = :cible,
                 role_cible = :role_cible,
                 description = :description,
                 actif = :actif
             WHERE id = :id'
        );
        $stmt->execute([
            'phrase' => $model->getPhrase(),
            'action_type' => $model->getActionType(),
            'cible' => $model->getCible(),
            'role_cible' => $model->getRoleCible(),
            'description' => $model->getDescription(),
            'actif' => $model->isActif() ? 1 : 0,
            'id' => $id,
        ]);

        $_SESSION['voice_back_flash'] = 'Commande vocale mise à jour.';
        $this->redirect('index.php?page=voice&controller=back&action=index');
    }

    public function toggle(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && MergedAuth::validCsrf($_POST['csrf_token'] ?? null)) {
            VoiceController::ensureTables();
            $id = (int) ($_POST['id'] ?? 0);
            $existing = $this->findCommand($id);
            if ($existing) {
                $newState = $existing->isActif() ? 0 : 1;
                MergedAuthDatabase::get()
                    ->prepare('UPDATE voice_commands SET actif = :actif WHERE id = :id')
                    ->execute(['actif' => $newState, 'id' => $id]);
                $_SESSION['voice_back_flash'] = $newState === 1 ? 'Commande activée.' : 'Commande désactivée.';
            }
        }
        $this->redirect('index.php?page=voice&controller=back&action=index');
    }

    public function delete(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && MergedAuth::validCsrf($_POST['csrf_token'] ?? null)) {
            VoiceController::ensureTables();
            $id = (int) ($_POST['id'] ?? 0);
            MergedAuthDatabase::get()
                ->prepare('DELETE FROM voice_commands WHERE id = :id')
                ->execute(['id' => $id]);
            $_SESSION['voice_back_flash'] = 'Commande vocale supprimée.';
        }
        $this->redirect('index.php?page=voice&controller=back&action=index');
    }

    public function deleteLog(): void
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && MergedAuth::validCsrf($_POST['csrf_token'] ?? null)) {
            VoiceController::ensureTables();
            $id = (int) ($_POST['id'] ?? 0);
            MergedAuthDatabase::get()
                ->prepare('DELETE FROM voice_logs WHERE id = :id')
                ->execute(['id' => $id]);
            $_SESSION['voice_back_flash'] = 'Entrée du journal vocal supprimée.';
        }
        $this->redirect('index.php?page=voice&controller=back&action=index');
    }

    private function validateCommandForm(array $post, ?int $id): array
    {
        $phrase = trim((string) ($post['phrase'] ?? ''));
        $actionType = trim((string) ($post['action_type'] ?? 'navigation'));
        $cible = trim((string) ($post['cible'] ?? ''));
        $roleCible = trim((string) ($post['role_cible'] ?? 'all'));
        $description = trim((string) ($post['description'] ?? ''));
        $actif = !empty($post['actif']) && $post['actif'] !== '0';

        $errors = [];

        $phraseLen = mb_strlen($phrase, 'UTF-8');
        if ($phraseLen === 0) {
            $errors['phrase'] = 'La phrase déclencheur est obligatoire.';
        } elseif ($phraseLen < 2 || $phraseLen > 120) {
            $errors['phrase'] = 'La phrase doit contenir entre 2 et 120 caractères.';
        } elseif (!preg_match("/^[\\p{L}\\p{N} '\\-\\?\\!]+$/u", $phrase)) {
            $errors['phrase'] = 'La phrase contient des caractères non autorisés.';
        }

        if (!in_array($actionType, VoiceController::ALLOWED_ACTION_TYPES, true)) {
            $errors['action_type'] = 'Type d’action invalide.';
        }

        $cibleLen = mb_strlen($cible, 'UTF-8');
        if ($cibleLen === 0) {
            $errors['cible'] = 'La cible ou réponse est obligatoire.';
        } elseif ($cibleLen > 255) {
            $errors['cible'] = 'La cible ne doit pas dépasser 255 caractères.';
        } elseif ($actionType === 'navigation' && !str_starts_with($cible, 'index.php?') && !str_starts_with($cible, '/')) {
            $errors['cible'] = 'Pour une navigation, la cible doit commencer par « index.php? » ou « / ».';
        }

        if (!in_array($roleCible, VoiceController::ALLOWED_ROLES, true)) {
            $errors['role_cible'] = 'Rôle cible invalide.';
        }

        $descLen = mb_strlen($description, 'UTF-8');
        if ($descLen === 0) {
            $errors['description'] = 'La description vocale est obligatoire.';
        } elseif ($descLen < 5 || $descLen > 255) {
            $errors['description'] = 'La description doit contenir entre 5 et 255 caractères.';
        }

        $model = new VoiceCommandModel(
            $id,
            $phrase,
            $actionType,
            $cible,
            $roleCible,
            $description,
            $actif,
            date('Y-m-d H:i:s')
        );

        return [$model, $errors];
    }

    private function extractOld(array $post): array
    {
        return [
            'phrase' => trim((string) ($post['phrase'] ?? '')),
            'action_type' => trim((string) ($post['action_type'] ?? 'navigation')),
            'cible' => trim((string) ($post['cible'] ?? '')),
            'role_cible' => trim((string) ($post['role_cible'] ?? 'all')),
            'description' => trim((string) ($post['description'] ?? '')),
            'actif' => !empty($post['actif']) ? '1' : '0',
        ];
    }

    private function phraseExists(string $phrase, string $roleCible, ?int $excludeId): bool
    {
        $pdo = MergedAuthDatabase::get();
        $sql = 'SELECT id FROM voice_commands WHERE LOWER(phrase) = LOWER(:phrase) AND role_cible = :role_cible';
        $params = ['phrase' => $phrase, 'role_cible' => $roleCible];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    private function findCommand(int $id): ?VoiceCommandModel
    {
        $stmt = MergedAuthDatabase::get()->prepare('SELECT * FROM voice_commands WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        return new VoiceCommandModel(
            (int) $row['id'],
            (string) $row['phrase'],
            (string) $row['action_type'],
            (string) $row['cible'],
            (string) $row['role_cible'],
            (string) $row['description'],
            (bool) $row['actif'],
            (string) $row['created_at']
        );
    }

    private function listCommands(string $search, string $role, string $type): array
    {
        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(phrase LIKE :q OR description LIKE :q OR cible LIKE :q)';
            $params['q'] = '%' . $search . '%';
        }
        if ($role !== '' && in_array($role, VoiceController::ALLOWED_ROLES, true)) {
            $where[] = 'role_cible = :role';
            $params['role'] = $role;
        }
        if ($type !== '' && in_array($type, VoiceController::ALLOWED_ACTION_TYPES, true)) {
            $where[] = 'action_type = :type';
            $params['type'] = $type;
        }
        $sql = 'SELECT * FROM voice_commands';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = MergedAuthDatabase::get()->prepare($sql);
        $stmt->execute($params);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = new VoiceCommandModel(
                (int) $row['id'],
                (string) $row['phrase'],
                (string) $row['action_type'],
                (string) $row['cible'],
                (string) $row['role_cible'],
                (string) $row['description'],
                (bool) $row['actif'],
                (string) $row['created_at']
            );
        }
        return $out;
    }

    private function listProfiles(): array
    {
        $stmt = MergedAuthDatabase::get()->query('SELECT * FROM voice_profiles ORDER BY updated_at DESC');
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = new VoiceProfileModel(
                (int) $row['id'],
                (int) $row['user_id'],
                (string) $row['nom'],
                (string) $row['prenom'],
                (string) $row['langue'],
                (float) $row['vitesse'],
                (float) $row['tonalite'],
                (bool) $row['lecture_auto'],
                (bool) $row['confirmation_vocale'],
                (string) $row['mode_contraste'],
                (string) $row['updated_at']
            );
        }
        return $out;
    }

    private function listRecentLogs(): array
    {
        $stmt = MergedAuthDatabase::get()->query('SELECT * FROM voice_logs ORDER BY id DESC LIMIT 25');
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = new VoiceLogModel(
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
        return $out;
    }

    private function computeStats(): array
    {
        $pdo = MergedAuthDatabase::get();
        $totalCmds = (int) $pdo->query('SELECT COUNT(*) FROM voice_commands')->fetchColumn();
        $activeCmds = (int) $pdo->query('SELECT COUNT(*) FROM voice_commands WHERE actif = 1')->fetchColumn();
        $profiles = (int) $pdo->query('SELECT COUNT(*) FROM voice_profiles')->fetchColumn();
        $totalLogs = (int) $pdo->query('SELECT COUNT(*) FROM voice_logs')->fetchColumn();
        $okLogs = (int) $pdo->query("SELECT COUNT(*) FROM voice_logs WHERE statut = 'succes'")->fetchColumn();

        return [
            'total_commands' => $totalCmds,
            'active_commands' => $activeCmds,
            'total_profiles' => $profiles,
            'total_logs' => $totalLogs,
            'success_rate' => $totalLogs > 0 ? round(($okLogs / $totalLogs) * 100) : 100,
        ];
    }

    private function requireAdmin(): void
    {
        MergedAuth::requireLogin();
        if (MergedAuth::role() !== 'admin') {
            http_response_code(403);
            echo '403 - Accès réservé à l’administrateur.';
            exit;
        }
    }

    private function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
