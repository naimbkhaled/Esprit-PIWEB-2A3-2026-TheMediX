<?php
define('ROOT', dirname(__DIR__));
define('ASSETS', '../public');
define('FRONT', '../index.php');
define('ADMIN', 'index.php');
require ROOT . '/core/bootstrap.php';
dispatch('back', 'stat');
