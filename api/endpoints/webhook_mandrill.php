<?php
// api/endpoints/webhook_mandrill.php

// 1. Configuración de seguridad

$webhook_key = 'HDNBF7HJxAPIDlPH-7xtog'; // Pega aquí la llave que te dio Mandrill
$mandrill_signature = $_SERVER['HTTP_X_MANDRILL_SIGNATURE'] ?? '';
$url_actual = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

/**
 * Función para validar la firma de Mandrill
 */
function validarFirmaMandrill($key, $signature, $url, $params) {
    $signed_data = $url;
    ksort($params);
    foreach ($params as $key_param => $value) {
        $signed_data .= $key_param . $value;
    }
    $generated_signature = base64_encode(hash_hmac('sha1', $signed_data, $key, true));
    return ($generated_signature === $signature);
}

// 2. Ejecutar validación
if (!validarFirmaMandrill($webhook_key, $mandrill_signature, $url_actual, $_POST)) {
    http_response_code(403);
    error_log("Firma de Webhook Mandrill inválida.");
    exit("Acceso denegado: Firma inválida.");
}

// 3. Si la firma es correcta, procesar los eventos
if (!isset($_POST['mandrill_events'])) {
    exit("No hay eventos que procesar.");
}


$events = json_decode($_POST['mandrill_events'], true);
$statsPath = '../data/stats.json';

// Cargar estadísticas actuales
$stats = file_exists($statsPath) ? json_decode(file_get_contents($statsPath), true) : [
    "enviados" => 0, "abiertos" => 0, "clics" => 0, "spam" => 0, "rebotes" => 0
];

foreach ($events as $event) {
    $tipo = $event['event'];

    switch ($tipo) {
        case 'send':
            $stats['enviados']++;
            break;
        case 'open':
            $stats['abiertos']++;
            break;
        case 'click':
            $stats['clics']++;
            break;
        case 'spam':
            $stats['spam']++;
            break;
        case 'hard_bounce':
        case 'soft_bounce':
            $stats['rebotes']++;
            break;
    }
}

// 4. Guardar resultados
file_put_contents($statsPath, json_encode($stats, JSON_PRETTY_PRINT));
echo "Webhook procesado correctamente.";