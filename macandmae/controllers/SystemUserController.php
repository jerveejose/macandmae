<?php

require_once __DIR__ . '/../models/SystemUser.php';

class SystemUserController
{
    private SystemUser $user;

    public function __construct()
    {
        $this->user = new SystemUser();
    }

    public function list(): array
    {
        return ['success' => true, 'data' => $this->user->all()];
    }

    public function options(): array
    {
        return [
            'success' => true,
            'data' => [
                'roles' => $this->user->roleOptions(),
            ],
        ];
    }

    public function show(array $request): array
    {
        $record = $this->user->find((int) ($request['id'] ?? 0));

        return $record
            ? ['success' => true, 'data' => $record]
            : ['success' => false, 'message' => 'User not found.'];
    }

    public function save(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);
        $errors = $this->validate($request, $id);

        if ($errors) {
            return [
                'success' => false,
                'message' => reset($errors),
                'errors' => $errors,
            ];
        }

        $saved = $id > 0
            ? $this->user->update($id, $request)
            : $this->user->create($request);

        return [
            'success' => $saved,
            'message' => $saved
                ? ($id > 0 ? 'User updated successfully.' : 'User created successfully.')
                : 'Unable to save user.',
        ];
    }

    public function destroy(array $request): array
    {
        $id = (int) ($request['id'] ?? 0);

        if ($id <= 0) {
            return ['success' => false, 'message' => 'Invalid user ID.'];
        }

        if ($this->user->residenceCount($id) > 0) {
            return ['success' => false, 'message' => 'This user is used by residence records and cannot be deleted.'];
        }

        $deleted = $this->user->delete($id);

        return [
            'success' => $deleted,
            'message' => $deleted ? 'User deleted successfully.' : 'Unable to delete user.',
        ];
    }

    private function validate(array $request, int $id): array
    {
        $errors = [];
        $password = (string) ($request['password'] ?? '');

        if (trim((string) ($request['username'] ?? '')) === '') {
            $errors['username'] = 'Username is required.';
        }

        if ((int) ($request['role_id'] ?? 0) <= 0) {
            $errors['role_id'] = 'Role is required.';
        }

        if ($id <= 0 && $password === '') {
            $errors['password'] = 'Password is required for new users.';
        }

        if ($password !== '' && strlen($password) < 4) {
            $errors['password'] = 'Password must be at least 4 characters.';
        }

        return $errors;
    }
}

