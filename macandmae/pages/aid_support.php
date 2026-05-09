<?php
require_once __DIR__ . '/../config/auth.php';

AuthService::requireAdmin();

$pageTitle = 'Aid Support';
$activePage = 'aid_support';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/aid_support.js"></script>';

require_once __DIR__ . '/../layouts/header.php';
?>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Aid Support Records</h2>
            <p>Create aid support items and track resident receiving status.</p>
        </div>
        <button type="button" class="btn btn-primary" id="addAidSupportBtn">Add Aid Support</button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle w-100" id="aidSupportTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Aid Support</th>
                    <th>Description</th>
                    <th>Total Residents</th>
                    <th>Received</th>
                    <th>Not Received</th>
                    <th>Created By</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</section>

<div class="modal fade" id="aidSupportModal" tabindex="-1" aria-labelledby="aidSupportModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="aidSupportForm">
            <div class="modal-header">
                <h5 class="modal-title" id="aidSupportModalTitle">Add Aid Support</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="aidSupportId">
                <input type="hidden" name="action" value="save">

                <div class="mb-3">
                    <label class="form-label" for="aidName">Aid Support</label>
                    <input type="text" class="form-control" id="aidName" name="aid_name" required maxlength="255" placeholder="Example: 700 Cash">
                </div>

                <label class="form-label" for="aidDescription">Description</label>
                <textarea class="form-control" id="aidDescription" name="description" rows="3" placeholder="Example: 1 Sack of Rice"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveAidSupportBtn">Save Aid Support</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="aidRecipientsModal" tabindex="-1" aria-labelledby="aidRecipientsModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form class="modal-content" id="aidRecipientsForm">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="aidRecipientsModalTitle">Aid Support Recipients</h5>
                    <p class="modal-subtitle mb-0" id="aidRecipientsModalSubtitle"></p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="recipientAidSupportId">
                <input type="hidden" name="action" value="save_recipients">

                <div class="recipient-summary">
                    <button type="button" class="btn btn-sm btn-primary recipient-filter active" data-recipient-filter="all" id="recipientViewAllCount">
                        View All: 0
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success recipient-filter" data-recipient-filter="received" id="recipientReceivedCount">
                        Received: 0
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning recipient-filter" data-recipient-filter="not_received" id="recipientNotReceivedCount">
                        Not Received: 0
                    </button>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="aidRecipientsTable">
                        <thead>
                            <tr>
                                <th>Received</th>
                                <th>Name</th>
                                <th>Precinct</th>
                                <th>Team Leader</th>
                                <th>Status</th>
                                <th>Received Date</th>
                                <th>Checked By</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveRecipientsBtn">Save Recipients</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
