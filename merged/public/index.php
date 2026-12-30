<?php
define('ROOT', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';

if (strtolower((string) $page) === 'mezen_rendez_vous') {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} elseif (strtolower((string) $page) === 'naim_doissier_medicale') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
}
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
require_once ROOT . '/app/controllers/MergedAuth.php';

if (strtolower((string) $page) === 'gabsi_community_and_forum' && empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if (!preg_match('/^[a-z0-9_]+$/i', (string) $page)
    && strtolower((string) $page) !== 'oauth_callback') {
    http_response_code(404);
    echo '404 - Page introuvable';
    exit;
}

if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', (string) $action)) {
    http_response_code(404);
    echo '404 - Page introuvable';
    exit;
}

if (in_array(strtolower((string) $page), [
    'login', 'register', 'verify2fa', 'logout', 'forgot', 'reset', 'oauth', 'oauth_callback', 'oauthprofile',
], true)) {
    require_once ROOT . '/app/controllers/MergedAuthController.php';
    $authController = new MergedAuthController();
    $authPage = strtolower((string) $page);
    if ($authPage === 'login') {
        $authAction = $action === 'login' ? 'login' : 'loginForm';
    } elseif ($authPage === 'register') {
        $authAction = $action === 'register' ? 'register' : 'registerForm';
    } elseif ($authPage === 'verify2fa') {
        $authAction = $action === 'verify2fa' ? 'verifyTwoFactor' : 'verifyTwoFactorForm';
    } elseif ($authPage === 'logout') {
        $authAction = 'logout';
    } elseif ($authPage === 'forgot') {
        $authAction = $action === 'forgot' ? 'forgot' : 'forgotForm';
    } elseif ($authPage === 'reset') {
        $authAction = $action === 'reset' ? 'reset' : 'resetForm';
    } elseif ($authPage === 'oauth') {
        $authAction = 'oauthStart';
    } elseif ($authPage === 'oauthprofile') {
        $authAction = $action === 'complete' ? 'completeOAuthProfile' : 'oauthProfileForm';
    } else {
        $authAction = 'oauthCallback';
    }
    $authController->$authAction();
    exit;
}

