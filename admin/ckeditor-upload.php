<?php
/**
 * CKEditor 5 Simple Upload Adapter Endpoint
 */
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => ['message' => 'Unauthorized.']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    http_response_code(403);
    echo json_encode(['error' => ['message' => 'Invalid CSRF token.']]);
    exit;
}

if (empty($_FILES['upload'])) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => 'No file received.']]);
    exit;
}

$res = handleImageUpload($_FILES['upload'], 'ckeditor');
if (!$res['success']) {
    http_response_code(400);
    echo json_encode(['error' => ['message' => $res['error']]]);
    exit;
}

echo json_encode([
    'url' => BASE_URL . '/' . $res['path']
]);
