<?php

require_once __DIR__ . '/../models/Role.php';

class RoleController
{
    private Role $role;

    public function __construct()
    {
        $this->role = new Role();
    }

    public function list(): array
    {
        return ['success' => true, 'data' => $this->role->all()];
    }

    public function show(array $request): array
    {
        $record = $this->role->find((int) ($request['id'] ?? 0));

        return $record
            ? ['success' => true, 'data' => $record]
            : ['success' => false, 'message' => 'Role not found.'];
    }

    public function save(array $request): array
    {
        if (trim((string) ($request['role'] ?? '')) === '') {
            return ['success' => false, 'message' => 'Role name is required.'];
        }

        $id = (int) ($request['id'] ?? 0);
        $saved = $id > 0
            ? $this->role->update($id, $request)
            : $this->role->create($request);

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'Role updated successfully.' : 'Role created successfully.')
                : 'Unable to save role.',
        ];
    }

    public function destroy(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid role ID.'];
        }

        if ($this->role->userCount($id) > 0) {
            return ['success' => false, 'message' => 'This role is used by users and cannot be deleted.'];
        }

        $deleted = $this->role->delete($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'Role deleted successfully.' : 'Unable to delete role.',
        ];
    }
}

