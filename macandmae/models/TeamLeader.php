<?php

require_once __DIR__ . '/../config/Database.php';

class TeamLeader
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
                tl.id,
                tl.super_leader_id,
                tl.leader_name,
                sl.name AS super_leader_name,
                COUNT(r.id) AS residence_count
             FROM team_leader tl
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             LEFT JOIN residence r ON r.leader_id = tl.id
             GROUP BY tl.id, tl.super_leader_id, tl.leader_name, sl.name
             ORDER BY tl.leader_name ASC'
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, super_leader_id, leader_name
             FROM team_leader
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO team_leader (super_leader_id, leader_name)
             VALUES (:super_leader_id, :leader_name)'
        );

        return $stmt->execute($this->fillable($data));
    }

    public function update(int $id, array $data): bool
    {
        $payload = $this->fillable($data);
        $payload['id'] = $id;

        $stmt = $this->db->prepare(
            'UPDATE team_leader
             SET super_leader_id = :super_leader_id,
                 leader_name = :leader_name
             WHERE id = :id'
        );

        return $stmt->execute($payload);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM team_leader WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function residenceCount(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM residence
             WHERE leader_id = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }

    public function superLeaderOptions(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name
             FROM super_leader
             ORDER BY name ASC'
        );

        return $stmt->fetchAll();
    }

    private function fillable(array $data): array
    {
        return [
            'super_leader_id' => (int) ($data['super_leader_id'] ?? 0),
            'leader_name' => trim((string) ($data['leader_name'] ?? '')),
        ];
    }
}

