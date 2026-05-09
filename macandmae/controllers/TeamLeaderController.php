<?php

require_once __DIR__ . '/../models/TeamLeader.php';

class TeamLeaderController
{
    private TeamLeader $teamLeader;

    public function __construct()
    {
        $this->teamLeader = new TeamLeader();
    }

    public function list(): array
    {
        return ['success' => true, 'data' => $this->teamLeader->all()];
    }

    public function options(): array
    {
        return [
            'success' => true,
            'data' => [
                'super_leaders' => $this->teamLeader->superLeaderOptions(),
            ],
        ];
    }

    public function show(array $request): array
    {
        $record = $this->teamLeader->find((int) ($request['id'] ?? 0));

        return $record
            ? ['success' => true, 'data' => $record]
            : ['success' => false, 'message' => 'Team leader not found.'];
    }

    public function save(array $request): array
    {
        if (trim((string) ($request['leader_name'] ?? '')) === '') {
            return ['success' => false, 'message' => 'Team leader name is required.'];
        }

        if ((int) ($request['super_leader_id'] ?? 0) <= 0) {
            return ['success' => false, 'message' => 'Super leader is required.'];
        }

        $id = (int) ($request['id'] ?? 0);
        $saved = $id > 0
            ? $this->teamLeader->update($id, $request)
            : $this->teamLeader->create($request);

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'Team leader updated successfully.' : 'Team leader created successfully.')
                : 'Unable to save team leader.',
        ];
    }

    public function destroy(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid team leader ID.'];
        }

        if ($this->teamLeader->residenceCount($id) > 0) {
            return ['success' => false, 'message' => 'This team leader is used by residence records and cannot be deleted.'];
        }

        $deleted = $this->teamLeader->delete($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'Team leader deleted successfully.' : 'Unable to delete team leader.',
        ];
    }
}

