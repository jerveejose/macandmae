<?php

require_once __DIR__ . '/../config/Database.php';

class Residence
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function all(?int $createdBy = null): array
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
                r.precinct_number_id,
                p.precinct_number,
                r.remarks,
                r.leader_id,
                tl.leader_name,
                sl.name AS super_leader_name,
                r.created_at,
                r.created_by,
                r.qr_token,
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

        $sql .= 'ORDER BY r.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function recent(int $limit = 5): array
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

    public function find(int $id, ?int $createdBy = null): ?array
    {
        $sql =
            'SELECT
                id,
                last_name,
                first_name,
                middle_name,
                birthday,
                address,
                contact_number,
                precinct_number_id,
                remarks,
                leader_id,
                created_by,
                qr_token
             FROM residence
             WHERE id = :id';
        $params = ['id' => $id];

        if ($createdBy !== null) {
            $sql .= ' AND created_by = :created_by';
            $params['created_by'] = $createdBy;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $residence = $stmt->fetch();

        return $residence ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO residence (
                last_name,
                first_name,
                middle_name,
                birthday,
                address,
                contact_number,
                precinct_number_id,
                remarks,
                leader_id,
                created_by,
                qr_token
             ) VALUES (
                :last_name,
                :first_name,
                :middle_name,
                :birthday,
                :address,
                :contact_number,
                :precinct_number_id,
                :remarks,
                :leader_id,
                :created_by,
                :qr_token
             )'
        );

        $payload = $this->fillable($data);
        $payload['created_by'] = (int) ($data['created_by'] ?? 0);
        $payload['qr_token'] = $this->uniqueQrToken();

        if (!$stmt->execute($payload)) {
            return 0;
        }

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $payload = $this->fillable($data);
        $payload['id'] = $id;

        $stmt = $this->db->prepare(
            'UPDATE residence
             SET last_name = :last_name,
                 first_name = :first_name,
                 middle_name = :middle_name,
                 birthday = :birthday,
                 address = :address,
                 contact_number = :contact_number,
                 precinct_number_id = :precinct_number_id,
                 remarks = :remarks,
                 leader_id = :leader_id
             WHERE id = :id'
        );

        return $stmt->execute($payload);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM residence WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function snapshot(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT
                r.id,
                r.last_name,
                r.first_name,
                r.middle_name,
                r.birthday,
                r.address,
                r.contact_number,
                r.precinct_number_id,
                p.precinct_number,
                r.remarks,
                r.leader_id,
                tl.leader_name,
                sl.name AS super_leader_name,
                r.created_at,
                r.created_by,
                r.qr_token,
                u.username AS created_by_username
             FROM residence r
             LEFT JOIN precinct p ON p.id = r.precinct_number_id
             LEFT JOIN team_leader tl ON tl.id = r.leader_id
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             LEFT JOIN `user` u ON u.id = r.created_by
             WHERE r.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $record = $stmt->fetch();

        return $record ?: null;
    }

    public function findByQrToken(string $token): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT
                r.id,
                r.last_name,
                r.first_name,
                r.middle_name,
                r.remarks,
                r.created_at,
                p.precinct_number,
                tl.leader_name,
                sl.name AS super_leader_name
             FROM residence r
             LEFT JOIN precinct p ON p.id = r.precinct_number_id
             LEFT JOIN team_leader tl ON tl.id = r.leader_id
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             WHERE r.qr_token = :qr_token
             LIMIT 1'
        );
        $stmt->execute(['qr_token' => $token]);
        $record = $stmt->fetch();

        return $record ?: null;
    }

    public function logHistory(int $residenceId, string $action, ?array $oldData, ?array $newData, int $changedBy): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO residence_history (residence_id, action, old_data, new_data, changed_by)
             VALUES (:residence_id, :action, :old_data, :new_data, :changed_by)'
        );

        return $stmt->execute([
            'residence_id' => $residenceId,
            'action' => $action,
            'old_data' => $oldData ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
            'new_data' => $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
            'changed_by' => $changedBy,
        ]);
    }

    public function history(int $residenceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                h.id,
                h.residence_id,
                h.action,
                h.old_data,
                h.new_data,
                h.changed_by,
                u.username AS changed_by_username,
                h.created_at
             FROM residence_history h
             LEFT JOIN `user` u ON u.id = h.changed_by
             WHERE h.residence_id = :residence_id
             ORDER BY h.created_at DESC, h.id DESC'
        );
        $stmt->execute(['residence_id' => $residenceId]);

        return array_map(function (array $row): array {
            $row['old_data'] = $this->decodeHistoryData($row['old_data']);
            $row['new_data'] = $this->decodeHistoryData($row['new_data']);
            $row['changes'] = $this->historyChanges($row['old_data'], $row['new_data']);

            return $row;
        }, $stmt->fetchAll());
    }

    public function receivedAidSupport(int $residenceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                a.id,
                a.aid_name,
                a.description,
                ar.received_at,
                checker.username AS checked_by_username
             FROM aid_support_recipients ar
             INNER JOIN aid_support a ON a.id = ar.aid_support_id
             LEFT JOIN `user` checker ON checker.id = ar.checked_by
             WHERE ar.residence_id = :residence_id
               AND ar.received = 1
             ORDER BY ar.received_at DESC, ar.id DESC'
        );
        $stmt->execute(['residence_id' => $residenceId]);

        return $stmt->fetchAll();
    }

    public function stats(): array
    {
        $stmt = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM residence) AS total_residences,
                (SELECT COUNT(*) FROM precinct) AS total_precincts,
                (SELECT COUNT(*) FROM team_leader) AS total_team_leaders,
                (SELECT COUNT(*) FROM `user`) AS total_users'
        );

        $stats = $stmt->fetch() ?: [];

        return [
            'total_residences' => (int) ($stats['total_residences'] ?? 0),
            'total_precincts' => (int) ($stats['total_precincts'] ?? 0),
            'total_team_leaders' => (int) ($stats['total_team_leaders'] ?? 0),
            'total_users' => (int) ($stats['total_users'] ?? 0),
        ];
    }

    public function precinctOptions(): array
    {
        $stmt = $this->db->query(
            'SELECT id, precinct_number
             FROM precinct
             ORDER BY precinct_number ASC'
        );

        return $stmt->fetchAll();
    }

    public function leaderOptions(): array
    {
        $stmt = $this->db->query(
            'SELECT
                tl.id,
                tl.leader_name,
                sl.name AS super_leader_name
             FROM team_leader tl
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             ORDER BY tl.leader_name ASC'
        );

        return $stmt->fetchAll();
    }

    public function exactDuplicate(array $data, int $excludeId = 0): array
    {
        $stmt = $this->db->prepare($this->duplicateSql(
            'LOWER(TRIM(COALESCE(r.middle_name, ""))) = LOWER(TRIM(:middle_name))'
        ));
        $stmt->execute($this->duplicateParams($data, $excludeId, true));

        return $stmt->fetchAll();
    }

    public function possibleNameDuplicates(array $data, int $excludeId = 0): array
    {
        $stmt = $this->db->prepare($this->duplicateSql('1 = 1'));
        $stmt->execute($this->duplicateParams($data, $excludeId, false));

        return $stmt->fetchAll();
    }

    private function fillable(array $data): array
    {
        return [
            'last_name' => trim((string) ($data['last_name'] ?? '')),
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'middle_name' => trim((string) ($data['middle_name'] ?? '')),
            'birthday' => trim((string) ($data['birthday'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'contact_number' => trim((string) ($data['contact_number'] ?? '')),
            'precinct_number_id' => (int) ($data['precinct_number_id'] ?? 0),
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'leader_id' => (int) ($data['leader_id'] ?? 0),
        ];
    }

    private function duplicateSql(string $middleCondition): string
    {
        return
            'SELECT
                r.id,
                r.last_name,
                r.first_name,
                r.middle_name,
                r.birthday,
                r.address,
                r.contact_number,
                p.precinct_number,
                r.remarks,
                tl.leader_name,
                sl.name AS super_leader_name,
                r.created_at,
                u.username AS created_by_username
             FROM residence r
             LEFT JOIN precinct p ON p.id = r.precinct_number_id
             LEFT JOIN team_leader tl ON tl.id = r.leader_id
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             LEFT JOIN `user` u ON u.id = r.created_by
             WHERE LOWER(TRIM(r.last_name)) = LOWER(TRIM(:last_name))
               AND LOWER(TRIM(r.first_name)) = LOWER(TRIM(:first_name))
               AND ' . $middleCondition . '
               AND (:exclude_id_zero = 0 OR r.id <> :exclude_id_value)
             ORDER BY r.id DESC';
    }

    private function duplicateParams(array $data, int $excludeId, bool $includeMiddle): array
    {
        $params = [
            'last_name' => trim((string) ($data['last_name'] ?? '')),
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'exclude_id_zero' => $excludeId,
            'exclude_id_value' => $excludeId,
        ];

        if ($includeMiddle) {
            $params['middle_name'] = trim((string) ($data['middle_name'] ?? ''));
        }

        return $params;
    }

    private function uniqueQrToken(): string
    {
        do {
            $token = bin2hex(random_bytes(16));
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM residence WHERE qr_token = :qr_token');
            $stmt->execute(['qr_token' => $token]);
        } while ((int) $stmt->fetchColumn() > 0);

        return $token;
    }

    private function decodeHistoryData(?string $json): ?array
    {
        if ($json === null || $json === '') {
            return null;
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function historyChanges(?array $oldData, ?array $newData): array
    {
        if (!$oldData || !$newData) {
            return [];
        }

        $fields = [
            'last_name' => 'Last Name',
            'first_name' => 'First Name',
            'middle_name' => 'Middle Name',
            'birthday' => 'Birthday',
            'address' => 'Address',
            'contact_number' => 'Contact Number',
            'precinct_number' => 'Precinct',
            'remarks' => 'Remarks',
            'leader_name' => 'Team Leader',
            'super_leader_name' => 'Super Leader',
            'created_by_username' => 'Created By',
            'aid_name' => 'Aid Support',
            'description' => 'Description',
            'received' => 'Received Status',
            'received_at' => 'Received Date',
        ];
        $changes = [];

        foreach ($fields as $field => $label) {
            $oldValue = trim((string) ($oldData[$field] ?? ''));
            $newValue = trim((string) ($newData[$field] ?? ''));

            if ($oldValue === $newValue) {
                continue;
            }

            $changes[] = [
                'field' => $field,
                'label' => $label,
                'old' => $oldValue,
                'new' => $newValue,
            ];
        }

        return $changes;
    }
}
