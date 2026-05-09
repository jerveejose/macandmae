<?php
require_once __DIR__ . '/config/auth.php';

AuthService::requireLogin();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$pageScripts = '<script src="' . BASE_URL . '/assets/js/dashboard.js"></script>';

require_once __DIR__ . '/models/Dashboard.php';

$stats = [
    'total_residences' => 0,
    'total_precincts' => 0,
    'total_super_leaders' => 0,
    'total_team_leaders' => 0,
    'total_users' => 0,
    'total_roles' => 0,
];
$allResidences = [];
$residencesByPrecinct = [];
$residencesBySuperLeader = [];
$residencesByTeamLeader = [];
$dashboardError = null;

try {
    $dashboard = new Dashboard();
    $createdBy = AuthService::isEncoder() ? AuthService::id() : null;
    $stats = $dashboard->summary($createdBy);
    $allResidences = $dashboard->residences($createdBy);
    $residencesByPrecinct = $dashboard->groupResidences($allResidences, 'precinct_id', 'precinct_number', 'No Precinct');
    $residencesBySuperLeader = $dashboard->groupResidences($allResidences, 'super_leader_id', 'super_leader_name', 'No Super Leader');
    $residencesByTeamLeader = $dashboard->groupResidences($allResidences, 'team_leader_id', 'leader_name', 'No Team Leader');
} catch (Throwable $exception) {
    $dashboardError = $exception->getMessage();
}

function residentName(array $residence): string
{
    return trim($residence['last_name'] . ', ' . $residence['first_name'] . ' ' . ($residence['middle_name'] ?? ''));
}

