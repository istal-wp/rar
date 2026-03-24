<?php
/**
 * api/notifications.php
 * AJAX endpoint: mark one or all notifications read for current user.
 * POST ?action=mark_one&id=N  or  POST ?action=mark_all
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/notifications.php';

header('Content-Type: application/json');

if (empty($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'mark_one':
            $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
            if ($id > 0) mark_notifications_read([$id]);
            echo json_encode(['success' => true]);
            break;

        case 'mark_all':
            mark_all_notifications_read();
            echo json_encode(['success' => true, 'message' => 'All notifications marked as read']);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
} catch (Throwable $e) {
    error_log('notifications API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
