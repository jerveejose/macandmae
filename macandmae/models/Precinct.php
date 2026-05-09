<?php

require_once __DIR__ . '/../config/Database.php';

class Precinct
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
                p.id,
                p.precinct_number,
                COUNT(r.id) AS residence_count
             FROM precinct p
             LEFT JOIN residence r ON r.precinct_number_id = p.id
             GROUP BY p.id, p.precinct_number
             ORDER BY p.precinct_number ASC'
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, precinct_number
             FROM precinct
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO precinct (precinct_number)
             VALUES (:precinct_number)'
        );

        return $stmt->execute([
            'precinct_number' => trim((string) ($data['precinct_number'] ?? '')),
        ]);
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE precinct
             SET precinct_number = :precinct_number
             WHERE id = :id'
        );

        return $stmt->execute([
            'id' => $id,
            'precinct_number' => trim((string) ($data['precinct_number'] ?? '')),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM precinct WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function residenceCount(int $id): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*)
             FROM residence
             WHERE precinct_number_id = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}

