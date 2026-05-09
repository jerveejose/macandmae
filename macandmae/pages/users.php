<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireAdmin();

$pageTitle = 'Users';
$activePage = 'users';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/users.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>User Records</h2>
            <p>Manage system users and roles. Passwords are never displayed.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addUserBtn">Add User</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="usersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="userForm">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalTitle">Add User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="userId">
                <input type="hidden" name="action" value="save">

                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required maxlength="255" autocomplete="off">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="4" autocomplete="new-password">
                    <div class="form-text">Leave blank when editing to keep the current password.</div>
                </div>

                <label class="form-label" for="roleId">Role</label>
                <select class="form-select" id="roleId" name="role_id" required>
                    <option value="">Loading...</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveUserBtn">Save User</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
