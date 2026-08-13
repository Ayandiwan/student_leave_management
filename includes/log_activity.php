<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (is_logged_in() && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = sanitize($_POST['action']);
    $userId = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    
    log_activity($pdo, $userId, $role, 'Theme Change', $action);
    echo json_encode(['status' => 'success']);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error']);
?>
