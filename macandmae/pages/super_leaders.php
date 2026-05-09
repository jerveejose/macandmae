<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireAdmin();

$pageTitle = 'Super Leaders';
$activePage = 'super_leaders';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/super_leaders.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Super Leader Records</h2>
            <p>Manage super leaders assigned to team leaders.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addSuperLeaderBtn">Add Super Leader</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="superLeadersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Team Leaders</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="superLeaderModal" tabindex="-1" aria-labelledby="superLeaderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="superLeaderForm">
            <div class="modal-header">
                <h5 class="modal-title" id="superLeaderModalTitle">Add Super Leader</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="superLeaderId">
                <input type="hidden" name="action" value="save">

                <label class="form-label" for="superLeaderName">Name</label>
                <input type="text" class="form-control" id="superLeaderName" name="name" required maxlength="255">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveSuperLeaderBtn">Save Super Leader</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
