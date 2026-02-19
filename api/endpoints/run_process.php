<?php
// api/endpoints/run_process.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../core/Processor.php';

try {
    // Al ser invocado por el botón del Front, el trigger es MANUAL
    $resultado = ejecutarFlujoOnboarding('../data/entrada.csv', '../data/enviados.csv', 'MANUAL');
    
    echo json_encode([
        "status" => "success",
        "enviados" => $resultado['enviados']
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}