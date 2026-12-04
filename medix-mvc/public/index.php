<?php
/* ===== Contrôleur frontal : toutes les requêtes passent par ici (index.php?r=...) ===== */
define('ROOT', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);

require ROOT . '/app/core/helpers.php';

date_default_timezone_set(config('timezone'));
ini_set('display_errors', config('debug') ? '1' : '0');
error_reporting(E_ALL);
session_start();

spl_autoload_register(function (string $class) {
  foreach (['core', 'models', 'controllers'] as $dir) {
    $file = ROOT . "/app/$dir/$class.php";
    if (is_file($file)) { require $file; return; }
  }
});

(new Router(require ROOT . '/app/routes.php'))->dispatch();
