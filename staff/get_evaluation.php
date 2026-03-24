<?php
session_start();
require_once dirname(__DIR__) . '/config.php';

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit();
}


try {
    $pdo = db();
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

if (isset($_GET["id"]) && is_numeric($_GET["id"])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM supplier_evaluations WHERE id = ?");
        $stmt->execute([$_GET["id"]]);
        $evaluation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($evaluation) {
            echo json_encode(["success" => true, "evaluation" => $evaluation]);
        } else {
            echo json_encode(["success" => false, "message" => "Evaluation not found"]);
        }
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error"]);
    }
} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid evaluation ID"]);
}
?>