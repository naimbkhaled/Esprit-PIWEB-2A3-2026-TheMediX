<?php

declare(strict_types=1);

function appConfig(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
    }
    return $config;
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    $lifetime = (int) (appConfig()['app']['session_lifetime'] ?? 3600);
    if (isset($_SESSION['user_id'], $_SESSION['last_activity'])) {
        if ((time() - (int) $_SESSION['last_activity']) > $lifetime) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            session_start();
            flash('error', 'Votre session a expiré pour cause d\'inactivité. Veuillez vous reconnecter.');
            return;
        }
    }
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function requireValidCsrf(string $fallbackPage = 'login'): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
        flash('error', 'Jeton de sécurité invalide ou expiré. Veuillez réessayer.');
        redirect($fallbackPage);
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlash(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['role']) && (int) $_SESSION['user_id'] > 0;
}

function currentUser(): ?array
{
    if (!isLoggedIn()) {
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
        'role_label' => roleLabel($role),
        'initials' => initials($prenom, $nom),
    ];
}

function roleLabel(string $role): string
{
    return match ($role) {
        'patient' => 'Patient',
        'medecin' => 'Médecin',
        'admin' => 'Administrateur',
        default => 'Utilisateur',
    };
}

function roleDashboardPage(string $role): string
{
    return match ($role) {
        'patient' => 'patient_dashboard',
        'medecin' => 'doctor_dashboard',
        'admin' => 'admin_dashboard',
        default => 'login',
    };
}

function requireAuth(): void
{
    if (!isLoggedIn()) {
        flash('error', 'Veuillez vous connecter pour accéder à cette page.');
        redirect('login');
    }
}

function requireRole(array|string $roles): void
{
    requireAuth();
    $allowed = is_array($roles) ? $roles : [$roles];
    $role = (string) ($_SESSION['role'] ?? '');
    if (!in_array($role, $allowed, true)) {
        http_response_code(403);
        (new \App\Controllers\ErrorController())->forbidden();
        exit;
    }
}

function url(string $page, array $params = []): string
{
    $query = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($query);
}

function redirect(string $page, array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

function isActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'on' : '';
}

function isOpen(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'open' : '';
}

function isCollapsed(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? '' : 'collapsed';
}

function groupIsExpanded(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'true' : 'false';
}

function paginate(int $total, int $perPage, int $currentPageNum): array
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

function initials(string $prenom, string $nom): string
{
    $p = mb_strtoupper(mb_substr(trim($prenom), 0, 1));
    $n = mb_strtoupper(mb_substr(trim($nom), 0, 1));
    $res = $p . $n;
    return $res !== '' ? $res : 'MX';
}

function statutLabel(string $statut): string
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

function statutChipClass(string $statut): string
{
    return match ($statut) {
        'en_attente' => 'warn',
        'confirme' => 'prog',
        'termine', 'actif' => 'fait',
        'annule', 'refuse', 'suspendu' => 'retard',
        default => '',
    };
}

function formatDateFr(?string $date, bool $withTime = false): string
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

function countdownFr(string $dateTime): string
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

function oldValue(array $old, string $key, string $default = ''): string
{
    return isset($old[$key]) ? (string) $old[$key] : $default;
}
