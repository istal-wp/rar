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
    
    $pdo->exec("
        UPDATE maintenance_schedule 
        SET status = 'overdue' 
        WHERE status = 'scheduled' 
        AND scheduled_date < CURDATE()
    ");
    
    $stmt = $pdo->query("
        SELECT 
            ms.id, ms.asset_id, ms.maintenance_title, ms.maintenance_type,
            ms.description, ms.scheduled_date, ms.priority, ms.status,
            ms.estimated_cost, ms.actual_cost, ms.assigned_technician,
            ms.parts_used, ms.work_performed, ms.completed_date,
            ms.next_maintenance_date, ms.notes,
            a.asset_name, a.asset_code
        FROM maintenance_schedule ms
        LEFT JOIN assets a ON ms.asset_id = a.id
        ORDER BY 
            CASE ms.status
                WHEN 'overdue' THEN 1
                WHEN 'in_progress' THEN 2
                WHEN 'scheduled' THEN 3
                WHEN 'completed' THEN 4
                ELSE 5
            END,
            ms.scheduled_date ASC
    ");
    
    $maintenance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($maintenance);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>