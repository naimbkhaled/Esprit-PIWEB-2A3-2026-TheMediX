<?php



function mezen_rendez_vous_appConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = require ROOT . '/app/config/MezenDatabase.php';
    }
    return $config;
}

function mezen_rendez_vous_startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (session_status() === PHP_SESSION_NONE) {
            if (session_status() === PHP_SESSION_NONE) { if (session_status() === PHP_SESSION_NONE) { session_start(); } }
        }
    }

    $lifetime = (int) (mezen_rendez_vous_appConfig()['app']['session_lifetime'] ?? 3600);
    if (isset($_SESSION['user_id'], $_SESSION['last_activity'])) {
        if ((time() - (int) $_SESSION['last_activity']) > $lifetime) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            if (session_status() === PHP_SESSION_NONE) { if (session_status() === PHP_SESSION_NONE) { session_start(); } }
            mezen_rendez_vous_flash('error', 'Votre session a expiré pour cause d\'inactivité. Veuillez vous reconnecter.');
            return;
        }
    }
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

function mezen_rendez_vous_e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function mezen_rendez_vous_csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function mezen_rendez_vous_csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . mezen_rendez_vous_e(mezen_rendez_vous_csrfToken()) . '">';
}

function mezen_rendez_vous_verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function mezen_rendez_vous_requireValidCsrf(string $fallbackPage = 'login'): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !mezen_rendez_vous_verifyCsrf()) {
        mezen_rendez_vous_flash('error', 'Jeton de sécurité invalide ou expiré. Veuillez réessayer.');
        mezen_rendez_vous_redirect($fallbackPage);
    }
}

function mezen_rendez_vous_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function mezen_rendez_vous_getFlash(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function mezen_rendez_vous_isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']) && (int) $_SESSION['user_id'] > 0;
}

function mezen_rendez_vous_currentUser(): ?array
{
    if (!mezen_rendez_vous_isLoggedIn()) {
        return null;
    }
    $nom = (string) ($_SESSION['user_nom'] ?? '');
    $prenom = (string) ($_SESSION['user_prenom'] ?? '');
    $role = (string) ($_SESSION['role'] ?? '');
    return [
        'id' => (int) $_SESSION['user_id'],
        'nom' => $nom,
        'prenom' => $prenom,
        'full_name' => trim($prenom . ' ' . $nom),
        'email' => (string) ($_SESSION['user_email'] ?? ''),
        'role' => $role,
        'role_label' => mezen_rendez_vous_roleLabel($role),
        'initials' => mezen_rendez_vous_initials($prenom, $nom),
    ];
}

function mezen_rendez_vous_roleLabel(string $role): string
{
    return match ($role) {
        'patient' => 'Patient',
        'medecin' => 'Médecin',
        'admin' => 'Administrateur',
        default => 'Utilisateur',
    };
}

function mezen_rendez_vous_roleDashboardPage(string $role): string
{
    return match ($role) {
        'patient' => 'patient_dashboard',
        'medecin' => 'doctor_dashboard',
        'admin' => 'admin_dashboard',
        default => 'login',
    };
}

function mezen_rendez_vous_requireAuth(): void
{
    if (!mezen_rendez_vous_isLoggedIn()) {
        mezen_rendez_vous_flash('error', 'Veuillez vous connecter pour accéder à cette page.');
        mezen_rendez_vous_redirect('login');
    }
}

function mezen_rendez_vous_requireRole(array|string $roles): void
{
    mezen_rendez_vous_requireAuth();
    $allowed = is_array($roles) ? $roles : [$roles];
    $role = (string) ($_SESSION['role'] ?? '');
    if (!in_array($role, $allowed, true)) {
        http_response_code(403);
        (new \MezenErrorController())->forbidden();
        exit;
    }
}

function mezen_rendez_vous_url(string $page, array $params = []): string
{
    $routes = require ROOT . '/app/controllers/MezenRoutes.php';
    [$class, $action] = $routes[$page] ?? [MezenErrorController::class, 'notFound'];
    $suffix = preg_replace('/^Mezen/', '', $class);
    $suffix = preg_replace('/Controller$/', '', $suffix);
    $controller = strtolower(preg_replace('/([a-z])([A-Z])/', '$1_$2', $suffix));
    $controller = str_replace('_', '', $controller);
    $query = array_merge(['page' => 'mezen_rendez_vous', 'controller' => $controller, 'action' => $action], $params);
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $base . '/index.php?' . http_build_query($query);
}

function mezen_rendez_vous_redirect(string $page, array $params = []): void
{
    header('Location: ' . mezen_rendez_vous_url($page, $params));
    exit;
}

function mezen_rendez_vous_isActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'on' : '';
}

function mezen_rendez_vous_isOpen(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'open' : '';
}

function mezen_rendez_vous_isCollapsed(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? '' : 'collapsed';
}

function mezen_rendez_vous_groupIsExpanded(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'true' : 'false';
}

