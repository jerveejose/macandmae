<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/AidSupportController.php';

AuthService::requireAdminJson();

$controller = new AidSupportController();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            $response = $controller->list();
            break;

        case 'get':
            $response = $controller->show($_GET + $_POST);
            break;

        case 'save':
            $response = $controller->save($_POST);
            break;

        case 'delete':
            $response = $controller->destroy($_POST);
            break;

        case 'recipients':
            $response = $controller->recipients($_GET + $_POST);
            break;

        case 'save_recipients':
            $response = $controller->saveRecipients($_POST);
            break;

        default:
            http_response_code(400);
            $response = ['success' => false, 'message' => 'Invalid action.'];
    }
} catch (Throwable $exception) {
    http_response_code(500);
    $response = ['success' => false, 'message' => 'Server error: ' . $exception->getMessage()];
}

echo json_encode($response);

