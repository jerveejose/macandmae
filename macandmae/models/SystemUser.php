<?php

require_once __DIR__ . '/../config/Database.php';

class SystemUser
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function all(): array
    {
        $stmt = $this->db->query(
            'SELECT
                u.id,
                u.username,
                u.role_id,
                r.role
             FROM `user` u
             LEFT JOIN role r ON r.id = u.role_id
             ORDER BY u.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, role_id
             FROM `user`
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `user` (username, password, role_id)
             VALUES (:username, :password, :role_id)'
        );

        return $stmt->execute([
            'username' => trim((string) ($data['username'] ?? '')),
            'password' => password_hash((string) ($data['password'] ?? ''), PASSWORD_DEFAULT),
            'role_id' => (int) ($data['role_id'] ?? 0),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $password = (string) ($data['password'] ?? '');

        if ($password !== '') {
            $stmt = $this->db->prepare(
                'UPDATE `user`
                 SET username = :username,
                     password = :password,
                     role_id = :role_id
                 WHERE id = :id'
            );

            return $stmt->execute([
                'id' => $id,
                'username' => trim((string) ($data['username'] ?? '')),
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role_id' => (int) ($data['role_id'] ?? 0),
            ]);
        }

        $stmt = $this->db->prepare(
            'UPDATE `user`
             SET username = :username,
                 role_id = :role_id
             WHERE id = :id'
        );

        return $stmt->execute([
            'id' => $id,
            'username' => trim((string) ($data['username'] ?? '')),
            'role_id' => (int) ($data['role_id'] ?? 0),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM `user` WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function roleOptions(): array
    {
        $stmt = $this->db->query(
            'SELECT id, role
             FROM role
             ORDER BY role ASC'
        );

        return $stmt->fetchAll();
    }

    public function residenceCount(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM residence
             WHERE created_by = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}

