<?php
header('Content-Type: application/json');
require_once '../core/Database.php';

// Security: Simple Token Auth
$token_seguridad = "welcome_admin_2026"; 
$token_recibido = $_GET['token'] ?? '';
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
if (strpos($authHeader, 'Bearer ') === 0) {
    $token_recibido = substr($authHeader, 7);
}

if ($token_recibido !== $token_seguridad) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Acceso denegado"]);
    exit;
}

$pdo = Database::getInstance()->getPDO();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            $stmt = $pdo->query("SELECT * FROM campaign_rules ORDER BY days_offset ASC");
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data) throw new Exception("Invalid JSON");

            $name = $data['name'] ?? 'Regla Sin Nombre';
            $days = (int)($data['days_offset'] ?? 0);
            $active = (int)($data['active'] ?? 1);
            $suffix = $data['template_suffix'] ?? '';
            $segmento = $data['segmento'] ?? 'todos';

            $stmt = $pdo->prepare("INSERT INTO campaign_rules (name, days_offset, active, template_suffix, segmento) VALUES (:name, :days, :active, :suffix, :segmento)");
            $stmt->execute([':name' => $name, ':days' => $days, ':active' => $active, ':suffix' => $suffix, ':segmento' => $segmento]);
            echo json_encode(["status" => "success", "id" => $pdo->lastInsertId()]);
            break;

        case 'PUT':
            $data = json_decode(file_get_contents('php://input'), true);
            if (!$data || !isset($data['id'])) throw new Exception("Faltan datos");

            $stmt = $pdo->prepare("UPDATE campaign_rules SET name = :name, days_offset = :days, active = :active, template_suffix = :suffix, segmento = :segmento WHERE id = :id");
            $stmt->execute([
                ':name' => $data['name'],
                ':days' => (int)$data['days_offset'],
                ':active' => (int)$data['active'],
                ':suffix' => $data['template_suffix'] ?? '',
                ':segmento' => $data['segmento'] ?? 'todos',
                ':id' => $data['id']
            ]);
            echo json_encode(["status" => "success"]);
            break;

        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            if (!$id) throw new Exception("ID requerido");
            
            // Optional: Check constraint if needed, but for now we just delete
            $stmt = $pdo->prepare("DELETE FROM campaign_rules WHERE id = :id");
            $stmt->execute([':id' => $id]);
            echo json_encode(["status" => "success"]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(["error" => "Method not allowed"]);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
