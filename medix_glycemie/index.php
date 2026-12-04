<?php
define('ROOT', __DIR__); define('ASSETS', 'public'); define('FRONT', 'index.php'); define('ADMIN', 'admin/index.php');
require ROOT . '/core/bootstrap.php';
dispatch('front', 'carnet');