function renderResidenceRows(array $residences): void
{
    if (!$residences) {
        echo '<tr><td colspan="7" class="text-center text-muted py-4">No residence records found.</td></tr>';
        return;
    }

    foreach ($residences as $residence) {
        ?>
        <tr>
            <td>
                <span class="table-name"><?= htmlspecialchars(residentName($residence)) ?></span>
                <span class="table-subtext"><?= htmlspecialchars($residence['address'] ?? '-') ?></span>
            </td>
            <td><?= htmlspecialchars($residence['precinct_number'] ?? '-') ?></td>
            <td><?= htmlspecialchars($residence['super_leader_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($residence['leader_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($residence['contact_number'] ?: '-') ?></td>
            <td><span class="badge text-bg-info"><?= htmlspecialchars($residence['remarks'] ?? '-') ?></span></td>
            <td><?= htmlspecialchars($residence['created_by_username'] ?? '-') ?></td>
        </tr>
        <?php
    }
}

function renderResidenceTable(array $residences, string $extraClass = ''): void
{
    ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle dashboard-residence-table <?= htmlspecialchars($extraClass) ?>">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Precinct</th>
                    <th>Super Leader</th>
                    <th>Team Leader</th>
                    <th>Contact</th>
                    <th>Remarks</th>
                    <th>Created By</th>
                </tr>
            </thead>
            <tbody>
                <?php renderResidenceRows($residences); ?>
            </tbody>
        </table>
    </div>
    <?php
}

function dashboardReportUrl(string $type, string $format, ?string $value = null): string
{
    $params = [
        'type' => $type,
        'format' => $format,
    ];

    if ($value !== null) {
        $params['value'] = $value;
    }

    return BASE_URL . '/ajax/dashboard_report.php?' . http_build_query($params);
}

function renderReportDropdown(string $type, ?string $value = null): void
{
    ?>
    <div class="dropdown dashboard-report-menu">
        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            Report
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <a class="dropdown-item" href="<?= htmlspecialchars(dashboardReportUrl($type, 'excel', $value)) ?>">
                    Excel file
                </a>
            </li>
            <li>
                <a class="dropdown-item" href="<?= htmlspecialchars(dashboardReportUrl($type, 'pdf', $value)) ?>">
                    PDF file
                </a>
            </li>
        </ul>
    </div>
    <?php
}

function renderGroupedResidences(array $groups, string $selectId, string $label, string $placeholder, string $reportType): void
{
    if (!$groups) {
        echo '<div class="text-center text-muted py-4">No residence records found.</div>';
        return;
    }

    ?>
    <div class="dashboard-filter">
        <label class="form-label" for="<?= htmlspecialchars($selectId) ?>"><?= htmlspecialchars($label) ?></label>
        <select class="form-select dashboard-group-select" id="<?= htmlspecialchars($selectId) ?>" data-target="<?= htmlspecialchars($selectId) ?>-results">
            <option value=""><?= htmlspecialchars($placeholder) ?></option>
            <?php $index = 0; ?>
            <?php foreach ($groups as $group): ?>
                <?php $index++; ?>
                <option value="<?= htmlspecialchars((string) $index) ?>">
                    <?= htmlspecialchars($group['label']) ?> (<?= number_format(count($group['rows'])) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="dashboard-selected-results" id="<?= htmlspecialchars($selectId) ?>-results">
        <div class="dashboard-empty-state">
            Select an option to show residence records.
        </div>

        <?php $index = 0; ?>
        <?php foreach ($groups as $group): ?>
            <?php $index++; ?>
            <div class="dashboard-result-panel d-none" data-group="<?= htmlspecialchars((string) $index) ?>">
                <div class="dashboard-result-heading">
                    <div>
                        <h3><?= htmlspecialchars($group['label']) ?></h3>
                        <p><?= number_format(count($group['rows'])) ?> residence record<?= count($group['rows']) === 1 ? '' : 's' ?></p>
                    </div>
                    <?php renderReportDropdown($reportType, (string) $group['value']); ?>
                </div>
                <?php renderResidenceTable($group['rows'], 'dashboard-group-table'); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

require_once __DIR__ . '/layouts/header.php';
?>

<?php if ($dashboardError): ?>
    <div class="alert alert-warning">
        Database connection issue: <?= htmlspecialchars($dashboardError) ?>
    </div>
<?php endif; ?>

<section class="metric-grid dashboard-choice-grid">
    <article class="metric-card">
        <span>Total Residences</span>
        <strong><?= number_format($stats['total_residences']) ?></strong>
    </article>
    <article class="metric-card">
        <span>Precincts</span>
        <strong><?= number_format($stats['total_precincts']) ?></strong>
    </article>
    <article class="metric-card">
        <span>Super Leaders</span>
        <strong><?= number_format($stats['total_super_leaders']) ?></strong>
    </article>
    <article class="metric-card">
        <span>Team Leaders</span>
        <strong><?= number_format($stats['total_team_leaders']) ?></strong>
    </article>
</section>

<section class="content-panel">
    <div class="panel-header">
        <div>
            <h2>Residence Dashboard</h2>
            <p>Choose how to view residence records.</p>
        </div>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/pages/residences.php">Manage Residences</a>
    </div>

    <ul class="nav nav-pills dashboard-tabs" id="dashboardResidenceTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="total-tab" data-bs-toggle="tab" data-bs-target="#total-panel" type="button" role="tab">
                Total Residences
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="precinct-tab" data-bs-toggle="tab" data-bs-target="#precinct-panel" type="button" role="tab">
                Residences per Precinct
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="super-leader-tab" data-bs-toggle="tab" data-bs-target="#super-leader-panel" type="button" role="tab">
                Super Leaders
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="team-leader-tab" data-bs-toggle="tab" data-bs-target="#team-leader-panel" type="button" role="tab">
                Team Leaders
            </button>
        </li>
    </ul>

    <div class="tab-content dashboard-tab-content" id="dashboardResidenceTabContent">
        <div class="tab-pane fade show active" id="total-panel" role="tabpanel" aria-labelledby="total-tab" tabindex="0">
            <div class="dashboard-result-heading">
                <div>
                    <h3>Total Residences</h3>
                    <p><?= number_format(count($allResidences)) ?> residence record<?= count($allResidences) === 1 ? '' : 's' ?></p>
                </div>
                <?php renderReportDropdown('total'); ?>
            </div>
            <?php renderResidenceTable($allResidences, 'dashboard-total-table'); ?>
        </div>

        <div class="tab-pane fade" id="precinct-panel" role="tabpanel" aria-labelledby="precinct-tab" tabindex="0">
            <?php renderGroupedResidences($residencesByPrecinct, 'precinctResidenceSelect', 'Choose Precinct', 'Select precinct', 'precinct'); ?>
        </div>

        <div class="tab-pane fade" id="super-leader-panel" role="tabpanel" aria-labelledby="super-leader-tab" tabindex="0">
            <?php renderGroupedResidences($residencesBySuperLeader, 'superLeaderResidenceSelect', 'Choose Super Leader', 'Select super leader', 'super_leader'); ?>
        </div>

        <div class="tab-pane fade" id="team-leader-panel" role="tabpanel" aria-labelledby="team-leader-tab" tabindex="0">
            <?php renderGroupedResidences($residencesByTeamLeader, 'teamLeaderResidenceSelect', 'Choose Team Leader', 'Select team leader', 'team_leader'); ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>
