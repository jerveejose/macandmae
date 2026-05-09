<?php

require_once __DIR__ . '/../models/Auth.php';

class AuthController
{
    private Auth $auth;

    public function __construct()
    {
        $this->auth = new Auth();
    }

    public function login(array $request): array
    {
        $username = trim((string) ($request['username'] ?? ''));
        $password = (string) ($request['password'] ?? '');

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Username and password are required.',
            ];
        }

        $user = $this->auth->attempt($username, $password);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Invalid username or password.',
            ];
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'username' => $user['username'],
            'role_id' => (int) $user['role_id'],
            'role' => $user['role'] ?? '',
        ];

        return [
            'success' => true,
            'message' => 'Login successful.',
        ];
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();
    }
}