if (strtolower((string) $page) === 'dashboard') {
    $controllerClass = 'DashboardController';
} else {
    $pageKey = strtolower((string) $page);
    $pageAliases = [
        'abdo_article' => 'Abdo',
        'gabsi_community_and_forum' => 'Gabsi',
        'mezen_rendez_vous' => 'Mezen',
        'naim_doissier_medicale' => 'Naim',
        'ramez_glycimie' => 'Ramez',
        'thamer_vaccination' => 'Thamer',
        'health_ai' => 'HealthAi',
    ];
    $pageName = $pageAliases[$pageKey] ?? ucfirst($pageKey);
    $controllerName = $_GET['controller'] ?? '';

    if ($pageName === 'Naim') {
        $action = 'index';
    }
    if ($pageName === 'Thamer') {
        $action = 'index';
    }

    if ($pageName === 'Abdo') {
        require_once ROOT . '/app/controllers/AbdoHelpers.php';
        date_default_timezone_set(abdo_article_config('timezone'));
        ini_set('display_errors', abdo_article_config('debug') ? '1' : '0');
        error_reporting(E_ALL);

        spl_autoload_register(function (string $class): void {
            $controllerFile = ROOT . '/app/controllers/' . $class . '.php';
            if (is_file($controllerFile)) {
                require_once $controllerFile;
                return;
            }
            $repositoryFile = ROOT . '/app/repositories/' . $class . '.php';
            if (is_file($repositoryFile)) {
                require_once $repositoryFile;
                return;
            }
            $modelFile = ROOT . '/app/models/' . $class . '.php';
            if (is_file($modelFile)) {
                require_once $modelFile;
            }
        });
    }

    if ($pageName === 'Gabsi') {
        require_once ROOT . '/app/config/GabsiDatabase.php';
        require_once ROOT . '/app/controllers/GabsiHelpers.php';

        spl_autoload_register(function (string $class): void {
            $controllerFile = ROOT . '/app/controllers/' . $class . '.php';
            if (is_file($controllerFile)) {
                require_once $controllerFile;
                return;
            }
            $repositoryFile = ROOT . '/app/repositories/' . $class . '.php';
            if (is_file($repositoryFile)) {
                require_once $repositoryFile;
                return;
            }
            $modelFile = ROOT . '/app/models/' . $class . '.php';
            if (is_file($modelFile)) {
                require_once $modelFile;
            }
        });
    }

    if ($pageName === 'Mezen') {
        require_once ROOT . '/app/config/MezenDatabase.php';
        require_once ROOT . '/app/controllers/MezenHelpers.php';

        spl_autoload_register(function (string $class): void {
            $controllerFile = ROOT . '/app/controllers/' . $class . '.php';
            if (is_file($controllerFile)) {
                require_once $controllerFile;
                return;
            }
            $repositoryFile = ROOT . '/app/repositories/' . $class . '.php';
            if (is_file($repositoryFile)) {
                require_once $repositoryFile;
                return;
            }
            $modelFile = ROOT . '/app/models/' . $class . '.php';
            if (is_file($modelFile)) {
                require_once $modelFile;
            }
        });
    }

    if ($pageName === 'Ramez') {
        require_once ROOT . '/app/controllers/RamezBootstrap.php';
        define('ASSETS', '/css/ramez_glycimie');
        define('FRONT', 'index.php?page=ramez_glycimie&controller=frontcarnet');
        define('ADMIN', 'index.php?page=ramez_glycimie&controller=backstat');

        spl_autoload_register(function (string $class): void {
            $controllerFile = ROOT . '/app/controllers/' . $class . '.php';
            if (is_file($controllerFile)) {
                require_once $controllerFile;
                return;
            }
            $repositoryFile = ROOT . '/app/repositories/' . $class . '.php';
            if (is_file($repositoryFile)) {
                require_once $repositoryFile;
                return;
            }
            $modelFile = ROOT . '/app/models/' . $class . '.php';
            if (is_file($modelFile)) {
                require_once $modelFile;
            }
        });
    }

    if ($pageName === 'Ramez' && isset($_GET['c'])) {
        if (!is_string($_GET['c'])) {
            http_response_code(404);
            echo '404 - Page introuvable';
            exit;
        }
        $resource = strtolower($_GET['c']);
        $prefix = str_starts_with(strtolower((string) $controllerName), 'back') ? 'back' : 'front';
        $legacyControllers = [
            'stat' => 'backstat',
            'carnet' => $prefix . 'carnet',
            'mesure' => $prefix . 'mesure',
        ];
        if (!isset($legacyControllers[$resource])) {
            http_response_code(404);
            echo '404 - Page introuvable';
            exit;
        }
        $controllerName = $legacyControllers[$resource];
        if (isset($_GET['a'])) {
            if (!is_string($_GET['a']) || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $_GET['a'])) {
                http_response_code(404);
                echo '404 - Page introuvable';
                exit;
            }
            $action = $_GET['a'];
        }
    }

    if ($controllerName === '') {
        $defaultControllers = [
            'Abdo' => match (MergedAuth::role()) {
                'admin' => 'AbdoAdminArticleController',
                'doctor' => 'AbdoDoctorController',
                default => 'AbdoArticleController',
            },
            'Gabsi' => MergedAuth::role() === 'admin' ? 'GabsiAdminController' : 'GabsiGroupeController',
            'Mezen' => match (MergedAuth::role()) {
                'admin' => 'MezenAdminDashboardController',
                'doctor' => 'MezenDoctorDashboardController',
                default => 'MezenPatientDashboardController',
            },
            'Ramez' => MergedAuth::role() === 'admin' ? 'RamezBackStatController' : 'RamezFrontCarnetController',
        ];
        if (isset($defaultControllers[$pageName])) {
            $controllerClass = $defaultControllers[$pageName];
            if ($pageName === 'Abdo' && MergedAuth::role() === 'doctor' && $action === 'index') {
                $action = 'articles';
            } elseif ($pageName === 'Gabsi' && MergedAuth::role() === 'admin' && $action === 'index') {
                $action = 'dashboard';
            } elseif ($pageName === 'Ramez') {
                $controllerName = MergedAuth::role() === 'admin' ? 'backstat' : 'frontcarnet';
            }
        } else {
            $controllerClass = $pageName . 'Controller';
        }
    } else {
        if (!preg_match('/^[a-z0-9]+$/i', (string) $controllerName)) {
            http_response_code(404);
            echo '404 - Page introuvable';
            exit;
        }
        $controllerAliases = [
            'adminarticle' => 'AdminArticle',
            'admincategory' => 'AdminCategory',
            'admindoctor' => 'AdminDoctor',
            'adminglycemie' => 'AdminGlycemie',
            'auth' => 'Auth',
            'admindashboard' => 'AdminDashboard',
            'doctordashboard' => 'DoctorDashboard',
            'patientdashboard' => 'PatientDashboard',
            'error' => 'Error',
            'ficherendezvous' => 'FicheRendezVous',
            'ordonnance' => 'Ordonnance',
            'profile' => 'Profile',
            'rendezvous' => 'RendezVous',
            'user' => 'User',
            'frontcarnet' => 'FrontCarnet',
            'frontmesure' => 'FrontMesure',
            'backcarnet' => 'BackCarnet',
            'backmesure' => 'BackMesure',
            'backstat' => 'BackStat',
            'thamer_vaccination' => '',
        ];
        $controllerSuffix = $controllerAliases[strtolower($controllerName)] ?? ucfirst(strtolower($controllerName));
        $controllerClass = $pageName . $controllerSuffix . 'Controller';
    }
}

if (isset($pageName)
    && (in_array($pageName, ['Abdo', 'Gabsi', 'Mezen', 'Naim', 'Ramez', 'Thamer'], true)
        || preg_match('/^Tache[1-6]$/', $pageName))) {
    MergedAuth::authorizeTask($pageName, $controllerClass, (string) ($_GET['action'] ?? 'index'));
}

$controllerFile = __DIR__ . '/../app/controllers/' . $controllerClass . '.php';

if (!is_file($controllerFile)) {
    http_response_code(404);
    echo '404 - Page introuvable';
    exit;
}

require_once $controllerFile;

if (!class_exists($controllerClass) || !method_exists($controllerClass, $action)) {
    http_response_code(404);
    echo '404 - Page introuvable';
    exit;
}

$controller = isset($pageName) && $pageName === 'Ramez'
    ? new $controllerClass(str_starts_with(strtolower($controllerName), 'back') ? 'back' : 'front')
    : new $controllerClass();
$controller->$action();
