<?php
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true || $_SESSION['user_role'] !== 'staff') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

require_once dirname(__DIR__) . '/config.php';

try {
    $pdo = db();
    if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
        echo json_encode(['success' => false, 'error' => 'Invalid ID parameter']);
        exit();
    }
    
    $requirementId = intval($_GET['id']);
    
    $stmt = $pdo->prepare("SELECT * FROM compliance_requirements WHERE id = ?");
    $stmt->execute([$requirementId]);
    $requirement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$requirement) {
        echo json_encode(['success' => false, 'error' => 'Compliance requirement not found']);
        exit();
    }
    
    echo json_encode([
        'success' => true,
        'requirement' => $requirement
    ]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>