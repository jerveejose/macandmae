<?php

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/models/Residence.php';

$token = trim((string) ($_GET['token'] ?? ''));
$residence = null;
$error = '';

if (!preg_match('/^[a-f0-9]{32}$/i', $token)) {
    $error = 'Invalid residence QR code.';
} else {
    try {
        $residenceModel = new Residence();
        $residence = $residenceModel->findByQrToken(strtolower($token));

        if (!$residence) {
            $error = 'Residence QR code was not found.';
        }
    } catch (Throwable $exception) {
        $error = 'Unable to verify residence QR code.';
    }
}

function verifyValue(?string $value): string
{
    $value = trim((string) $value);

    return $value !== '' ? $value : '-';
}

function verifyName(array $residence): string
{
    return trim(($residence['last_name'] ?? '') . ', ' . ($residence['first_name'] ?? '') . ' ' . ($residence['middle_name'] ?? ''));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Residence QR Verification | <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-panel">
            <div class="brand login-brand">
                <div class="brand-mark">M</div>
                <div>
                    <strong><?= APP_NAME ?></strong>
                    <span>Residence QR Verification</span>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-warning mb-0"><?= htmlspecialchars($error) ?></div>
            <?php else: ?>
                <div class="alert alert-success">Valid residence QR code.</div>
                <h1 class="mb-3"><?= htmlspecialchars(verifyName($residence)) ?></h1>

                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr>
                                <th scope="row">Residence ID</th>
                                <td><?= (int) $residence['id'] ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Precinct</th>
                                <td><?= htmlspecialchars(verifyValue($residence['precinct_number'] ?? '')) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Team Leader</th>
                                <td><?= htmlspecialchars(verifyValue($residence['leader_name'] ?? '')) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Super Leader</th>
                                <td><?= htmlspecialchars(verifyValue($residence['super_leader_name'] ?? '')) ?></td>
                            </tr>
                            <tr>
                                <th scope="row">Remarks</th>
                                <td><?= htmlspecialchars(verifyValue($residence['remarks'] ?? '')) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
