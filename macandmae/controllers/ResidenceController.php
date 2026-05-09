<?php

require_once __DIR__ . '/../models/Residence.php';
require_once __DIR__ . '/../config/auth.php';

class ResidenceController
{
    private Residence $residence;

    public function __construct()
    {
        $this->residence = new Residence();
    }

    public function list(): array
    {
        $createdBy = AuthService::isEncoder() ? AuthService::id() : null;

        return [
            'success' => true,
            'data' => $this->residence->all($createdBy),
        ];
    }

    public function options(): array
    {
        return [
            'success' => true,
            'data' => [
                'precincts' => $this->residence->precinctOptions(),
                'leaders' => $this->residence->leaderOptions(),
            ],
        ];
    }

    public function show(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);
        $createdBy = AuthService::isEncoder() ? AuthService::id() : null;
        $record = $this->residence->find($id, $createdBy);

        if (!$record) {
            return [
                'success' => false,
                'message' => 'Residence record not found.',
            ];
        }

        return [
            'success' => true,
            'data' => $record,
        ];
    }

    public function history(array $request): array
    {
        if (!AuthService::isAdmin()) {
            return [
                'success' => false,
                'message' => 'Only admin accounts can view residence history.',
            ];
        }

        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid residence ID.',
            ];
        }

        $record = $this->residence->snapshot($id);

        if (!$record) {
            return [
                'success' => false,
                'message' => 'Residence record not found.',
            ];
        }

        return [
            'success' => true,
            'data' => [
                'residence' => $record,
                'history' => $this->residence->history($id),
                'aid_support' => $this->residence->receivedAidSupport($id),
            ],
        ];
    }

    public function save(array $request): array
    {
        $errors = $this->validate($request);

        if ($errors) {
            return [
                'success' => false,
                'message' => reset($errors),
                'errors' => $errors,
            ];
        }

        $id = (int) ($request['id'] ?? 0);

        if (AuthService::isEncoder() && $id > 0) {
            return [
                'success' => false,
                'message' => 'Encoder accounts can only add residence records.',
            ];
        }

        $duplicateResponse = $this->duplicateValidation($request, $id);

        if ($duplicateResponse) {
            return $duplicateResponse;
        }

        $request['created_by'] = AuthService::id();

        if ($id > 0) {
            $oldRecord = $this->residence->snapshot($id);

            if (!$oldRecord) {
                return [
                    'success' => false,
                    'message' => 'Residence record not found.',
                ];
            }

            $saved = $this->residence->update($id, $request);

            if ($saved) {
                $this->residence->logHistory($id, 'updated', $oldRecord, $this->residence->snapshot($id), AuthService::id());
            }
        } else {
            $createdId = $this->residence->create($request);
            $saved = $createdId > 0;

            if ($saved) {
                $this->residence->logHistory($createdId, 'created', null, $this->residence->snapshot($createdId), AuthService::id());
            }
        }

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'Residence record updated successfully.' : 'Residence record created successfully.')
                : 'Unable to save residence record.',
        ];
    }

    public function destroy(array $request): array
    {
        if (AuthService::isEncoder()) {
            return [
                'success' => false,
                'message' => 'Encoder accounts cannot delete residence records.',
            ];
        }

        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid residence ID.',
            ];
        }

        $oldRecord = $this->residence->snapshot($id);

        if (!$oldRecord) {
            return [
                'success' => false,
                'message' => 'Residence record not found.',
            ];
        }

        $deleted = $this->residence->delete($id);

        if ($deleted) {
            $this->residence->logHistory($id, 'deleted', $oldRecord, null, AuthService::id());
        }

        return [
            'success' => $deleted,
            'message' => $deleted ? 'Residence record deleted successfully.' : 'Unable to delete residence record.',
        ];
    }

    private function validate(array $request): array
    {
        $errors = [];

        if (trim((string) ($request['last_name'] ?? '')) === '') {
            $errors['last_name'] = 'Last name is required.';
        }

        if (trim((string) ($request['first_name'] ?? '')) === '') {
            $errors['first_name'] = 'First name is required.';
        }

        if (trim((string) ($request['address'] ?? '')) === '') {
            $errors['address'] = 'Address is required.';
        }

        if ((int) ($request['precinct_number_id'] ?? 0) <= 0) {
            $errors['precinct_number_id'] = 'Precinct is required.';
        }

        if (trim((string) ($request['remarks'] ?? '')) === '') {
            $errors['remarks'] = 'Remarks is required.';
        }

        if ((int) ($request['leader_id'] ?? 0) <= 0) {
            $errors['leader_id'] = 'Team leader is required.';
        }

        return $errors;
    }

    private function duplicateValidation(array $request, int $id): ?array
    {
        $exactDuplicates = $this->residence->exactDuplicate($request, $id);

        if ($exactDuplicates) {
            return [
                'success' => false,
                'code' => 'exact_duplicate',
                'message' => 'You cannot add this residence because the same last name, first name, and middle name already exists.',
                'duplicates' => $exactDuplicates,
            ];
        }

        if ($id > 0 || (string) ($request['confirm_duplicate'] ?? '') === '1') {
            return null;
        }

        $possibleDuplicates = $this->residence->possibleNameDuplicates($request, $id);

        if (!$possibleDuplicates) {
            return null;
        }

        return [
            'success' => false,
            'code' => 'possible_duplicate',
            'message' => 'A residence with the same last name and first name already exists. Review the existing record before adding this one.',
            'requires_confirmation' => true,
            'duplicates' => $possibleDuplicates,
        ];
    }
}
