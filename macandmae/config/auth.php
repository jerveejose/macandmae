<?php

require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class AuthService
{
    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function user(): ?array
    {
        return self::check() ? $_SESSION['user'] : null;
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    public static function username(): string
    {
        return (string) ($_SESSION['user']['username'] ?? '');
    }

    public static function role(): string
    {
        return (string) ($_SESSION['user']['role'] ?? '');
    }

    public static function isEncoder(): bool
    {
        return strcasecmp(self::role(), 'Encoder') === 0;
    }

    public static function isAdmin(): bool
    {
        return strcasecmp(self::role(), 'Admin') === 0;
    }

    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    public static function requireLoginJson(): void
    {
        if (self::check()) {
            return;
        }

        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Your session has expired. Please log in again.',
        ]);
        exit;
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();

        if (self::isAdmin()) {
            return;
        }

        header('Location: ' . BASE_URL . '/pages/residences.php');
        exit;
    }

    public static function requireAdminJson(): void
    {
        self::requireLoginJson();

        if (self::isAdmin()) {
            return;
        }

        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'You do not have permission to perform this action.',
        ]);
        exit;
    }
}
