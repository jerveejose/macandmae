<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireAdmin();

$pageTitle = 'Precincts';
$activePage = 'precincts';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/precincts.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Precinct Records</h2>
            <p>Manage precinct numbers used by residence records.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addPrecinctBtn">Add Precinct</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="precinctsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Precinct Number</th>
                    <th>Residence Records</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="precinctModal" tabindex="-1" aria-labelledby="precinctModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="precinctForm">
            <div class="modal-header">
                <h5 class="modal-title" id="precinctModalTitle">Add Precinct</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="precinctId">
                <input type="hidden" name="action" value="save">

                <label class="form-label" for="precinctNumber">Precinct Number</label>
                <input type="text" class="form-control" id="precinctNumber" name="precinct_number" required maxlength="255">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="savePrecinctBtn">Save Precinct</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
