<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../core/Database.php';

try {
    $pdo = Database::getInstance()->getPDO();
    
    // Fetch users with their campaign progress
    $sql = "
        SELECT u.*, 
               GROUP_CONCAT(cr.name) as campaigns_sent
        FROM users u
        LEFT JOIN user_campaign_progress ucp ON u.id = ucp.user_id
        LEFT JOIN campaign_rules cr ON ucp.rule_id = cr.id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ";
    
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "status" => "success",
        "data" => $users
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Error fetching users: " . $e->getMessage()
    ]);
}
