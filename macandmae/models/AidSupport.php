<?php

require_once __DIR__ . '/../config/Database.php';

class AidSupport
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
                a.id,
                a.aid_name,
                a.description,
                a.created_by,
                u.username AS created_by_username,
                a.created_at,
                a.updated_at,
                (SELECT COUNT(*) FROM residence) AS total_residences,
                COALESCE(SUM(CASE WHEN ar.received = 1 THEN 1 ELSE 0 END), 0) AS received_count,
                ((SELECT COUNT(*) FROM residence) - COALESCE(SUM(CASE WHEN ar.received = 1 THEN 1 ELSE 0 END), 0)) AS not_received_count
             FROM aid_support a
             LEFT JOIN `user` u ON u.id = a.created_by
             LEFT JOIN aid_support_recipients ar ON ar.aid_support_id = a.id
             GROUP BY a.id, a.aid_name, a.description, a.created_by, u.username, a.created_at, a.updated_at
             ORDER BY a.id DESC'
        );

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, aid_name, description, created_by
             FROM aid_support
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $record = $stmt->fetch();

        return $record ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO aid_support (aid_name, description, created_by)
             VALUES (:aid_name, :description, :created_by)'
        );

        if (!$stmt->execute($this->fillable($data))) {
            return 0;
        }

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $payload = $this->fillable($data);
        unset($payload['created_by']);
        $payload['id'] = $id;

        $stmt = $this->db->prepare(
            'UPDATE aid_support
             SET aid_name = :aid_name,
                 description = :description
             WHERE id = :id'
        );

        return $stmt->execute($payload);
    }

    public function delete(int $id): bool
    {
        $startedTransaction = !$this->db->inTransaction();

        if ($startedTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $deleteRecipients = $this->db->prepare('DELETE FROM aid_support_recipients WHERE aid_support_id = :id');
            $deleteRecipients->execute(['id' => $id]);

            $deleteAid = $this->db->prepare('DELETE FROM aid_support WHERE id = :id');
            $deleteAid->execute(['id' => $id]);

            if ($startedTransaction) {
                $this->db->commit();
            }

            return true;
        } catch (Throwable $exception) {
            if ($startedTransaction) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function recipients(int $aidSupportId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                r.id,
                r.last_name,
                r.first_name,
                r.middle_name,
                r.address,
                r.contact_number,
                p.precinct_number,
                tl.leader_name,
                sl.name AS super_leader_name,
                ar.id AS recipient_id,
                COALESCE(ar.received, 0) AS received,
                ar.received_at,
                checker.username AS checked_by_username
             FROM residence r
             LEFT JOIN precinct p ON p.id = r.precinct_number_id
             LEFT JOIN team_leader tl ON tl.id = r.leader_id
             LEFT JOIN super_leader sl ON sl.id = tl.super_leader_id
             LEFT JOIN aid_support_recipients ar
                ON ar.residence_id = r.id
               AND ar.aid_support_id = :aid_support_id
             LEFT JOIN `user` checker ON checker.id = ar.checked_by
             ORDER BY r.last_name ASC, r.first_name ASC, r.middle_name ASC'
        );
        $stmt->execute(['aid_support_id' => $aidSupportId]);

        return $stmt->fetchAll();
    }

    public function syncRecipients(int $aidSupportId, array $receivedIds, int $changedBy): bool
    {
        $aid = $this->find($aidSupportId);

        if (!$aid) {
            return false;
        }

        $receivedIds = $this->validResidenceIds($this->cleanIds($receivedIds));
        $receivedLookup = array_fill_keys($receivedIds, true);
        $existing = $this->existingRecipients($aidSupportId);

        $startedTransaction = !$this->db->inTransaction();

        if ($startedTransaction) {
            $this->db->beginTransaction();
        }

        try {
            foreach ($existing as $residenceId => $recipient) {
                $shouldBeReceived = isset($receivedLookup[$residenceId]);
                $wasReceived = (int) $recipient['received'] === 1;

                if ($shouldBeReceived !== $wasReceived) {
                    $this->updateReceivedStatus($aidSupportId, $residenceId, $shouldBeReceived, $aid, $changedBy);
                }
            }

            foreach ($receivedIds as $residenceId) {
                if (isset($existing[$residenceId])) {
                    continue;
                }

                $this->insertRecipient($aidSupportId, $residenceId, true, $aid, $changedBy);
            }

            if ($startedTransaction) {
                $this->db->commit();
            }

            return true;
        } catch (Throwable $exception) {
            if ($startedTransaction) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function receivedForResidence(int $residenceId): array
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

    private function fillable(array $data): array
    {
        return [
            'aid_name' => trim((string) ($data['aid_name'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'created_by' => (int) ($data['created_by'] ?? 0),
        ];
    }

    private function existingRecipients(int $aidSupportId): array
    {
        $stmt = $this->db->prepare(
            'SELECT residence_id, received, received_at
             FROM aid_support_recipients
             WHERE aid_support_id = :aid_support_id'
        );
        $stmt->execute(['aid_support_id' => $aidSupportId]);
        $existing = [];

        foreach ($stmt->fetchAll() as $row) {
            $existing[(int) $row['residence_id']] = $row;
        }

        return $existing;
    }

    private function insertRecipient(int $aidSupportId, int $residenceId, bool $received, array $aid, int $changedBy): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO aid_support_recipients (aid_support_id, residence_id, received, received_at, checked_by)
             VALUES (:aid_support_id, :residence_id, :received, :received_at, :checked_by)'
        );
        $stmt->execute([
            'aid_support_id' => $aidSupportId,
            'residence_id' => $residenceId,
            'received' => $received ? 1 : 0,
            'received_at' => $received ? date('Y-m-d H:i:s') : null,
            'checked_by' => $received ? $changedBy : null,
        ]);

        if ($received) {
            $this->logAidHistory($residenceId, 'aid_received', null, $this->aidHistoryData($aid, true), $changedBy);
        }
    }

    private function updateReceivedStatus(int $aidSupportId, int $residenceId, bool $received, array $aid, int $changedBy): void
    {
        $oldData = $this->aidHistoryData($aid, !$received);
        $newData = $this->aidHistoryData($aid, $received);
        $stmt = $this->db->prepare(
            'UPDATE aid_support_recipients
             SET received = :received,
                 received_at = :received_at,
                 checked_by = :checked_by
             WHERE aid_support_id = :aid_support_id
               AND residence_id = :residence_id'
        );
        $stmt->execute([
            'received' => $received ? 1 : 0,
            'received_at' => $received ? date('Y-m-d H:i:s') : null,
            'checked_by' => $changedBy,
            'aid_support_id' => $aidSupportId,
            'residence_id' => $residenceId,
        ]);

        $this->logAidHistory($residenceId, $received ? 'aid_received' : 'aid_unreceived', $oldData, $newData, $changedBy);
    }

    private function logAidHistory(int $residenceId, string $action, ?array $oldData, ?array $newData, int $changedBy): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO residence_history (residence_id, action, old_data, new_data, changed_by)
             VALUES (:residence_id, :action, :old_data, :new_data, :changed_by)'
        );
        $stmt->execute([
            'residence_id' => $residenceId,
            'action' => $action,
            'old_data' => $oldData ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
            'new_data' => $newData ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
            'changed_by' => $changedBy,
        ]);
    }

    private function aidHistoryData(array $aid, bool $received): array
    {
        return [
            'aid_support_id' => (int) $aid['id'],
            'aid_name' => $aid['aid_name'],
            'description' => $aid['description'] ?? '',
            'received' => $received ? 'Received' : 'Not Received',
            'received_at' => $received ? date('Y-m-d H:i:s') : '',
        ];
    }

    private function cleanIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids), function (int $id): bool {
            return $id > 0;
        })));
    }

    private function validResidenceIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id FROM residence WHERE id IN ($placeholders)");
        $stmt->execute($ids);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
