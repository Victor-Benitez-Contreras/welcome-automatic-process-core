<?php
header('Content-Type: application/json');

// Cargamos las dependencias necesarias
require_once '../core/Processor.php';
require_once '../core/MailService.php';

// 1. Capa de Seguridad: Token para evitar ejecuciones externas no deseadas
$token_seguridad = "onboarding_secret_2026"; 
$token_recibido = $_GET['token'] ?? '';

if ($token_recibido !== $token_seguridad) {
    http_response_code(403);
    echo json_encode([
        "status" => "error", 
        "message" => "Acceso denegado: Token inválido o ausente"
    ]);
    exit;
}

// 2. Ejecución del flujo con captura de excepciones
try {
    // Definimos las rutas a los archivos de datos
    $pathEntrada = '../data/entrada.csv';
    $pathBackup  = '../data/enviados.csv';

    // Disparamos la lógica de los 9 días
    // El tercer parámetro 'AUTOMATICO_EXTERNO' aparecerá en tus logs del dashboard
    $resultado = ejecutarFlujoOnboarding($pathEntrada, $pathBackup, 'AUTOMATICO_EXTERNO');
    
    // Respuesta exitosa para el servicio de Cron (o para ti si lo pruebas en navegador)
    echo json_encode([
        "status" => "success",
        "timestamp" => date('Y-m-d H:i:s'),
        "data" => [
            "enviados" => $resultado['enviados'],
            "origen" => "Cron Externo"
        ]
    ]);

} catch (Exception $e) {
    // Si algo falla (ej: el CSV no tiene permisos de escritura), devolvemos error 500
    http_response_code(500);
    echo json_encode([
        "status" => "error", 
        "message" => "Fallo en el procesador: " . $e->getMessage()
    ]);
}




