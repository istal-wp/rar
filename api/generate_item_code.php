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
    $year  = date('Y');
    $month = date('m');
    $pattern = "INV-$year-$month-%";

    $stmt = $pdo->prepare("SELECT item_code FROM inventory_items WHERE item_code LIKE ? ORDER BY item_code DESC LIMIT 1");
    $stmt->execute([$pattern]);
    $last = $stmt->fetch(PDO::FETCH_ASSOC);

    $seq = 1;
    if ($last) {
        $parts = explode('-', $last['item_code']);
        $seq = (isset($parts[3]) ? intval($parts[3]) : 0) + 1;
    }

    echo json_encode([
        'success'   => true,
        'item_code' => sprintf("INV-%s-%s-%04d", $year, $month, $seq)
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
