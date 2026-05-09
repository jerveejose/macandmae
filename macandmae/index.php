<?php

require_once __DIR__ . '/config/auth.php';

header('Location: ' . (AuthService::check() ? BASE_URL . '/dashboard.php' : BASE_URL . '/login.php'));
exit;