function mezen_rendez_vous_paginate(int $total, int $perPage, int $currentPageNum): array
{
    $perPage = max(1, $perPage);
    $totalPages = max(1, (int) ceil($total / $perPage));
    $current = max(1, min($currentPageNum, $totalPages));
    $offset = ($current - 1) * $perPage;

    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $current,
        'total_pages' => $totalPages,
        'offset' => $offset,
    ];
}

function mezen_rendez_vous_initials(string $prenom, string $nom): string
{
    $p = mb_strtoupper(mb_substr(trim($prenom), 0, 1));
    $n = mb_strtoupper(mb_substr(trim($nom), 0, 1));
    $res = $p . $n;
    return $res !== '' ? $res : 'MX';
}

function mezen_rendez_vous_statutLabel(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'En attente',
        'confirme' => 'Confirmé',
        'termine' => 'Terminé',
        'annule' => 'Annulé',
        'refuse' => 'Refusé',
        'actif' => 'Actif',
        'suspendu' => 'Suspendu',
        default => ucfirst($statut),
    };
}

function mezen_rendez_vous_statutChipClass(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'warn',
        'confirme' => 'prog',
        'termine', 'actif' => 'fait',
        'annule', 'refuse', 'suspendu' => 'retard',
        default => '',
    };
}

function mezen_rendez_vous_formatDateFr(?string $date, bool $withTime = false): string
{
    if (empty($date)) {
        return '—';
    }
    try {
        $dt = new DateTime($date);
        return $withTime ? $dt->format('d/m/Y à H:i') : $dt->format('d/m/Y');
    } catch (Throwable) {
        return (string) $date;
    }
}

function mezen_rendez_vous_countdownFr(string $dateTime): string
{
    try {
        $now = new DateTime();
        $target = new DateTime($dateTime);
        if ($target <= $now) {
            return 'Aujourd\'hui';
        }
        $diff = $now->diff($target);
        if ($diff->days === 0) {
            if ($diff->h > 0) {
                return 'Dans ' . $diff->h . ' h ' . $diff->i . ' min';
            }
            return 'Dans ' . max(1, $diff->i) . ' min';
        }
        if ($diff->days === 1) {
            return 'Demain à ' . $target->format('H:i');
        }
        return 'Dans ' . $diff->days . ' jours';
    } catch (Throwable) {
        return '';
    }
}

function mezen_rendez_vous_oldValue(array $old, string $key, string $default = ''): string
{
    return isset($old[$key]) ? (string) $old[$key] : $default;
}

function mezen_rendez_vous_modeLabel(?string $mode): string
{
    return match ($mode) {
        'teams_outlook' => 'À distance · Outlook / Teams',
        'google_meet_gmail' => 'À distance · Gmail / Google Meet',
        default => 'Au cabinet (Présentiel)',
    };
}

function mezen_rendez_vous_modeChipClass(?string $mode): string
{
    return match ($mode) {
        'teams_outlook' => 'prog',
        'google_meet_gmail' => 'fait',
        default => '',
    };
}

function mezen_rendez_vous_calendarInviteUrl(array $rdv): string
{
    $mode = (string) ($rdv['mode_consultation'] ?? 'presentiel');
    if ($mode === 'presentiel') {
        return '';
    }
    try {
        $start = new DateTime((string) $rdv['date_heure']);
    } catch (Throwable) {
        return '';
    }
    $end = (clone $start)->modify('+30 minutes');
    $docName = trim('Dr ' . ($rdv['medecin_prenom'] ?? '') . ' ' . ($rdv['medecin_nom'] ?? ''));
    $patName = trim(($rdv['patient_prenom'] ?? '') . ' ' . ($rdv['patient_nom'] ?? ''));
    $title = 'Consultation MediX - ' . $docName;
    $details = 'Motif : ' . ($rdv['motif'] ?? '')
        . ($patName !== '' ? ' | Patient : ' . $patName : '')
        . (!empty($rdv['email_meet']) ? ' | Email visio : ' . $rdv['email_meet'] : '')
        . (!empty($rdv['lien_meet']) ? ' | Lien : ' . $rdv['lien_meet'] : '');

    if ($mode === 'teams_outlook') {
        $params = [
            'subject' => $title,
            'startdt' => $start->format('Y-m-d\TH:i:s'),
            'enddt' => $end->format('Y-m-d\TH:i:s'),
            'body' => $details,
            'location' => 'Microsoft Teams',
            'isonlinemeeting' => 'true',
        ];
        if (!empty($rdv['email_meet'])) {
            $params['to'] = $rdv['email_meet'];
        }
        return 'https://outlook.live.com/calendar/0/deeplink/compose?' . http_build_query($params);
    }

    $params = [
        'action' => 'TEMPLATE',
        'text' => $title,
        'dates' => $start->format('Ymd\THis') . '/' . $end->format('Ymd\THis'),
        'details' => $details,
        'location' => 'Google Meet',
    ];
    if (!empty($rdv['email_meet'])) {
        $params['add'] = $rdv['email_meet'];
    }
    return 'https://calendar.google.com/calendar/render?' . http_build_query($params);
}
