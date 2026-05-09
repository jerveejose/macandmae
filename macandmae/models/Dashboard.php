<?php

require_once __DIR__ . '/../config/Database.php';

class Dashboard
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function summary(?int $createdBy = null): array
    {
        if ($createdBy !== null) {
            $stmt = $this->db->prepare(
                'SELECT
                    COUNT(*) AS total_residences,
                    COUNT(DISTINCT r.precinct_number_id) AS total_precincts,
                    COUNT(DISTINCT tl.super_leader_id) AS total_super_leaders,
                    COUNT(DISTINCT r.leader_id) AS total_team_leaders,
                    0 AS total_users,
                    0 AS total_roles
                 FROM residence r
                 LEFT JOIN team_leader tl ON tl.id = r.leader_id
                 WHERE r.created_by = :created_by'
            );
            $stmt->execute(['created_by' => $createdBy]);
        } else {
            $stmt = $this->db->query(
                'SELECT
                    (SELECT COUNT(*) FROM residence) AS total_residences,
                    (SELECT COUNT(*) FROM precinct) AS total_precincts,
                    (SELECT COUNT(*) FROM super_leader) AS total_super_leaders,
                    (SELECT COUNT(*) FROM team_leader) AS total_team_leaders,
                    (SELECT COUNT(*) FROM `user`) AS total_users,
                    (SELECT COUNT(*) FROM role) AS total_roles'
            );
        }

        $row = $stmt->fetch() ?: [];

        return [
            'total_residences' => (int) ($row['total_residences'] ?? 0),
            'total_precincts' => (int) ($row['total_precincts'] ?? 0),
            'total_super_leaders' => (int) ($row['total_super_leaders'] ?? 0),
            'total_team_leaders' => (int) ($row['total_team_leaders'] ?? 0),
            'total_users' => (int) ($row['total_users'] ?? 0),
            'total_roles' => (int) ($row['total_roles'] ?? 0),
        ];
    }

    public function recentResidences(int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                r.id,
                r.last_name,
                r.first_name,
                r.middle_name,
                p.precinct_number,
                tl.leader_name,
                r.remarks,
                r.created_at
             FROM residence r
             LEFT JOIN precinct p ON p.id = r.precinct_number_id
             LEFT JOIN team_leader tl ON tl.id = r.leader_id
             ORDER BY r.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function residences(?int $createdBy = null): array
    {
        $sql =
            'SELECT
                r.id,
                r.last_name,
                r.first_name,
                r.middle_name,
                r.birthday,
                r.address,
                r.contact_number,
                r.remarks,
                r.created_at,
                p.id AS precinct_id,
                p.precinct_number,
                tl.id AS team_leader_id,
                tl.leader_name,
                sl.id AS super_leader_id,
                sl.name AS super_leader_name,
                u.username AS created_by_username
             FROM residence r
             LEFT JOIN precinct p ON p.id = r.precinct_number_id
             LEFT JOIN team_leader tl ON tl.id = r.leader_id
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             LEFT JOIN `user` u ON u.id = r.created_by
             ';
        $params = [];

        if ($createdBy !== null) {
            $sql .= 'WHERE r.created_by = :created_by ';
            $params['created_by'] = $createdBy;
        }

        $sql .= 'ORDER BY r.last_name ASC, r.first_name ASC, r.middle_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function groupResidences(array $residences, string $idKey, string $labelKey, string $fallbackLabel): array
    {
        $groups = [];

        foreach ($residences as $residence) {
            $id = $residence[$idKey] ?? 0;
            $label = trim((string) ($residence[$labelKey] ?? ''));
            $key = $id ? (string) $id : 'missing';

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'value' => $key,
                    'label' => $label !== '' ? $label : $fallbackLabel,
                    'rows' => [],
                ];
            }

            $groups[$key]['rows'][] = $residence;
        }

        uasort($groups, function (array $first, array $second): int {
            return strcasecmp($first['label'], $second['label']);
        });

        return $groups;
    }

    public function leaderSummary(int $limit = 8): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                tl.id,
                tl.leader_name,
                sl.name AS super_leader_name,
                COUNT(r.id) AS residence_count
             FROM team_leader tl
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             LEFT JOIN residence r ON r.leader_id = tl.id
             GROUP BY tl.id, tl.leader_name, sl.name
             ORDER BY residence_count DESC, tl.leader_name ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
