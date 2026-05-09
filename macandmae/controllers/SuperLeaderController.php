<?php

require_once __DIR__ . '/../models/SuperLeader.php';

class SuperLeaderController
{
    private SuperLeader $superLeader;

    public function __construct()
    {
        $this->superLeader = new SuperLeader();
    }

    public function list(): array
    {
        return ['success' => true, 'data' => $this->superLeader->all()];
    }

    public function show(array $request): array
    {
        $record = $this->superLeader->find((int) ($request['id'] ?? 0));

        return $record
            ? ['success' => true, 'data' => $record]
            : ['success' => false, 'message' => 'Super leader not found.'];
    }

    public function save(array $request): array
    {
        if (trim((string) ($request['name'] ?? '')) === '') {
            return ['success' => false, 'message' => 'Super leader name is required.'];
        }

        $id = (int) ($request['id'] ?? 0);
        $saved = $id > 0
            ? $this->superLeader->update($id, $request)
            : $this->superLeader->create($request);

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'Super leader updated successfully.' : 'Super leader created successfully.')
                : 'Unable to save super leader.',
        ];
    }

    public function destroy(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid super leader ID.'];
        }

        if ($this->superLeader->teamLeaderCount($id) > 0) {
            return ['success' => false, 'message' => 'This super leader has team leaders and cannot be deleted.'];
        }

        $deleted = $this->superLeader->delete($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'Super leader deleted successfully.' : 'Unable to delete super leader.',
        ];
    }
}

