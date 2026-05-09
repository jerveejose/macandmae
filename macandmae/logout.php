<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/controllers/AuthController.php';

$controller = new AuthController();
$controller->logout();

header('Location: ' . BASE_URL . '/login.php');
exit;

