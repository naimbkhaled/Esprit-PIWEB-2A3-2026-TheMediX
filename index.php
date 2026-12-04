<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\Controllers\\' => __DIR__ . '/app/Controllers/',
        'App\\Models\\' => __DIR__ . '/app/Models/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $file = $dir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

startSecureSession();

$routes = require __DIR__ . '/app/routes.php';
$page = trim((string) ($_GET['page'] ?? ''));

if ($page === '') {
    if (isLoggedIn()) {
        redirect(roleDashboardPage((string) $_SESSION['role']));
    }
    redirect('login');
}

$publicPages = ['login', 'login_submit', 'register', 'register_submit', '403', '404'];

if (!isset($routes[$page])) {
    http_response_code(404);
    (new \App\Controllers\ErrorController())->notFound();
    exit;
}

if (!in_array($page, $publicPages, true) && !isLoggedIn()) {
    requireAuth();
}

[$controllerClass, $method] = $routes[$page];
$controller = new $controllerClass();
$controller->$method();
