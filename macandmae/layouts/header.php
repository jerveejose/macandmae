<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireLogin();

$pageTitle = $pageTitle ?? APP_NAME;
$activePage = $activePage ?? '';
$currentUser = AuthService::user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">M</div>
            <div>
                <strong><?= APP_NAME ?></strong>
                <span>Admin Panel</span>
            </div>
        </div>

        <nav class="nav flex-column gap-1">
            <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/dashboard.php">
                Dashboard
            </a>
            <a class="nav-link <?= $activePage === 'residences' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/residences.php">
                Residences
            </a>
            <?php if (AuthService::isAdmin()): ?>
                <a class="nav-link <?= $activePage === 'precincts' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/precincts.php">
                    Precincts
                </a>
                <a class="nav-link <?= $activePage === 'super_leaders' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/super_leaders.php">
                    Super Leaders
                </a>
                <a class="nav-link <?= $activePage === 'team_leaders' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/team_leaders.php">
                    Team Leaders
                </a>
                <a class="nav-link <?= $activePage === 'aid_support' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/aid_support.php">
                    Aid Support
                </a>
                <a class="nav-link <?= $activePage === 'users' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/users.php">
                    Users
                </a>
                <a class="nav-link <?= $activePage === 'roles' ? 'active' : '' ?>" href="<?= BASE_URL ?>/pages/roles.php">
                    Roles
                </a>
            <?php endif; ?>
        </nav>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <p class="eyebrow mb-1">Management System</p>
                <h1><?= htmlspecialchars($pageTitle) ?></h1>
            </div>
            <div class="user-menu">
                <div>
                    <strong><?= htmlspecialchars($currentUser['username'] ?? '') ?></strong>
                    <span><?= htmlspecialchars($currentUser['role'] ?? '') ?></span>
                </div>
                <a class="btn btn-outline-secondary btn-sm" href="<?= BASE_URL ?>/logout.php">Logout</a>
            </div>
        </header>
