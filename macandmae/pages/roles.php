<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireAdmin();

$pageTitle = 'Roles';
$activePage = 'roles';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/roles.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Role Records</h2>
            <p>Manage available user roles.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addRoleBtn">Add Role</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="rolesTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Role</th>
                    <th>Users</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="roleForm">
            <div class="modal-header">
                <h5 class="modal-title" id="roleModalTitle">Add Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="roleRecordId">
                <input type="hidden" name="action" value="save">

                <label class="form-label" for="roleName">Role</label>
                <input type="text" class="form-control" id="roleName" name="role" required maxlength="255">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveRoleBtn">Save Role</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
