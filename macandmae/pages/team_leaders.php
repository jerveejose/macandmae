<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireAdmin();

$pageTitle = 'Team Leaders';
$activePage = 'team_leaders';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/team_leaders.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Team Leader Records</h2>
            <p>Manage team leaders and their assigned super leaders.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addTeamLeaderBtn">Add Team Leader</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="teamLeadersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Team Leader</th>
                    <th>Super Leader</th>
                    <th>Residence Records</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="teamLeaderModal" tabindex="-1" aria-labelledby="teamLeaderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="teamLeaderForm">
            <div class="modal-header">
                <h5 class="modal-title" id="teamLeaderModalTitle">Add Team Leader</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="teamLeaderId">
                <input type="hidden" name="action" value="save">

                <div class="mb-3">
                    <label class="form-label" for="leaderName">Team Leader Name</label>
                    <input type="text" class="form-control" id="leaderName" name="leader_name" required maxlength="255">
                </div>

                <label class="form-label" for="superLeaderId">Super Leader</label>
                <select class="form-select" id="superLeaderId" name="super_leader_id" required>
                    <option value="">Loading...</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveTeamLeaderBtn">Save Team Leader</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
