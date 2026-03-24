<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

require_once dirname(__DIR__) . '/config.php';

try {
    $pdo = db();
    
    $stmt = $pdo->query("
        SELECT 
            id, asset_code, asset_name, category, brand, model, serial_number,
            purchase_date, purchase_cost, current_value, location, status, 
            condition_rating, warranty_expiry, depreciation_method, useful_life_years,
            next_maintenance, assigned_to, notes, description, created_at
        FROM assets 
        ORDER BY created_at DESC
    ");
    
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($assets);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>