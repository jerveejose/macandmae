<?php

require_once __DIR__ . '/../config/Database.php';

class Auth
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function attempt(string $username, string $password): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT
                u.id,
                u.username,
                u.password,
                u.role_id,
                r.role
             FROM `user` u
             LEFT JOIN role r ON r.id = u.role_id
             WHERE u.username = :username
             LIMIT 1'
        );
        $stmt->execute(['username' => trim($username)]);
        $user = $stmt->fetch();

        if (!$user || !$this->passwordMatches($password, (string) $user['password'])) {
            return null;
        }

        unset($user['password']);

        return $user;
    }

    private function passwordMatches(string $input, string $stored): bool
    {
        $algo = password_get_info($stored)['algo'];

        if ($algo !== null && $algo !== 0) {
            return password_verify($input, $stored);
        }

        return hash_equals($stored, $input);
    }
}
