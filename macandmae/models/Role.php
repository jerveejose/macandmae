<?php

require_once __DIR__ . '/../config/Database.php';

class Role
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
                r.id,
                r.role,
                COUNT(u.id) AS user_count
             FROM role r
             LEFT JOIN `user` u ON u.role_id = r.id
             GROUP BY r.id, r.role
             ORDER BY r.role ASC'
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, role
             FROM role
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO role (role)
             VALUES (:role)'
        );

        return $stmt->execute([
            'role' => trim((string) ($data['role'] ?? '')),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE role
             SET role = :role
             WHERE id = :id'
        );

        return $stmt->execute([
            'id' => $id,
            'role' => trim((string) ($data['role'] ?? '')),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM role WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function userCount(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM `user`
             WHERE role_id = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}

