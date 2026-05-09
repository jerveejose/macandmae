<?php

header('Content-Type: application/json');

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../controllers/ResidenceController.php';

AuthService::requireLoginJson();

$controller = new ResidenceController();
$action = $_POST['action'] ?? $_GET['action'] ?? 'list';

try {
    switch ($action) {
        case 'list':
            $response = $controller->list();
            break;

        case 'options':
            $response = $controller->options();
            break;

        case 'get':
            $response = $controller->show($_GET + $_POST);
            break;

        case 'history':
            $response = $controller->history($_GET + $_POST);
            break;

        case 'save':
            $response = $controller->save($_POST);
            break;

        case 'delete':
            $response = $controller->destroy($_POST);
            break;

        default:
            http_response_code(400);
            $response = [
                'success' => false,
                'message' => 'Invalid action.',
            ];
    }
} catch (Throwable $exception) {
    http_response_code(500);
    $response = [
        'success' => false,
        'message' => 'Server error: ' . $exception->getMessage(),
    ];
}

echo json_encode($response);
