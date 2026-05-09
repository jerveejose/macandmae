<?php

require_once __DIR__ . '/../config/Database.php';

class SuperLeader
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
                sl.id,
                sl.name,
                COUNT(tl.id) AS team_leader_count
             FROM super_leader sl
             LEFT JOIN team_leader tl ON tl.super_leader_id = sl.id
             GROUP BY sl.id, sl.name
             ORDER BY sl.name ASC'
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name
             FROM super_leader
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO super_leader (name)
             VALUES (:name)'
        );

        return $stmt->execute([
            'name' => trim((string) ($data['name'] ?? '')),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE super_leader
             SET name = :name
             WHERE id = :id'
        );

        return $stmt->execute([
            'id' => $id,
            'name' => trim((string) ($data['name'] ?? '')),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM super_leader WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function teamLeaderCount(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM team_leader
             WHERE super_leader_id = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}

