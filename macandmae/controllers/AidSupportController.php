<?php

require_once __DIR__ . '/../models/AidSupport.php';
require_once __DIR__ . '/../config/auth.php';

class AidSupportController
{
    private AidSupport $aidSupport;

    public function __construct()
    {
        $this->aidSupport = new AidSupport();
    }

    public function list(): array
    {
        return [
            'success' => true,
            'data' => $this->aidSupport->all(),
        ];
    }

    public function show(array $request): array
    {
        $record = $this->aidSupport->find((int) ($request['id'] ?? 0));

        return $record
            ? ['success' => true, 'data' => $record]
            : ['success' => false, 'message' => 'Aid support record not found.'];
    }

    public function save(array $request): array
    {
        $error = $this->validate($request);

        if ($error !== '') {
            return ['success' => false, 'message' => $error];
        }

        $id = (int) ($request['id'] ?? 0);
        $request['created_by'] = AuthService::id();
        $saved = $id > 0
            ? $this->aidSupport->update($id, $request)
            : $this->aidSupport->create($request) > 0;

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'Aid support updated successfully.' : 'Aid support created successfully.')
                : 'Unable to save aid support.',
        ];
    }

    public function destroy(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid aid support ID.'];
        }

        $deleted = $this->aidSupport->delete($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'Aid support deleted successfully.' : 'Unable to delete aid support.',
        ];
    }

    public function recipients(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);
        $record = $this->aidSupport->find($id);

        if (!$record) {
            return ['success' => false, 'message' => 'Aid support record not found.'];
        }

        return [
            'success' => true,
            'data' => [
                'aid_support' => $record,
                'residences' => $this->aidSupport->recipients($id),
            ],
        ];
    }

    public function saveRecipients(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid aid support ID.'];
        }

        $receivedIds = $request['received_residences'] ?? [];
        $saved = $this->aidSupport->syncRecipients($id, (array) $receivedIds, AuthService::id());

        return [
            'success' => $saved,
            'message' => $saved ? 'Aid support recipients updated successfully.' : 'Unable to update recipients.',
        ];
    }

    private function validate(array $request): string
    {
        if (trim((string) ($request['aid_name'] ?? '')) === '') {
            return 'Aid support name is required.';
        }

        return '';
    }
}
