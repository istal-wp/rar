<?php
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode([]);
    exit();
}

require_once dirname(__DIR__) . '/config.php';

try {
    $pdo = db();
    $stmt = $pdo->query("
        SELECT 
            id,
            asset_code,
            asset_name,
            category,
            purchase_cost,
            current_value,
            depreciation_method,
            useful_life_years,
            purchase_date,
            TIMESTAMPDIFF(YEAR, purchase_date, CURDATE()) as age_years,
            useful_life_years - TIMESTAMPDIFF(YEAR, purchase_date, CURDATE()) as remaining_life
        FROM assets 
        WHERE status IN ('active', 'maintenance')
        AND purchase_cost > 0
        ORDER BY purchase_date DESC
    ");
    
    $depreciation = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($depreciation);
    
} catch(PDOException $e) {
    echo json_encode([]);
}
?>