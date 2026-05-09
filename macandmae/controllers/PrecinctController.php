<?php

require_once __DIR__ . '/../models/Precinct.php';

class PrecinctController
{
    private Precinct $precinct;

    public function __construct()
    {
        $this->precinct = new Precinct();
    }

    public function list(): array
    {
        return ['success' => true, 'data' => $this->precinct->all()];
    }

    public function show(array $request): array
    {
        $record = $this->precinct->find((int) ($request['id'] ?? 0));

        return $record
            ? ['success' => true, 'data' => $record]
            : ['success' => false, 'message' => 'Precinct not found.'];
    }

    public function save(array $request): array
    {
        if (trim((string) ($request['precinct_number'] ?? '')) === '') {
            return ['success' => false, 'message' => 'Precinct number is required.'];
        }

        $id = (int) ($request['id'] ?? 0);
        $saved = $id > 0
            ? $this->precinct->update($id, $request)
            : $this->precinct->create($request);

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'Precinct updated successfully.' : 'Precinct created successfully.')
                : 'Unable to save precinct.',
        ];
    }

    public function destroy(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid precinct ID.'];
        }

        if ($this->precinct->residenceCount($id) > 0) {
            return ['success' => false, 'message' => 'This precinct is used by residence records and cannot be deleted.'];
        }

        $deleted = $this->precinct->delete($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'Precinct deleted successfully.' : 'Unable to delete precinct.',
        ];
    }
}

