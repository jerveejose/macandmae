<?php
require_once __DIR__ . '/../config/auth.php';

$pageTitle = 'Residences';
$activePage = 'residences';
$pageScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script src="' . BASE_URL . '/assets/js/residences.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Residence Records</h2>
            <p>Manage names, precinct assignments, leaders, and remarks.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addResidenceBtn">
            Add Residence
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="residencesTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Precinct</th>
                    <th>Team Leader</th>
                    <th>Remarks</th>
                    <th>Created By</th>
                    <?php if (AuthService::isAdmin()): ?>
                        <th class="text-end">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="residenceModal" tabindex="-1" aria-labelledby="residenceModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" id="residenceForm">
            <div class="modal-header">
                <h5 class="modal-title" id="residenceModalTitle">Add Residence</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="residenceId">
                <input type="hidden" name="action" value="save">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="lastName">Last Name</label>
                        <input type="text" class="form-control" id="lastName" name="last_name" required maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="firstName">First Name</label>
                        <input type="text" class="form-control" id="firstName" name="first_name" required maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="middleName">Middle Name</label>
                        <input type="text" class="form-control" id="middleName" name="middle_name" maxlength="255">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="birthday">Birthday</label>
                        <input type="date" class="form-control" id="birthday" name="birthday">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="contactNumber">Contact Number</label>
                        <input type="text" class="form-control" id="contactNumber" name="contact_number" maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="remarks">Remarks</label>
                        <input type="text" class="form-control" id="remarks" name="remarks" required maxlength="255">
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="address">Address</label>
                        <textarea class="form-control" id="address" name="address" required maxlength="255" rows="2"></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="precinctNumberId">Precinct</label>
                        <select class="form-select" id="precinctNumberId" name="precinct_number_id" required>
                            <option value="">Loading...</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="leaderId">Team Leader</label>
                        <select class="form-select" id="leaderId" name="leader_id" required>
                            <option value="">Loading...</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveResidenceBtn">Save Residence</button>
            </div>
        </form>
    </div>
</div>

<?php if (AuthService::isAdmin()): ?>
    <div class="modal fade" id="residenceQrModal" tabindex="-1" aria-labelledby="residenceQrModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="residenceQrModalTitle">Residence QR Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="residence-qr-card" id="residenceQrPrintArea">
                        <div>
                            <h6 id="residenceQrName">Resident Name</h6>
                            <p id="residenceQrMeta">Residence record</p>
                        </div>
                        <div class="residence-qr-box" id="residenceQrBox"></div>
                        <a href="#" target="_blank" rel="noopener" id="residenceQrLink"></a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="copyResidenceQrLinkBtn">Copy Link</button>
                    <button type="button" class="btn btn-primary" id="printResidenceQrBtn">Print QR</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="residenceHistoryModal" tabindex="-1" aria-labelledby="residenceHistoryModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="residenceHistoryModalTitle">Residence History</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="residenceHistoryBody">
                    <div class="text-center text-muted py-4">Loading history...</div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
