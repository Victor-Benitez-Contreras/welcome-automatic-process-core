<?php
// 1. Configuración de seguridad y headers
ini_set('display_errors', 0);
error_reporting(E_ALL);
header('Content-Type: application/json');

require_once '../core/Database.php';

try {
    $pdo = Database::getInstance()->getPDO();

    // 2. Obtener Pendientes (users table)
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE status = 'en espera'");
    $pendientes = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // 3. Obtener Logs (logs table) -> Recents first
    $stmtLogs = $pdo->query("SELECT fecha, trigger_source as trigger, enviados, status FROM logs ORDER BY id DESC LIMIT 30");
    $logs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

    // 4. Carga de Estadísticas Agregadas (Stats Reales)
    // Mantenemos stats.json para métricas de Mandrill (Webhooks) si no se migraron
    $pathStats = '../data/stats.json';
    $statsDefecto = ["enviados" => 0, "abiertos" => 0, "clics" => 0, "spam" => 0, "rebotes" => 0];
    $s = $statsDefecto;

    if (file_exists($pathStats)) {
        $jsonContent = file_get_contents($pathStats);
        $dataDecoded = json_decode($jsonContent, true);
        if (is_array($dataDecoded)) {
            $s = array_merge($statsDefecto, $dataDecoded);
        }
    }

    // 5. Cálculos de Performance
    $open_rate = ($s['enviados'] > 0) ? round(($s['abiertos'] / $s['enviados']) * 100, 1) : 0;
    $ctr = ($s['abiertos'] > 0) ? round(($s['clics'] / $s['abiertos']) * 100, 1) : 0;

    // 6. Respuesta JSON Final
    echo json_encode([
        "status" => "success",
        "metrics" => [
            "pendientes" => $pendientes,
            "enviados"   => $s['enviados'],
            "abiertos"   => $s['abiertos'],
            "clics"      => $s['clics'],
            "spam"       => $s['spam'],
            "rebotes"    => $s['rebotes'],
            "open_rate"  => $open_rate . "%",
            "ctr"        => $ctr . "%"
        ],
        "logs" => $logs
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}